<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use App\Services\Costeo;
use App\Services\Inventario;
use App\Services\ParametrosTaller;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

/**
 * Servicio que ofrece el taller (por ejemplo "Cambio de fuente de poder"), con las horas estándar,
 * la tarifa por hora, el margen y la receta de insumos que consume. Todo cambio queda auditado.
 */
#[Fillable(['taller_id', 'codigo', 'nombre', 'descripcion', 'horas_estandar', 'tarifa_hora',
    'margen_porcentaje', 'activo'])]
class Servicio extends Model
{
    use Auditable, PerteneceAUnTaller, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'servicios';

    /**
     * Valores por defecto del objeto, para que un servicio nuevo nazca activo sin recargarlo.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'activo' => true,
    ];

    protected function casts(): array
    {
        return [
            'horas_estandar' => 'decimal:2',
            'tarifa_hora' => 'decimal:2',
            'margen_porcentaje' => 'decimal:2',
            'activo' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Si no se indica margen, se toma el que el taller definió en sus parámetros.
        static::creating(function (Servicio $servicio) {
            if ($servicio->margen_porcentaje === null) {
                $servicio->margen_porcentaje = (new ParametrosTaller)
                    ->obtener(Taller::query()->findOrFail($servicio->taller_id), 'margen_servicios_porcentaje');
            }
        });
    }

    /**
     * Costeo del servicio para una sucursal: insumos al último costo de compra de esa sucursal,
     * mano de obra estándar y margen. Los insumos que nunca se han comprado no suman y se avisan.
     *
     * @return array{costo_insumos: float, costo_insumos_base: float, merma: float, costo_mano_obra: float, costo_indirecto: float, costo_total: float, margen_porcentaje: float, precio_sugerido: float, utilidad: float, metodo: int, insumos_sin_costo: array<int, string>}
     */
    public function costear(Sucursal $sucursal): array
    {
        return app(Costeo::class)->costear($this, $sucursal);
    }

    /**
     * Agrega el servicio a una orden: una línea con el precio (el sugerido, salvo que se indique otro)
     * y una línea sin precio por cada insumo de la receta, que se descuenta del inventario por FIFO.
     * Si falta stock de un insumo, no se aplica nada.
     *
     * @throws DomainException
     */
    public function aplicarAOrden(OrdenServicio $orden, Usuario $usuario, ?float $precio = null): OrdenDetalle
    {
        if (in_array($orden->estado, [OrdenServicio::ESTADO_ENTREGADO, OrdenServicio::ESTADO_CANCELADO], true)) {
            throw new DomainException('No se puede agregar un servicio a una orden entregada o cancelada.');
        }

        if (! $this->activo) {
            throw new DomainException('El servicio está desactivado.');
        }

        $sucursal = Sucursal::withoutGlobalScopes()->findOrFail($orden->sucursal_id);
        $precio ??= $this->costear($sucursal)['precio_sugerido'];
        $iva = (new ParametrosTaller)->obtener(Taller::query()->findOrFail($orden->taller_id), 'iva_porcentaje');
        $inventario = app(Inventario::class);

        return DB::transaction(function () use ($orden, $usuario, $precio, $iva, $inventario) {
            $linea = OrdenDetalle::create([
                'taller_id' => $orden->taller_id,
                'orden_servicio_id' => $orden->id,
                'tipo' => 'mano_obra',
                'descripcion' => $this->nombre,
                'cantidad' => 1,
                'precio_unitario' => $precio,
                'descuento' => 0,
                'iva_porcentaje' => $iva,
            ]);

            foreach ($this->insumos()->get() as $insumo) {
                $producto = Producto::withoutGlobalScopes()->withTrashed()->findOrFail($insumo->producto_id);

                $detalleInsumo = OrdenDetalle::create([
                    'taller_id' => $orden->taller_id,
                    'orden_servicio_id' => $orden->id,
                    'tipo' => 'otro',
                    'producto_id' => $producto->id,
                    'descripcion' => 'Insumo: '.$producto->nombre,
                    'cantidad' => $insumo->cantidad,
                    'precio_unitario' => 0,
                    'descuento' => 0,
                    'iva_porcentaje' => 0,
                ]);

                $inventario->despacharRepuesto($detalleInsumo, $usuario);
            }

            return $linea;
        });
    }

    /**
     * @return HasMany<ServicioInsumo, $this>
     */
    public function insumos(): HasMany
    {
        return $this->hasMany(ServicioInsumo::class)->orderBy('id');
    }
}

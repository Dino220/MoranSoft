<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use App\Services\ParametrosTaller;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * Trabajo adicional que el técnico encuentra a mitad de la reparación. El propietario lo aprueba
 * (con el precio que decida) y se suma a la orden; si lo rechaza, la orden no cambia.
 */
#[Fillable(['taller_id', 'orden_servicio_id', 'servicio_id', 'descripcion', 'precio', 'motivo', 'estado',
    'solicitante_id', 'resuelta_por_id', 'resuelta_at', 'nota_resolucion'])]
class AmpliacionOrden extends Model
{
    use Auditable, PerteneceAUnTaller;

    public const PENDIENTE = 'PENDIENTE';

    public const APROBADA = 'APROBADA';

    public const RECHAZADA = 'RECHAZADA';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'ampliaciones_orden';

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'resuelta_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AmpliacionOrden $a) {
            $a->estado ??= self::PENDIENTE;
        });
    }

    /**
     * @throws DomainException
     */
    public function aprobar(Usuario $usuario, ?float $precio = null, ?string $nota = null): void
    {
        $this->validarPendiente();
        $orden = OrdenServicio::findOrFail($this->orden_servicio_id);
        $precioFinal = $precio ?? (float) $this->precio;

        if ($precioFinal < 0) {
            throw new DomainException('El precio no puede ser negativo.');
        }

        DB::transaction(function () use ($orden, $usuario, $precioFinal, $nota) {
            $servicio = $this->servicio_id ? Servicio::find($this->servicio_id) : null;

            if ($servicio !== null) {
                $servicio->aplicarAOrden($orden, $usuario, $precioFinal);
            } else {
                OrdenDetalle::create([
                    'taller_id' => $orden->taller_id,
                    'orden_servicio_id' => $orden->id,
                    'tipo' => 'mano_obra',
                    'descripcion' => $this->descripcion,
                    'cantidad' => 1,
                    'precio_unitario' => $precioFinal,
                    'descuento' => 0,
                    'iva_porcentaje' => (new ParametrosTaller)->obtener(Taller::findOrFail($orden->taller_id), 'iva_porcentaje'),
                ]);
            }

            $orden->agregarNota($usuario, 'Trabajo adicional aprobado: '.$this->descripcion.' ($'.number_format($precioFinal, 2).'). Avisar al cliente.');

            $this->update(['estado' => self::APROBADA, 'precio' => $precioFinal, 'resuelta_por_id' => $usuario->id, 'resuelta_at' => now(), 'nota_resolucion' => $nota]);
        });
    }

    /**
     * @throws DomainException
     */
    public function rechazar(Usuario $usuario, ?string $nota = null): void
    {
        $this->validarPendiente();
        $this->update(['estado' => self::RECHAZADA, 'resuelta_por_id' => $usuario->id, 'resuelta_at' => now(), 'nota_resolucion' => $nota]);
    }

    private function validarPendiente(): void
    {
        if ($this->estado !== self::PENDIENTE) {
            throw new DomainException('Esta solicitud ya fue resuelta.');
        }
    }

    /**
     * @return BelongsTo<OrdenServicio, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'solicitante_id');
    }
}

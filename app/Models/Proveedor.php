<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['taller_id', 'nombre', 'ruc', 'telefono', 'email', 'direccion', 'activo'])]
class Proveedor extends Model
{
    use Auditable, PerteneceAUnTaller, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'proveedores';

    /**
     * Sucursales que trabajan con este proveedor, con sus condiciones propias.
     *
     * @return BelongsToMany<Sucursal, $this>
     */
    public function sucursales(): BelongsToMany
    {
        return $this->belongsToMany(Sucursal::class, 'proveedor_sucursal')
            ->withPivot(['condiciones_pago', 'plazo_entrega_dias', 'es_principal'])
            ->withTimestamps();
    }

    /**
     * Asigna el proveedor a una sucursal con sus propias condiciones. Cada sucursal tiene un solo
     * proveedor principal: al marcar este como principal, se quita la marca a los demás.
     * El cambio queda auditado, porque esta relación no pasa por el registro automático.
     *
     * @throws DomainException
     */
    public function asignarASucursal(
        Sucursal $sucursal,
        ?string $condicionesPago = null,
        ?int $plazoEntregaDias = null,
        bool $principal = false,
    ): void {
        if ($sucursal->taller_id !== $this->taller_id) {
            throw new DomainException('El proveedor y la sucursal deben pertenecer al mismo taller.');
        }

        DB::transaction(function () use ($sucursal, $condicionesPago, $plazoEntregaDias, $principal) {
            if ($principal) {
                DB::table('proveedor_sucursal')
                    ->where('sucursal_id', $sucursal->id)
                    ->where('proveedor_id', '!=', $this->id)
                    ->update(['es_principal' => false]);
            }

            $existia = $this->sucursales()->where('sucursales.id', $sucursal->id)->exists();

            $this->sucursales()->syncWithoutDetaching([$sucursal->id => [
                'taller_id' => $this->taller_id,
                'condiciones_pago' => $condicionesPago,
                'plazo_entrega_dias' => $plazoEntregaDias,
                'es_principal' => $principal,
            ]]);

            Auditoria::registrarCambio(
                $this,
                $existia ? 'ACTUALIZAR' : 'CREAR',
                'sucursal:'.$sucursal->codigo,
                null,
                json_encode([
                    'condiciones_pago' => $condicionesPago,
                    'plazo_entrega_dias' => $plazoEntregaDias,
                    'es_principal' => $principal,
                ], JSON_UNESCAPED_UNICODE),
                (string) Str::uuid(),
            );
        });
    }

    /**
     * Quita al proveedor de una sucursal. Las compras ya hechas no se tocan.
     */
    public function quitarDeSucursal(Sucursal $sucursal): void
    {
        DB::transaction(function () use ($sucursal) {
            $this->sucursales()->detach($sucursal->id);

            Auditoria::registrarCambio($this, 'ELIMINAR', 'sucursal:'.$sucursal->codigo, 'asignado', null, (string) Str::uuid());
        });
    }

    /**
     * Proveedor principal de una sucursal, si tiene uno marcado.
     */
    public static function principalDe(Sucursal $sucursal): ?self
    {
        return static::query()
            ->whereHas('sucursales', fn ($consulta) => $consulta
                ->where('sucursales.id', $sucursal->id)
                ->where('proveedor_sucursal.es_principal', true))
            ->first();
    }
}

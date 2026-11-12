<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use App\Services\Notificador;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pagos de una orden. No se borran: se anulan con motivo, y la anulación queda auditada.
 */
#[Fillable(['taller_id', 'orden_servicio_id', 'monto', 'forma_pago', 'referencia', 'fecha', 'usuario_id'])]
class Pago extends Model
{
    use Auditable, PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pagos';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'fecha' => 'datetime',
            'anulado' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (Pago $pago) => $pago->orden?->recalcularTotales());

        static::created(function (Pago $pago) {
            $orden = OrdenServicio::withoutGlobalScopes()->find($pago->orden_servicio_id);
            $cliente = $orden ? Cliente::withoutGlobalScopes()->find($orden->cliente_id) : null;

            if ($orden !== null && $cliente !== null) {
                app(Notificador::class)->plantillaParaCliente('pago_recibido', $cliente, $orden, ['monto' => '$'.number_format((float) $pago->monto, 2)], 'pago:'.$pago->id);
            }
        });
    }

    /**
     * Anula el pago con un motivo obligatorio.
     */
    public function anular(string $motivo): void
    {
        $this->forceFill(['anulado' => true, 'motivo_anulacion' => $motivo])->save();
    }

    /**
     * @return BelongsTo<OrdenServicio, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }
}

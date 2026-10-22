<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnTaller;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Nota sobre una orden (técnica, de diagnóstico o de contacto con el cliente). Solo escritura.
 */
#[Fillable(['taller_id', 'orden_servicio_id', 'usuario_id', 'tipo', 'texto'])]
class OrdenNota extends Model
{
    use PerteneceAUnTaller;

    public const TIPO_TECNICA = 'tecnica';

    public const TIPO_DIAGNOSTICO = 'diagnostico';

    public const TIPO_CLIENTE = 'cliente';

    /**
     * @var array<int, string>
     */
    public const TIPOS = [self::TIPO_TECNICA, self::TIPO_DIAGNOSTICO, self::TIPO_CLIENTE];

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'orden_notas';

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Las notas de una orden no se pueden modificar.'));
        static::deleting(fn () => throw new LogicException('Las notas de una orden no se pueden eliminar.'));
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class);
    }
}

<?php

namespace App\Models;

use Database\Factories\AuditoriaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable(['taller_id', 'sucursal_id', 'usuario_id', 'accion', 'tabla', 'registro_id', 'campo',
    'valor_anterior', 'valor_nuevo', 'evento_id', 'motivo', 'ip', 'user_agent', 'fecha'])]
class Auditoria extends Model
{
    /** @use HasFactory<AuditoriaFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'auditorias';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Las auditorías son de solo escritura: nadie puede editarlas ni borrarlas.
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Los registros de auditoría no se pueden modificar.'));
        static::deleting(fn () => throw new LogicException('Los registros de auditoría no se pueden eliminar.'));
    }

    /**
     * Registra una acción de sesión (LOGIN, LOGOUT) sobre el propio usuario.
     */
    public static function registrar(string $accion, Usuario $usuario, ?string $motivo = null): self
    {
        return self::create([
            'taller_id' => $usuario->taller_id,
            'usuario_id' => $usuario->id,
            'accion' => $accion,
            'tabla' => 'usuarios',
            'registro_id' => $usuario->id,
            'motivo' => $motivo,
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'fecha' => now(),
        ]);
    }

    /**
     * Registra un cambio de un campo de un modelo auditable.
     */
    public static function registrarCambio(
        object $modelo,
        string $accion,
        ?string $campo,
        ?string $valorAnterior,
        ?string $valorNuevo,
        ?string $eventoId,
    ): self {
        $usuario = auth()->user();

        return self::create([
            'taller_id' => $modelo->taller_id ?? $usuario?->taller_id,
            'usuario_id' => $usuario?->id,
            'accion' => $accion,
            'tabla' => $modelo->getTable(),
            'registro_id' => $modelo->getKey(),
            'campo' => $campo,
            'valor_anterior' => $valorAnterior,
            'valor_nuevo' => $valorNuevo,
            'evento_id' => $eventoId,
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255),
            'fecha' => now(),
        ]);
    }

    /**
     * Get the user who performed the action.
     *
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

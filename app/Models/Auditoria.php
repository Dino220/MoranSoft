<?php

namespace App\Models;

use Database\Factories\AuditoriaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['usuario_id', 'tabla', 'registro_id', 'accion', 'valores_antes', 'valores_despues', 'ip', 'fecha'])]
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
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'valores_antes' => 'array',
            'valores_despues' => 'array',
            'fecha' => 'datetime',
        ];
    }

    /**
     * Register an action performed on a user's record.
     *
     * @param  array<string, mixed>|null  $antes
     * @param  array<string, mixed>|null  $despues
     */
    public static function registrar(string $accion, Usuario $usuario, ?array $antes = null, ?array $despues = null): self
    {
        return self::create([
            'usuario_id' => $usuario->id,
            'tabla' => 'usuarios',
            'registro_id' => $usuario->id,
            'accion' => $accion,
            'valores_antes' => $antes,
            'valores_despues' => $despues,
            'ip' => request()->ip(),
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

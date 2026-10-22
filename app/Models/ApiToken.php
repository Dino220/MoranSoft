<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Credencial de la app móvil. Solo se guarda la huella SHA-256: el texto del token se muestra una vez, al emitirlo.
 */
#[Fillable(['usuario_id', 'nombre', 'token_hash', 'ultimo_uso_at', 'expira_at', 'revocado_at'])]
class ApiToken extends Model
{
    public const DIAS_VIGENCIA = 30;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'api_tokens';

    protected function casts(): array
    {
        return [
            'ultimo_uso_at' => 'datetime',
            'expira_at' => 'datetime',
            'revocado_at' => 'datetime',
        ];
    }

    /**
     * @return array{0: self, 1: string} El registro y el token en texto plano
     */
    public static function emitir(Usuario $usuario, string $nombre = 'app-movil', int $dias = self::DIAS_VIGENCIA): array
    {
        $plano = Str::random(64);

        $token = static::create([
            'usuario_id' => $usuario->id,
            'nombre' => mb_substr($nombre, 0, 100),
            'token_hash' => hash('sha256', $plano),
            'expira_at' => now()->addDays($dias),
        ]);

        return [$token, $plano];
    }

    /** Devuelve el token vigente (no revocado ni vencido) que corresponde al texto recibido. */
    public static function buscar(string $plano): ?self
    {
        $token = static::query()->where('token_hash', hash('sha256', $plano))->first();

        return $token?->vigente() ? $token : null;
    }

    public function vigente(): bool
    {
        return $this->revocado_at === null && ($this->expira_at === null || $this->expira_at->isFuture());
    }

    public function revocar(): void
    {
        if ($this->revocado_at === null) {
            $this->forceFill(['revocado_at' => now()])->save();
        }
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}

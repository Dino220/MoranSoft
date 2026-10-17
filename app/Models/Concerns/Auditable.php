<?php

namespace App\Models\Concerns;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Registra en auditorias cada creación, cambio y eliminación de un modelo,
 * con un registro por campo: quién, cuándo, qué campo, valor anterior y nuevo.
 */
trait Auditable
{
    /** Campos técnicos que no se auditan. */
    private const CAMPOS_NO_AUDITADOS = [
        'id', 'created_at', 'updated_at', 'remember_token',
        'ultimo_acceso', 'intentos_fallidos', 'bloqueado_hasta',
    ];

    /** Campos cuyo valor nunca se guarda en claro. */
    private const CAMPOS_OCULTOS = ['password'];

    protected static function bootAuditable(): void
    {
        static::created(function (Model $modelo) {
            $evento = (string) Str::uuid();

            foreach ($modelo->getAttributes() as $campo => $valor) {
                if (in_array($campo, self::CAMPOS_NO_AUDITADOS, true)) {
                    continue;
                }

                Auditoria::registrarCambio($modelo, 'CREAR', $campo, null, self::valorAuditable($campo, $valor), $evento);
            }
        });

        static::updated(function (Model $modelo) {
            $evento = (string) Str::uuid();

            foreach ($modelo->getChanges() as $campo => $nuevo) {
                if (in_array($campo, self::CAMPOS_NO_AUDITADOS, true)) {
                    continue;
                }

                $accion = $campo === 'deleted_at' ? 'ELIMINAR' : 'ACTUALIZAR';

                Auditoria::registrarCambio(
                    $modelo,
                    $accion,
                    $campo,
                    self::valorAuditable($campo, $modelo->getOriginal($campo)),
                    self::valorAuditable($campo, $nuevo),
                    $evento,
                );
            }
        });

        static::deleted(function (Model $modelo) {
            $evento = (string) Str::uuid();

            $antes = [];
            foreach ($modelo->getAttributes() as $campo => $valor) {
                if (in_array($campo, self::CAMPOS_NO_AUDITADOS, true)) {
                    continue;
                }
                $antes[$campo] = self::valorAuditable($campo, $valor);
            }

            Auditoria::registrarCambio($modelo, 'ELIMINAR', null, json_encode($antes), null, $evento);
        });
    }

    private static function valorAuditable(string $campo, mixed $valor): ?string
    {
        if (in_array($campo, self::CAMPOS_OCULTOS, true)) {
            return '[oculto]';
        }

        if ($valor === null) {
            return null;
        }

        if (is_array($valor) || is_object($valor)) {
            return json_encode($valor);
        }

        if ($valor instanceof \DateTimeInterface) {
            return $valor->format('Y-m-d H:i:s');
        }

        return (string) $valor;
    }
}

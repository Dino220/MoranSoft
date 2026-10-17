<?php

namespace App\Support;

/**
 * Taller del usuario de la petición actual. Se fija en un middleware, después de
 * la autenticación, para que el filtro por taller no dependa de Auth::user()
 * mientras Laravel todavía está cargando al usuario.
 */
class TallerActual
{
    private static ?int $id = null;

    public static function establecer(?int $id): void
    {
        self::$id = $id;
    }

    public static function id(): ?int
    {
        return self::$id;
    }

    public static function limpiar(): void
    {
        self::$id = null;
    }
}

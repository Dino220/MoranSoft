<?php

namespace App\Models;

use Database\Factories\TallerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['nombre', 'ruc', 'razon_social', 'direccion', 'telefono', 'email', 'moneda', 'configuracion', 'logo_ruta', 'activo'])]
class Taller extends Model
{
    /** @use HasFactory<TallerFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'talleres';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'configuracion' => 'array',
            'activo' => 'boolean',
        ];
    }

    /**
     * Get the branches of this workshop.
     *
     * @return HasMany<Sucursal, $this>
     */
    public function sucursales(): HasMany
    {
        return $this->hasMany(Sucursal::class);
    }

    /**
     * Get the users of this workshop.
     *
     * @return HasMany<Usuario, $this>
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class);
    }

    /**
     * Dirección del logo cargado por el taller (con la fecha para que el navegador no use uno viejo), o null si no hay.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_ruta === null
            ? null
            : route('taller.logo', ['id' => $this->id, 'v' => $this->updated_at?->timestamp]);
    }
}

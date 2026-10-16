<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Database\Factories\MarcaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['taller_id', 'nombre', 'activo'])]
class Marca extends Model
{
    /** @use HasFactory<MarcaFactory> */
    use Auditable, HasFactory, PerteneceAUnTaller;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'marcas';

    /**
     * Los catálogos globales (taller nulo) son visibles para todos los talleres.
     */
    public function admiteCatalogoGlobal(): bool
    {
        return true;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    /**
     * Get the models of this brand.
     *
     * @return HasMany<ModeloEquipo, $this>
     */
    public function modelos(): HasMany
    {
        return $this->hasMany(ModeloEquipo::class, 'marca_id');
    }
}

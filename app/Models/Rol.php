<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Database\Factories\RolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['taller_id', 'nombre', 'descripcion', 'es_sistema'])]
class Rol extends Model
{
    /** @use HasFactory<RolFactory> */
    use Auditable, HasFactory;

    /** Nombre del rol con acceso total. */
    public const PROPIETARIO = 'PROPIETARIO';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'roles';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'es_sistema' => 'boolean',
        ];
    }

    /**
     * Get the permissions granted to this role.
     *
     * @return BelongsToMany<Permiso, $this>
     */
    public function permisos(): BelongsToMany
    {
        return $this->belongsToMany(Permiso::class, 'rol_permiso', 'rol_id', 'permiso_id');
    }

    /**
     * Get the users that have this role.
     *
     * @return HasMany<Usuario, $this>
     */
    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'rol_id');
    }

    /**
     * Get the workshop this record belongs to.
     *
     * @return BelongsTo<Taller, $this>
     */
    public function taller(): BelongsTo
    {
        return $this->belongsTo(Taller::class);
    }
}

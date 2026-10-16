<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use Database\Factories\OrdenEvidenciaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

#[Fillable(['taller_id', 'orden_servicio_id', 'tipo', 'ruta', 'nombre_original', 'mime', 'tamano',
    'hash_sha256', 'descripcion', 'subido_por_usuario_id'])]
class OrdenEvidencia extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'orden_evidencias';

    /** @use HasFactory<OrdenEvidenciaFactory> */
    use Auditable, HasFactory, PerteneceAUnTaller, SoftDeletes;

    /**
     * Guarda una foto o documento de evidencia en el disco privado y registra su huella SHA-256.
     */
    public static function guardar(
        OrdenServicio $orden,
        UploadedFile $archivo,
        string $tipo,
        ?string $descripcion,
        Usuario $usuario,
    ): self {
        $hash = hash_file('sha256', $archivo->getRealPath());
        $nombre = $archivo->getClientOriginalName();
        $mime = (string) $archivo->getMimeType();
        $tamano = (int) $archivo->getSize();

        $ruta = Storage::disk('evidencias')->putFile(
            "talleres/{$orden->taller_id}/ordenes/{$orden->id}",
            $archivo,
        );

        return self::create([
            'taller_id' => $orden->taller_id,
            'orden_servicio_id' => $orden->id,
            'tipo' => $tipo,
            'ruta' => $ruta,
            'nombre_original' => $nombre,
            'mime' => $mime,
            'tamano' => $tamano,
            'hash_sha256' => $hash,
            'descripcion' => $descripcion,
            'subido_por_usuario_id' => $usuario->id,
        ]);
    }

    /**
     * @return BelongsTo<OrdenServicio, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(OrdenServicio::class, 'orden_servicio_id');
    }
}

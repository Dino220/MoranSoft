<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\PerteneceAUnTaller;
use App\Services\CompresorImagen;
use Database\Factories\OrdenEvidenciaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        // La huella es la del archivo tal como llegó; lo que se guarda es la copia reducida.
        $hash = hash_file('sha256', $archivo->getRealPath());
        $nombre = $archivo->getClientOriginalName();
        $mime = (string) $archivo->getMimeType();
        $tamano = (int) $archivo->getSize();
        $carpeta = "talleres/{$orden->taller_id}/ordenes/{$orden->id}";

        $reducida = str_starts_with($mime, 'image/') ? app(CompresorImagen::class)->comprimir($archivo->getRealPath()) : null;

        if ($reducida !== null && strlen($reducida['contenido']) < $tamano) {
            $ruta = $carpeta.'/'.Str::uuid().'.'.$reducida['extension'];
            Storage::disk('evidencias')->put($ruta, $reducida['contenido']);
            $mime = $reducida['mime'];
            $tamano = strlen($reducida['contenido']);
        } else {
            $ruta = Storage::disk('evidencias')->putFile($carpeta, $archivo);
        }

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

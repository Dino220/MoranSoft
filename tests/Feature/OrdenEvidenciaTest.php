<?php

namespace Tests\Feature;

use App\Models\OrdenEvidencia;
use App\Models\OrdenServicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrdenEvidenciaTest extends TestCase
{
    use RefreshDatabase;

    public function test_evidence_is_stored_privately_with_sha256_hash(): void
    {
        Storage::fake('evidencias');

        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
        ]);

        $foto = UploadedFile::fake()->image('televisor.jpg');
        $evidencia = OrdenEvidencia::guardar($orden, $foto, 'recepcion', 'Pantalla rayada', $usuario);

        Storage::disk('evidencias')->assertExists($evidencia->ruta);
        $this->assertSame(hash_file('sha256', $foto->getRealPath()), $evidencia->hash_sha256);
        $this->assertSame('recepcion', $evidencia->tipo);
        $this->assertSame($orden->id, $evidencia->orden_servicio_id);
    }

    public function test_evidence_is_audited(): void
    {
        Storage::fake('evidencias');

        $taller = Taller::factory()->create();
        $usuario = Usuario::factory()->create(['taller_id' => $taller->id]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $orden = OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
        ]);

        $evidencia = OrdenEvidencia::guardar($orden, UploadedFile::fake()->image('a.jpg'), 'entrega', null, $usuario);

        $this->assertDatabaseHas('auditorias', [
            'accion' => 'CREAR',
            'tabla' => 'orden_evidencias',
            'registro_id' => $evidencia->id,
            'campo' => 'tipo',
            'valor_nuevo' => 'entrega',
        ]);
    }
}

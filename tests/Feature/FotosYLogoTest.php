<?php

namespace Tests\Feature;

use App\Models\OrdenEvidencia;
use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\Taller;
use App\Models\Usuario;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotosYLogoTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Usuario $tecnico;

    private OrdenServicio $orden;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('evidencias');
        Storage::fake('marca');
        $this->seed([PermisoSeeder::class, RolSeeder::class]);

        $this->taller = Taller::factory()->create();
        $rolP = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $rolT = (int) Rol::query()->where('nombre', 'TECNICO')->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolP]);
        $this->tecnico = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolT]);
        $this->orden = OrdenServicio::factory()->create(['taller_id' => $this->taller->id, 'recibido_por_usuario_id' => $this->propietario->id]);
    }

    /** Imagen con ruido, para que pese de verdad y se note la compresión. */
    private function imagenGrande(string $tipo = 'jpg', int $ancho = 2400, int $alto = 1600): UploadedFile
    {
        $imagen = imagecreatetruecolor($ancho, $alto);

        for ($i = 0; $i < 400; $i++) {
            $color = imagecolorallocate($imagen, random_int(0, 255), random_int(0, 255), random_int(0, 255));
            imagefilledrectangle($imagen, random_int(0, $ancho), random_int(0, $alto), random_int(0, $ancho), random_int(0, $alto), $color);
        }

        $ruta = tempnam(sys_get_temp_dir(), 'img').'.'.$tipo;
        $tipo === 'png' ? imagepng($imagen, $ruta) : imagejpeg($imagen, $ruta, 95);

        return new UploadedFile($ruta, 'foto.'.$tipo, $tipo === 'png' ? 'image/png' : 'image/jpeg', null, true);
    }

    public function test_la_foto_se_guarda_reducida_y_pesa_menos_que_la_original(): void
    {
        $original = $this->imagenGrande();
        $pesoOriginal = filesize($original->getRealPath());

        $this->actingAs($this->tecnico)->post('/ordenes/'.$this->orden->id.'/evidencias', [
            'fotos' => [$original], 'tipo' => 'recepcion', 'descripcion' => 'Rayón en la esquina',
        ])->assertSessionHas('exito');

        $evidencia = OrdenEvidencia::firstOrFail();
        [$ancho, $alto] = getimagesizefromstring(Storage::disk('evidencias')->get($evidencia->ruta));

        $this->assertLessThanOrEqual(1600, max($ancho, $alto));
        $this->assertLessThan($pesoOriginal, $evidencia->tamano);
        $this->assertSame('image/jpeg', $evidencia->mime);
        $this->assertSame('recepcion', $evidencia->tipo);
    }

    public function test_se_pueden_subir_varias_fotos_y_verlas(): void
    {
        $this->actingAs($this->propietario)->post('/ordenes/'.$this->orden->id.'/evidencias', [
            'fotos' => [$this->imagenGrande('jpg', 800, 600), $this->imagenGrande('png', 800, 600)], 'tipo' => 'diagnostico',
        ])->assertSessionHas('exito');

        $this->assertSame(2, OrdenEvidencia::count());

        $this->actingAs($this->propietario)->get('/evidencias/'.OrdenEvidencia::first()->id)->assertOk();
        $this->actingAs($this->propietario)->get('/ordenes/'.$this->orden->id)->assertOk()->assertSee('Fotos del equipo');
    }

    public function test_solo_se_aceptan_imagenes(): void
    {
        $this->actingAs($this->propietario)->post('/ordenes/'.$this->orden->id.'/evidencias', [
            'fotos' => [UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf')], 'tipo' => 'otro',
        ])->assertSessionHasErrors('fotos.0');

        $this->assertSame(0, OrdenEvidencia::count());
    }

    public function test_otro_taller_no_puede_ver_la_foto(): void
    {
        $this->actingAs($this->propietario)->post('/ordenes/'.$this->orden->id.'/evidencias', ['fotos' => [$this->imagenGrande('jpg', 600, 400)], 'tipo' => 'otro']);
        $foto = OrdenEvidencia::firstOrFail();

        $otroTaller = Taller::factory()->create();
        $rolP = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $ajeno = Usuario::factory()->create(['taller_id' => $otroTaller->id, 'rol_id' => $rolP]);

        $this->actingAs($ajeno)->get('/evidencias/'.$foto->id)->assertNotFound();
    }

    public function test_quitar_una_foto_la_oculta(): void
    {
        $this->actingAs($this->propietario)->post('/ordenes/'.$this->orden->id.'/evidencias', ['fotos' => [$this->imagenGrande('jpg', 600, 400)], 'tipo' => 'otro']);
        $foto = OrdenEvidencia::firstOrFail();

        $this->actingAs($this->propietario)->delete('/evidencias/'.$foto->id)->assertSessionHas('exito');

        $this->assertSame(0, OrdenEvidencia::count());
    }

    public function test_el_propietario_cambia_el_logo_y_se_reduce(): void
    {
        $this->actingAs($this->propietario)->put('/empresa', [
            'nombre' => 'Mi Taller', 'logo' => $this->imagenGrande('png', 1200, 800),
        ])->assertSessionHas('exito');

        $taller = $this->taller->fresh();
        $this->assertSame('Mi Taller', $taller->nombre);
        $this->assertNotNull($taller->logo_ruta);
        [$ancho, $alto] = getimagesizefromstring(Storage::disk('marca')->get($taller->logo_ruta));
        $this->assertLessThanOrEqual(600, max($ancho, $alto));

        // El logo se ve sin iniciar sesión (sale en el comprobante) y en el menú.
        auth()->logout();
        $this->get('/taller/'.$taller->id.'/logo')->assertOk();
        $this->actingAs($this->propietario)->get('/empresa')->assertOk()->assertSee('/taller/'.$taller->id.'/logo', false);
    }

    public function test_quitar_el_logo_borra_el_archivo(): void
    {
        $this->actingAs($this->propietario)->put('/empresa', ['nombre' => 'T', 'logo' => $this->imagenGrande('png', 400, 400)]);
        $ruta = $this->taller->fresh()->logo_ruta;
        Storage::disk('marca')->assertExists($ruta);

        $this->actingAs($this->propietario)->put('/empresa', ['nombre' => 'T', 'quitar_logo' => 1])->assertSessionHas('exito');

        $this->assertNull($this->taller->fresh()->logo_ruta);
        Storage::disk('marca')->assertMissing($ruta);
    }

    public function test_un_tecnico_no_puede_editar_la_empresa(): void
    {
        $this->actingAs($this->tecnico)->get('/empresa')->assertForbidden();
        $this->actingAs($this->tecnico)->put('/empresa', ['nombre' => 'X'])->assertForbidden();
    }
}

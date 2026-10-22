<?php

namespace Tests\Feature;

use App\Models\Respaldo;
use App\Services\ServicioRespaldo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RespaldoTest extends TestCase
{
    use RefreshDatabase;

    private string $carpeta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carpeta = sys_get_temp_dir().DIRECTORY_SEPARATOR.'moransoft-respaldos-'.uniqid();
        config(['moransoft.respaldos.ruta' => $this->carpeta]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->carpeta.DIRECTORY_SEPARATOR.'*') ?: [] as $archivo) {
            @unlink($archivo);
        }
        @rmdir($this->carpeta);
        parent::tearDown();
    }

    private function servicio(string $contenido = "-- volcado de prueba\n"): ServicioRespaldo
    {
        return new ServicioRespaldo(fn (string $destino) => file_put_contents($destino, $contenido));
    }

    public function test_genera_un_respaldo_con_su_huella(): void
    {
        $respaldo = $this->servicio()->ejecutar();

        $this->assertSame(Respaldo::EXITOSO, $respaldo->estado);
        $this->assertFileExists($respaldo->archivo);
        $this->assertSame(hash_file('sha256', $respaldo->archivo), $respaldo->sha256);
        $this->assertGreaterThan(0, $respaldo->tamano_bytes);
        $this->assertTrue($this->servicio()->verificar($respaldo));
    }

    public function test_detecta_un_respaldo_alterado_o_borrado(): void
    {
        $servicio = $this->servicio();
        $respaldo = $servicio->ejecutar();

        file_put_contents($respaldo->archivo, 'alterado');
        $this->assertFalse($servicio->verificar($respaldo));

        unlink($respaldo->archivo);
        $this->assertFalse($servicio->verificar($respaldo));
    }

    public function test_un_volcado_vacio_o_con_error_queda_como_fallido(): void
    {
        $vacio = $this->servicio('')->ejecutar();
        $this->assertSame(Respaldo::FALLIDO, $vacio->estado);
        $this->assertNull($vacio->archivo);

        $roto = (new ServicioRespaldo(fn () => throw new \RuntimeException('sin espacio')))->ejecutar();
        $this->assertSame(Respaldo::FALLIDO, $roto->estado);
        $this->assertSame('sin espacio', $roto->mensaje);
        $this->assertFalse($this->servicio()->verificar($roto));
    }

    public function test_depura_los_antiguos_pero_conserva_el_ultimo_exitoso(): void
    {
        $servicio = $this->servicio();
        $viejo = $servicio->ejecutar();
        $ultimo = $servicio->ejecutar();
        $reciente = Respaldo::create(['estado' => Respaldo::FALLIDO, 'mensaje' => 'x']);

        Respaldo::query()->whereIn('id', [$viejo->id, $ultimo->id])->update(['created_at' => now()->subDays(90)]);

        $this->assertSame(1, $servicio->depurar(30));
        $this->assertNull(Respaldo::find($viejo->id));
        $this->assertNotNull(Respaldo::find($ultimo->id));
        $this->assertNotNull(Respaldo::find($reciente->id));
    }

    public function test_el_comando_informa_exito_y_fallo(): void
    {
        $this->app->instance(ServicioRespaldo::class, $this->servicio());
        $this->artisan('moransoft:respaldo')->assertSuccessful();
        $this->assertSame(1, Respaldo::where('estado', Respaldo::EXITOSO)->count());

        $this->app->instance(ServicioRespaldo::class, $this->servicio(''));
        $this->artisan('moransoft:respaldo')->assertFailed();
    }
}

<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Cliente;
use App\Models\ClienteToken;
use App\Models\CuentaCliente;
use App\Models\DispositivoPush;
use App\Models\Notificacion;
use App\Models\OrdenEstado;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\PlantillaNotificacion;
use App\Models\Rol;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\FcmPush;
use App\Services\Notificador;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotificacionesTest extends TestCase
{
    use RefreshDatabase;

    private Taller $taller;

    private Usuario $propietario;

    private Cliente $cliente;

    private OrdenServicio $orden;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([PermisoSeeder::class, RolSeeder::class]);
        $this->taller = Taller::factory()->create(['nombre' => 'Taller Prueba']);
        $rol = (int) Rol::query()->where('nombre', Rol::PROPIETARIO)->whereNull('taller_id')->value('id');
        $this->propietario = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rol]);
        $this->cliente = Cliente::factory()->create(['taller_id' => $this->taller->id, 'nombres' => 'Ana', 'celular' => '0991234567']);
        $this->orden = OrdenServicio::factory()->create(['taller_id' => $this->taller->id, 'cliente_id' => $this->cliente->id, 'recibido_por_usuario_id' => $this->propietario->id]);
    }

    private function cabeceraCliente(): array
    {
        $cuenta = CuentaCliente::create(['cliente_id' => $this->cliente->id, 'email' => 'ana@example.com', 'password' => 'clave-segura-1']);
        [, $plano] = ClienteToken::emitir($cuenta);

        return ['Authorization' => 'Bearer '.$plano];
    }

    public function test_el_cambio_de_estado_avisa_al_cliente_con_la_plantilla_del_taller(): void
    {
        $this->orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $this->propietario);

        $aviso = Notificacion::where('cliente_id', $this->cliente->id)->firstOrFail();
        $this->assertSame('estado_EN_DIAGNOSTICO', $aviso->tipo);
        $this->assertStringContainsString('Hola Ana', $aviso->mensaje);
        $this->assertStringContainsString($this->orden->numero, $aviso->mensaje);
        $this->assertNull($aviso->leida_at);
    }

    public function test_una_plantilla_desactivada_no_genera_aviso_y_el_texto_se_puede_editar(): void
    {
        app(Notificador::class)->asegurarPlantillas($this->taller);
        PlantillaNotificacion::where('codigo', 'estado_EN_DIAGNOSTICO')->update(['activo' => false]);
        PlantillaNotificacion::where('codigo', 'estado_EN_REPARACION')->update(['mensaje' => 'Ya estamos reparando, {cliente}!']);

        $this->orden->cambiarEstado(OrdenServicio::ESTADO_EN_DIAGNOSTICO, $this->propietario);
        $this->assertSame(0, Notificacion::count());

        $this->orden->cambiarEstado(OrdenServicio::ESTADO_EN_REPARACION, $this->propietario);
        $this->assertSame('Ya estamos reparando, Ana!', Notificacion::firstOrFail()->mensaje);
    }

    public function test_un_pago_avisa_al_cliente_con_el_monto(): void
    {
        Pago::create(['taller_id' => $this->taller->id, 'orden_servicio_id' => $this->orden->id, 'monto' => 25.5, 'forma_pago' => 'efectivo', 'fecha' => now(), 'usuario_id' => $this->propietario->id]);

        $aviso = Notificacion::where('tipo', 'pago_recibido')->firstOrFail();
        $this->assertStringContainsString('$25.50', $aviso->mensaje);
    }

    public function test_asignar_tecnico_avisa_al_tecnico(): void
    {
        $rolT = (int) Rol::query()->where('nombre', 'TECNICO')->whereNull('taller_id')->value('id');
        $tecnico = Usuario::factory()->create(['taller_id' => $this->taller->id, 'rol_id' => $rolT]);

        $this->orden->asignarTecnico($tecnico, $this->propietario);

        $aviso = Notificacion::where('usuario_id', $tecnico->id)->firstOrFail();
        $this->assertSame('orden_asignada', $aviso->tipo);
        $this->assertStringContainsString($this->orden->numero, $aviso->mensaje);
    }

    public function test_el_cliente_ve_solo_sus_avisos_los_marca_leidos_y_cuenta_los_pendientes(): void
    {
        $otro = Cliente::factory()->create(['taller_id' => $this->taller->id]);
        $notificador = app(Notificador::class);
        $mio = $notificador->paraCliente($this->cliente, 'aviso_manual', 'Hola', 'Mensaje mío', $this->orden);
        $notificador->paraCliente($otro, 'aviso_manual', 'Ajeno', 'No es mío');
        $cabecera = $this->cabeceraCliente();

        $this->getJson('/api/cliente/notificaciones', $cabecera)->assertOk()
            ->assertJsonPath('no_leidas', 1)->assertJsonCount(1, 'notificaciones')->assertJsonPath('notificaciones.0.titulo', 'Hola');

        $this->postJson('/api/cliente/notificaciones/'.$mio->id.'/leida', [], $cabecera)->assertOk();
        $this->getJson('/api/cliente/notificaciones/contador', $cabecera)->assertOk()->assertJsonPath('no_leidas', 0);

        $ajena = Notificacion::where('titulo', 'Ajeno')->firstOrFail();
        $this->postJson('/api/cliente/notificaciones/'.$ajena->id.'/leida', [], $cabecera)->assertNotFound();
        $this->getJson('/api/cliente/notificaciones')->assertUnauthorized();
    }

    public function test_el_personal_tiene_su_propia_bandeja_y_puede_marcar_todo_como_leido(): void
    {
        $notificador = app(Notificador::class);
        $notificador->paraUsuario($this->propietario, 'stock_bajo', 'Stock', 'Hay faltantes');
        $notificador->paraUsuario($this->propietario, 'equipos_vencidos', 'Vencidos', 'Hay equipos');
        [, $plano] = ApiToken::emitir($this->propietario);
        $cabecera = ['Authorization' => 'Bearer '.$plano];

        $this->getJson('/api/notificaciones', $cabecera)->assertOk()->assertJsonPath('no_leidas', 2);
        $this->postJson('/api/notificaciones/leidas', [], $cabecera)->assertOk();
        $this->getJson('/api/notificaciones/contador', $cabecera)->assertJsonPath('no_leidas', 0);
    }

    public function test_se_registra_un_dispositivo_y_se_traslada_si_otro_cliente_usa_el_mismo_telefono(): void
    {
        $cabecera = $this->cabeceraCliente();
        $this->postJson('/api/cliente/dispositivos', ['token' => 'tok-123', 'plataforma' => 'android'], $cabecera)->assertOk();
        $this->assertSame($this->cliente->id, DispositivoPush::where('token', 'tok-123')->value('cliente_id'));

        [, $plano] = ApiToken::emitir($this->propietario);
        $this->postJson('/api/dispositivos', ['token' => 'tok-123'], ['Authorization' => 'Bearer '.$plano])->assertOk();

        $this->assertSame(1, DispositivoPush::count());
        $this->assertNull(DispositivoPush::first()->cliente_id);
        $this->assertSame($this->propietario->id, DispositivoPush::first()->usuario_id);
    }

    public function test_sin_firebase_configurado_no_se_envia_push_y_con_firebase_si(): void
    {
        $this->assertFalse(app(FcmPush::class)->configurado());

        $ruta = tempnam(sys_get_temp_dir(), 'fcm');
        $clave = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($clave, $privada);
        file_put_contents($ruta, json_encode(['client_email' => 'x@y.iam.gserviceaccount.com', 'private_key' => $privada]));
        config(['services.fcm.project_id' => 'moransoft-test', 'services.fcm.credentials' => $ruta]);

        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'acceso-falso']),
            'fcm.googleapis.com/*' => Http::response(['name' => 'ok']),
        ]);
        DispositivoPush::create(['taller_id' => $this->taller->id, 'cliente_id' => $this->cliente->id, 'token' => 'tok-abc']);

        $aviso = app(Notificador::class)->paraCliente($this->cliente, 'aviso_manual', 'Título', 'Cuerpo', $this->orden);

        $this->assertNotNull($aviso->fresh()->push_enviado_at);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'projects/moransoft-test/messages:send') && $r['message']['token'] === 'tok-abc' && $r['message']['notification']['title'] === 'Título');
        unlink($ruta);
    }

    public function test_el_comando_diario_avisa_retiros_y_no_repite_el_mismo_dia(): void
    {
        $this->orden->forceFill(['estado' => OrdenServicio::ESTADO_LISTO])->saveQuietly();
        OrdenEstado::create(['orden_servicio_id' => $this->orden->id, 'estado_anterior' => 'EN_REPARACION', 'estado_nuevo' => 'LISTO', 'usuario_id' => $this->propietario->id, 'fecha' => now()->subDays(70)]);

        Artisan::call('moransoft:avisos');
        Artisan::call('moransoft:avisos');

        $this->assertSame(1, Notificacion::where('cliente_id', $this->cliente->id)->where('tipo', 'retiro_vencido')->count());
        $this->assertSame(1, Notificacion::where('usuario_id', $this->propietario->id)->where('tipo', 'equipos_vencidos')->count());
    }

    public function test_el_personal_envia_un_aviso_manual_con_variables_y_enlace_de_whatsapp(): void
    {
        $this->actingAs($this->propietario)->get(route('avisos.index', ['orden' => $this->orden->id]))->assertOk()->assertSee('Avisos al cliente');

        $respuesta = $this->actingAs($this->propietario)->post(route('avisos.enviar'), [
            'orden_id' => $this->orden->id, 'titulo' => 'Novedad de {orden}', 'mensaje' => 'Hola {cliente}, pase por {taller}.',
        ])->assertSessionHas('exito');

        $aviso = Notificacion::where('tipo', 'aviso_manual')->firstOrFail();
        $this->assertSame('Novedad de '.$this->orden->numero, $aviso->titulo);
        $this->assertSame('Hola Ana, pase por Taller Prueba.', $aviso->mensaje);
        $this->assertSame($this->propietario->id, $aviso->enviada_por_id);
        $this->assertStringContainsString('https://wa.me/593991234567', session('whatsapp'));

        $this->actingAs($this->propietario)->get(route('avisos.plantillas'))->assertOk()->assertSee('Equipo listo');
        $plantilla = PlantillaNotificacion::where('codigo', 'estado_LISTO')->firstOrFail();
        $this->actingAs($this->propietario)->put(route('avisos.plantillas.actualizar', $plantilla->id), ['titulo' => 'Listo', 'mensaje' => 'Pase a retirarlo', 'activo' => 1])->assertSessionHas('exito');
        $this->assertSame('Pase a retirarlo', $plantilla->fresh()->mensaje);
    }
}

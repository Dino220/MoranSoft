<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\OrdenServicio;
use App\Models\Rol;
use App\Models\Taller;
use App\Models\Usuario;
use App\Services\CodigoQr;
use Database\Seeders\PermisoSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodigoQrTest extends TestCase
{
    use RefreshDatabase;

    private function orden(?Taller $taller = null): OrdenServicio
    {
        $taller ??= Taller::factory()->create();

        return OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'recibido_por_usuario_id' => Usuario::factory()->create(['taller_id' => $taller->id])->id,
        ]);
    }

    private bool $sembrado = false;

    private function usuario(string $rol, Taller $taller): Usuario
    {
        if (! $this->sembrado) {
            $this->seed([PermisoSeeder::class, RolSeeder::class]);
            $this->sembrado = true;
        }

        return Usuario::factory()->create([
            'taller_id' => $taller->id,
            'rol_id' => Rol::query()->where('nombre', $rol)->whereNull('taller_id')->value('id'),
        ]);
    }

    public function test_cada_orden_recibe_un_codigo_corto_legible_y_unico(): void
    {
        $a = $this->orden();
        $b = $this->orden();

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{10}$/', $a->codigo_corto);
        $this->assertNotSame($a->codigo_corto, $b->codigo_corto);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{5}-[0-9A-HJKMNP-TV-Z]{5}$/', $a->codigoCortoLegible());
    }

    public function test_se_encuentra_por_codigo_largo_o_corto_sin_importar_el_formato(): void
    {
        $orden = $this->orden();
        $corto = $orden->codigo_corto;
        $conGuion = substr($corto, 0, 5).'-'.substr($corto, 5);

        $this->assertSame($orden->id, OrdenServicio::porCodigo($orden->token_seguimiento)?->id);
        $this->assertSame($orden->id, OrdenServicio::porCodigo(strtoupper($orden->token_seguimiento))?->id);
        $this->assertSame($orden->id, OrdenServicio::porCodigo($corto)?->id);
        $this->assertSame($orden->id, OrdenServicio::porCodigo(strtolower($conGuion))?->id);
        $this->assertSame($orden->id, OrdenServicio::porCodigo(' '.str_replace('-', ' ', $conGuion).' ')?->id);

        $this->assertNull(OrdenServicio::porCodigo(''));
        $this->assertNull(OrdenServicio::porCodigo('ABC'));
        $this->assertNull(OrdenServicio::porCodigo('ZZZZZ-ZZZZZ'));
    }

    public function test_la_consulta_publica_acepta_el_codigo_corto(): void
    {
        $orden = $this->orden();

        $this->getJson('/api/seguimiento/'.$orden->codigo_corto)
            ->assertOk()
            ->assertJsonPath('numero', $orden->numero);
        $this->getJson('/seguimiento/'.$orden->codigo_corto)->assertOk();
        $this->getJson('/api/seguimiento/AAAAA-AAAAA')->assertNotFound();
    }

    public function test_el_cliente_puede_crear_su_cuenta_con_el_codigo_corto(): void
    {
        $orden = $this->orden();

        $this->postJson('/api/cliente/registro', [
            'codigo' => $orden->codigo_corto,
            'email' => 'cliente@example.com',
            'password' => 'clave-segura-1',
        ])->assertCreated();

        $this->assertDatabaseHas('cuentas_cliente', ['cliente_id' => $orden->cliente_id]);
    }

    public function test_la_pagina_del_qr_funciona_sin_app_ni_sesion(): void
    {
        $orden = $this->orden();

        $this->get('/s/'.$orden->token_seguimiento)
            ->assertOk()
            ->assertSee($orden->numero)
            ->assertSee('Recibido')
            ->assertDontSee($orden->codigo_corto);

        $this->get('/s/'.$orden->codigo_corto)->assertOk()->assertSee($orden->numero);
        $this->get('/s/codigo-inexistente')->assertNotFound()->assertSee('No encontramos esa orden');
    }

    public function test_el_qr_se_genera_como_svg(): void
    {
        $svg = CodigoQr::svg('https://moransoft.test/s/ejemplo', 160);

        $this->assertStringStartsWith('<svg', $svg);
        $this->assertStringContainsString('</svg>', $svg);
    }

    public function test_el_comprobante_trae_el_qr_el_codigo_corto_y_queda_auditado(): void
    {
        $taller = Taller::factory()->create();
        $orden = $this->orden($taller);
        $usuario = $this->usuario('ADMINISTRADOR', $taller);

        $this->actingAs($usuario)
            ->get(route('ordenes.comprobante', $orden->id))
            ->assertOk()
            ->assertSee($orden->numero)
            ->assertSee($orden->codigoCortoLegible())
            ->assertSee('Escanee para seguir su reparación')
            ->assertSee('<svg', false);

        $this->assertSame(1, Auditoria::where('accion', 'IMPRIMIR_COMPROBANTE')->where('registro_id', $orden->id)->count());
    }

    public function test_el_comprobante_exige_sesion_permiso_y_taller(): void
    {
        $taller = Taller::factory()->create();
        $orden = $this->orden($taller);

        $this->get(route('ordenes.comprobante', $orden->id))->assertRedirect(route('login'));

        $sinPermiso = $this->usuario('BODEGUERO', $taller);
        $this->actingAs($sinPermiso)->get(route('ordenes.comprobante', $orden->id))->assertForbidden();

        $deOtroTaller = $this->usuario('ADMINISTRADOR', Taller::factory()->create());
        $this->actingAs($deOtroTaller)->get(route('ordenes.comprobante', $orden->id))->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Auditoria;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class AuditoriaCambiosTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_branch_is_recorded_per_field(): void
    {
        $taller = Taller::factory()->create();

        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id, 'nombre' => 'Centro']);

        $this->assertDatabaseHas('auditorias', [
            'accion' => 'CREAR',
            'tabla' => 'sucursales',
            'registro_id' => $sucursal->id,
            'campo' => 'nombre',
            'valor_nuevo' => 'Centro',
            'taller_id' => $taller->id,
        ]);
    }

    public function test_changing_a_field_records_old_value_new_value_and_user(): void
    {
        $taller = Taller::factory()->create();
        $admin = Usuario::factory()->create(['taller_id' => $taller->id]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id, 'nombre' => 'Centro']);

        $this->actingAs($admin);
        $sucursal->update(['nombre' => 'Norte']);

        $this->assertDatabaseHas('auditorias', [
            'accion' => 'ACTUALIZAR',
            'tabla' => 'sucursales',
            'registro_id' => $sucursal->id,
            'campo' => 'nombre',
            'valor_anterior' => 'Centro',
            'valor_nuevo' => 'Norte',
            'usuario_id' => $admin->id,
        ]);
    }

    public function test_password_changes_are_masked(): void
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario);
        $usuario->update(['password' => 'OtraClave123!']);

        $registro = Auditoria::query()
            ->where('tabla', 'usuarios')
            ->where('registro_id', $usuario->id)
            ->where('campo', 'password')
            ->where('accion', 'ACTUALIZAR')
            ->firstOrFail();

        $this->assertSame('[oculto]', $registro->valor_nuevo);
        $this->assertStringNotContainsString('OtraClave', (string) $registro->valor_nuevo);
    }

    public function test_audit_records_cannot_be_changed_or_deleted(): void
    {
        Sucursal::factory()->create();

        $registro = Auditoria::query()->firstOrFail();

        $this->expectException(LogicException::class);
        $registro->update(['campo' => 'alterado']);
    }
}

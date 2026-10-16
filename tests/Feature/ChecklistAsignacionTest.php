<?php

namespace Tests\Feature;

use App\Models\ChecklistItemEquipo;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\ModeloEquipo;
use App\Models\OrdenAsignacion;
use App\Models\OrdenChecklist;
use App\Models\OrdenServicio;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\TipoEquipo;
use App\Models\Usuario;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChecklistAsignacionTest extends TestCase
{
    use RefreshDatabase;

    private function ordenDeTelevisor(Taller $taller): OrdenServicio
    {
        $tipo = TipoEquipo::factory()->create(['nombre' => 'Televisor']);
        $modelo = ModeloEquipo::factory()->create(['tipo_equipo_id' => $tipo->id]);
        $cliente = Cliente::factory()->create(['taller_id' => $taller->id]);
        $equipo = Equipo::factory()->create([
            'taller_id' => $taller->id,
            'cliente_id' => $cliente->id,
            'modelo_equipo_id' => $modelo->id,
        ]);
        $sucursal = Sucursal::factory()->create(['taller_id' => $taller->id]);
        $recibe = Usuario::factory()->create(['taller_id' => $taller->id]);

        ChecklistItemEquipo::create(['tipo_equipo_id' => $tipo->id, 'nombre' => 'Control remoto', 'activo' => true]);
        ChecklistItemEquipo::create(['tipo_equipo_id' => $tipo->id, 'nombre' => 'Cable de poder', 'activo' => true]);

        return OrdenServicio::factory()->create([
            'taller_id' => $taller->id,
            'sucursal_id' => $sucursal->id,
            'cliente_id' => $cliente->id,
            'equipo_id' => $equipo->id,
            'recibido_por_usuario_id' => $recibe->id,
        ]);
    }

    public function test_checklist_is_created_from_the_equipment_type_without_duplicates(): void
    {
        $taller = Taller::factory()->create();
        $orden = $this->ordenDeTelevisor($taller);

        $orden->cargarChecklist();
        $orden->cargarChecklist();

        $this->assertCount(2, $orden->checklist()->get());
        $this->assertFalse((bool) $orden->checklist()->first()->presente);
    }

    public function test_checklist_item_can_be_marked_with_observation(): void
    {
        $taller = Taller::factory()->create();
        $orden = $this->ordenDeTelevisor($taller);
        $orden->cargarChecklist();

        $item = OrdenChecklist::query()->where('nombre', 'Control remoto')->firstOrFail();
        $item->update(['presente' => true, 'observacion' => 'Sin pilas']);

        $this->assertTrue((bool) $item->fresh()->presente);
        $this->assertSame('Sin pilas', $item->fresh()->observacion);
    }

    public function test_reassigning_closes_the_previous_assignment(): void
    {
        $taller = Taller::factory()->create();
        $orden = $this->ordenDeTelevisor($taller);
        $jefe = Usuario::factory()->create(['taller_id' => $taller->id]);
        $tecnicoA = Usuario::factory()->create(['taller_id' => $taller->id]);
        $tecnicoB = Usuario::factory()->create(['taller_id' => $taller->id]);

        $orden->asignarTecnico($tecnicoA, $jefe);
        $orden->asignarTecnico($tecnicoB, $jefe);

        $asignaciones = $orden->asignaciones()->get();
        $this->assertCount(2, $asignaciones);
        $this->assertNotNull($asignaciones[0]->fecha_fin);
        $this->assertNull($asignaciones[1]->fecha_fin);
        $this->assertSame($tecnicoB->id, $orden->fresh()->tecnico_id);
    }

    public function test_technician_from_another_workshop_is_rejected(): void
    {
        $taller = Taller::factory()->create();
        $otro = Taller::factory()->create();
        $orden = $this->ordenDeTelevisor($taller);
        $jefe = Usuario::factory()->create(['taller_id' => $taller->id]);
        $ajeno = Usuario::factory()->create(['taller_id' => $otro->id]);

        $this->expectException(DomainException::class);
        $orden->asignarTecnico($ajeno, $jefe);
    }
}

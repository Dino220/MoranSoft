<?php

namespace Database\Seeders;

use App\Models\Permiso;
use Illuminate\Database\Seeder;

class PermisoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permisos = [
            ['seguridad', 'usuarios.gestionar', 'Crear, editar y desactivar usuarios'],
            ['seguridad', 'roles.gestionar', 'Configurar roles y permisos'],
            ['seguridad', 'respaldos.ejecutar', 'Generar y restaurar respaldos'],
            ['seguridad', 'parametros.editar', 'Editar parámetros generales'],
            ['clientes', 'clientes.gestionar', 'Registrar y editar clientes y equipos'],
            ['ordenes', 'ordenes.crear', 'Registrar órdenes y preórdenes'],
            ['ordenes', 'ordenes.cambiar_estado', 'Actualizar el estado de una orden'],
            ['ordenes', 'ordenes.asignar', 'Asignar o reasignar técnicos'],
            ['ordenes', 'ordenes.entregar', 'Registrar la entrega del equipo'],
            ['costeo', 'costeo.editar_formula', 'Crear o modificar fórmulas de costeo'],
            ['costeo', 'servicios.gestionar', 'Gestionar servicios y su receta de insumos'],
            ['cotizacion', 'cotizacion.emitir', 'Emitir cotizaciones'],
            ['cotizacion', 'cotizacion.autorizar_bajo_umbral', 'Autorizar cotizaciones bajo el precio mínimo'],
            ['mesa', 'mesa.operar', 'Usar la mesa de trabajo (sesiones, notas, evidencias, checklist)'],
            ['bodega', 'inventario.ver', 'Consultar existencias y kárdex'],
            ['bodega', 'inventario.ajustar', 'Registrar ajustes de inventario'],
            ['bodega', 'compras.registrar', 'Registrar compras'],
            ['bodega', 'requisiciones.solicitar', 'Solicitar materiales'],
            ['bodega', 'requisiciones.aprobar', 'Aprobar y despachar requisiciones'],
            ['bodega', 'guias.emitir', 'Emitir y recibir traslados entre sucursales'],
            ['caja', 'pagos.registrar', 'Registrar cobros y comprobantes'],
            ['reportes', 'reportes.ver', 'Generar reportes gerenciales'],
            ['agente', 'reglas.gestionar', 'Administrar la base de reglas del agente'],
        ];

        foreach ($permisos as [$modulo, $codigo, $descripcion]) {
            Permiso::updateOrCreate(
                ['codigo' => $codigo],
                ['modulo' => $modulo, 'descripcion' => $descripcion],
            );
        }
    }
}

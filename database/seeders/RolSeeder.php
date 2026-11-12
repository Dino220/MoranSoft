<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            'PROPIETARIO' => [
                'descripcion' => 'Acceso total; único autorizado a modificar fórmulas de costeo y usuarios',
                'permisos' => null,
            ],
            'ADMINISTRADOR' => [
                'descripcion' => 'Encargado de sucursal: recepción, cotización, entrega y cobro',
                'permisos' => [
                    'clientes.gestionar', 'ordenes.crear', 'ordenes.cambiar_estado', 'ordenes.asignar',
                    'ordenes.entregar', 'cotizacion.emitir', 'inventario.ver', 'requisiciones.aprobar',
                    'guias.emitir', 'pagos.registrar',
                ],
            ],
            'TECNICO' => [
                'descripcion' => 'Diagnóstico, reparación, mesa de trabajo y requisiciones',
                'permisos' => [
                    'ordenes.cambiar_estado', 'cotizacion.emitir', 'mesa.operar', 'inventario.ver',
                    'requisiciones.solicitar',
                ],
            ],
            'BODEGUERO' => [
                'descripcion' => 'Compras, despacho de requisiciones, traslados entre sucursales',
                'permisos' => [
                    'inventario.ver', 'inventario.ajustar', 'compras.registrar', 'requisiciones.aprobar',
                    'guias.emitir',
                ],
            ],
        ];

        foreach ($roles as $nombre => $datos) {
            $rol = Rol::updateOrCreate(
                ['nombre' => $nombre, 'taller_id' => null],
                ['descripcion' => $datos['descripcion'], 'es_sistema' => true],
            );

            $codigos = $datos['permisos'] ?? Permiso::query()->pluck('codigo')->all();

            $rol->permisos()->sync(
                Permiso::query()->whereIn('codigo', $codigos)->pluck('id')->all(),
            );
        }
    }
}

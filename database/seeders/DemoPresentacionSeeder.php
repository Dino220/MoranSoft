<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Compra;
use App\Models\CompraDetalle;
use App\Models\Cotizacion;
use App\Models\CotizacionDetalle;
use App\Models\Equipo;
use App\Models\InventarioLote;
use App\Models\InventarioSucursal;
use App\Models\ModeloEquipo;
use App\Models\OrdenDetalle;
use App\Models\OrdenDetalleLote;
use App\Models\OrdenServicio;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Rol;
use App\Models\InsumoBase;
use App\Models\Servicio;
use App\Models\ServicioInsumo;
use App\Models\SesionTrabajo;
use App\Models\Sucursal;
use App\Models\Taller;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

/**
 * Datos de ejemplo para presentar el avance: dos sucursales, técnicos, inventario con semáforo,
 * órdenes en todos los estados y trabajos cerrados que comparan lo cotizado con lo cobrado.
 *
 * No forma parte de DatabaseSeeder. Se ejecuta a propósito, después de migrate:fresh --seed:
 *   php artisan db:seed --class=DemoPresentacionSeeder
 */
class DemoPresentacionSeeder extends Seeder
{
    private Taller $taller;

    private Usuario $propietario;

    /** @var array<string, Sucursal> */
    private array $sucursales = [];

    /** @var array<string, Usuario> */
    private array $tecnicos = [];

    /** @var array<string, array<string, InventarioLote>> */
    private array $lotes = [];

    private int $consecutivoCliente = 0;

    public function run(): void
    {
        $this->taller = Taller::query()->where('nombre', 'Taller Demo')->firstOrFail();
        $this->propietario = Usuario::query()->where('email', 'propietario@moransoft.test')->firstOrFail();

        // Los datos de demo se cargan una sola vez; para repetirlos, migrate:fresh --seed.
        if (Cliente::query()->where('identificacion', '0920000001')->exists()) {
            $this->command?->warn('Los datos de demo ya estaban cargados. Para volver a empezar: php artisan migrate:fresh --seed');

            return;
        }

        $this->sucursales();
        $this->personal();
        $this->inventario();
        $this->insumosDeServicios();
        $this->compras();
        $this->trabajosCerrados();
        $this->ordenesActivas();
        $this->cotizacionesVarias();

        $this->command?->info('Datos de presentación listos. Cuentas (clave Cambiar123!):');
        $this->command?->line('  propietario@moransoft.test  (ve las dos sucursales)');
        $this->command?->line('  tecnico.matriz@moransoft.test / tecnico.norte@moransoft.test');
        $this->command?->line('  bodega@moransoft.test');
    }

    private function sucursales(): void
    {
        $this->sucursales['MAT'] = Sucursal::query()->where('taller_id', $this->taller->id)->where('codigo', 'MAT')->firstOrFail();
        $this->sucursales['NOR'] = Sucursal::updateOrCreate(
            ['taller_id' => $this->taller->id, 'codigo' => 'NOR'],
            ['nombre' => 'Sucursal Norte', 'direccion' => 'Guayaquil, norte (dato de prueba)', 'es_matriz' => false, 'activo' => true],
        );
        $this->propietario->sucursales()->syncWithoutDetaching([$this->sucursales['NOR']->id => ['es_principal' => false]]);
    }

    private function personal(): void
    {
        $rolTecnico = (int) Rol::query()->where('nombre', 'TECNICO')->whereNull('taller_id')->value('id');
        $rolBodega = (int) Rol::query()->where('nombre', 'BODEGUERO')->whereNull('taller_id')->value('id');

        $defs = [
            ['tecnico.matriz@moransoft.test', 'Carlos', 'Mera', '0901000001', $rolTecnico, 6.50, 'MAT', 'matriz'],
            ['tecnico.norte@moransoft.test', 'Luis', 'Villón', '0901000002', $rolTecnico, 5.80, 'NOR', 'norte'],
            ['bodega@moransoft.test', 'Andrea', 'Suárez', '0901000003', $rolBodega, null, 'MAT', null],
        ];

        foreach ($defs as [$email, $nombres, $apellidos, $cedula, $rol, $costo, $suc, $clave]) {
            $u = Usuario::updateOrCreate(['email' => $email], [
                'taller_id' => $this->taller->id, 'rol_id' => $rol, 'cedula' => $cedula, 'nombres' => $nombres,
                'apellidos' => $apellidos, 'password' => 'Cambiar123!', 'costo_hora' => $costo, 'activo' => true,
            ]);
            $u->sucursales()->syncWithoutDetaching([$this->sucursales[$suc]->id => ['es_principal' => true]]);
            if ($clave) {
                $this->tecnicos[$suc] = $u;
            }
        }
    }

    private function inventario(): void
    {
        $proveedor = Proveedor::updateOrCreate(['taller_id' => $this->taller->id, 'nombre' => 'Importadora Electrónica del Pacífico'], ['activo' => true]);

        // codigo => [nombre, costo, precio, stock MAT, mín MAT, stock NOR, mín NOR]
        $catalogo = [
            'FUE-32' => ['Fuente de poder 32"', 18, 38, 9, 3, 1, 3],
            'TCON-43' => ['Placa T-CON 43"', 24, 52, 4, 3, 0, 2],
            'BAR-LED50' => ['Tira de retroiluminación LED 50"', 14, 32, 12, 4, 6, 4],
            'MAIN-55' => ['Placa principal 55"', 55, 110, 2, 2, 5, 2],
            'PAR-8' => ['Parlante 8 ohm', 4, 11, 14, 5, 0, 5],
            'CAP-1000' => ['Capacitor 1000uF 25V', 0.4, 1.5, 60, 20, 8, 20],
            'WIFI-MOD' => ['Módulo Wi-Fi Smart TV', 9, 22, 7, 3, 6, 3],
            'CABLE-LVDS' => ['Cable LVDS', 3, 9, 3, 4, 10, 4],
            'ESTANO' => ['Estaño para soldar', 0.06, 0.15, 800, 200, 400, 200],
            'FLUX' => ['Flux en pasta', 0.05, 0.12, 500, 100, 300, 100],
            'ALCOHOL-ISO' => ['Alcohol isopropílico', 0.01, 0.03, 2000, 500, 1000, 500],
        ];

        foreach ($catalogo as $codigo => [$nombre, $costo, $precio, $sm, $mm, $sn, $mn]) {
            $producto = Producto::updateOrCreate(
                ['taller_id' => $this->taller->id, 'codigo' => $codigo],
                ['nombre' => $nombre, 'unidad' => ['ESTANO' => 'g', 'FLUX' => 'g', 'ALCOHOL-ISO' => 'ml'][$codigo] ?? 'unidad', 'precio_venta' => $precio, 'iva_porcentaje' => 15, 'requiere_serie' => false, 'activo' => true],
            );

            foreach (['MAT' => [$sm, $mm], 'NOR' => [$sn, $mn]] as $cod => [$stock, $min]) {
                $sucursal = $this->sucursales[$cod];
                InventarioSucursal::updateOrCreate(
                    ['sucursal_id' => $sucursal->id, 'producto_id' => $producto->id],
                    ['taller_id' => $this->taller->id, 'stock' => $stock, 'stock_minimo' => $min, 'ubicacion' => 'Estante '.chr(65 + (crc32($codigo) % 4)).'-'.(1 + (crc32($codigo.$cod) % 6))],
                );
                $this->lotes[$cod][$codigo] = InventarioLote::create([
                    'taller_id' => $this->taller->id, 'sucursal_id' => $sucursal->id, 'producto_id' => $producto->id,
                    'proveedor_id' => $proveedor->id, 'referencia_compra' => 'INICIAL', 'costo_unitario' => $costo,
                    'cantidad_inicial' => max(100, $stock), 'cantidad_disponible' => max(0, $stock), 'fecha_ingreso' => now()->subMonths(2),
                ]);
            }
        }
    }

    /**
     * Cada servicio frecuente usa un repuesto; así el precio estimado al cotizar incluye su costo.
     */
    private function insumosDeServicios(): void
    {
        foreach (['ESTANO' => 20, 'FLUX' => 10, 'ALCOHOL-ISO' => 30] as $codigo => $cantidad) {
            $pr = Producto::query()->where('taller_id', $this->taller->id)->where('codigo', $codigo)->first();

            if ($pr) {
                InsumoBase::updateOrCreate(['taller_id' => $this->taller->id, 'producto_id' => $pr->id], ['cantidad' => $cantidad]);
            }
        }

        foreach (['SRV-FUENTE' => 'FUE-32', 'SRV-TCON' => 'TCON-43', 'SRV-BACKLIGHT' => 'BAR-LED50', 'SRV-MAIN' => 'MAIN-55', 'SRV-AUDIO' => 'PAR-8', 'SRV-SMART' => 'WIFI-MOD', 'SRV-HDMI' => 'CABLE-LVDS'] as $servicio => $producto) {
            $sv = Servicio::query()->where('taller_id', $this->taller->id)->where('codigo', $servicio)->first();
            $pr = Producto::query()->where('taller_id', $this->taller->id)->where('codigo', $producto)->first();

            if ($sv && $pr) {
                ServicioInsumo::updateOrCreate(['servicio_id' => $sv->id, 'producto_id' => $pr->id], ['taller_id' => $this->taller->id, 'cantidad' => 1]);
            }
        }
    }

    private function compras(): void
    {
        $proveedor = Proveedor::query()->where('nombre', 'Importadora Electrónica del Pacífico')->firstOrFail();

        foreach (['MAT' => ['PAR-8', 20], 'NOR' => ['TCON-43', 6]] as $cod => [$codigoProducto, $cantidad]) {
            $producto = Producto::query()->where('codigo', $codigoProducto)->firstOrFail();
            $compra = Compra::create([
                'taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursales[$cod]->id, 'proveedor_id' => $proveedor->id,
                'usuario_id' => $this->propietario->id, 'fecha_compra' => now()->toDateString(), 'referencia_factura' => '001-001-00000'.($cod === 'MAT' ? '41' : '42'),
            ]);
            CompraDetalle::create([
                'taller_id' => $this->taller->id, 'compra_id' => $compra->id, 'producto_id' => $producto->id,
                'cantidad' => $cantidad, 'precio_unitario' => 4, 'descuento' => 0, 'iva_porcentaje' => 15,
            ]);
        }
    }

    private function cliente(): Cliente
    {
        $nombres = [['María', 'Vera'], ['Luis', 'Ortiz'], ['Ana', 'Zambrano'], ['Pedro', 'Macías'], ['Rosa', 'Intriago'], ['Jorge', 'Cedeño'], ['Elena', 'Quimí'], ['Marco', 'Alvarado'], ['Sofía', 'Plúas'], ['Diego', 'Naranjo'], ['Carla', 'Bajaña'], ['Iván', 'Loor']];
        [$n, $a] = $nombres[$this->consecutivoCliente % count($nombres)];
        $this->consecutivoCliente++;

        return Cliente::create([
            'taller_id' => $this->taller->id, 'tipo_identificacion' => 'cedula', 'identificacion' => '09'.str_pad((string) (20000000 + $this->consecutivoCliente), 8, '0'),
            'nombres' => $n, 'apellidos' => $a, 'celular' => '099'.str_pad((string) (1000000 + $this->consecutivoCliente), 7, '0'),
            'email' => strtolower($n).'.'.strtolower($a).$this->consecutivoCliente.'@correo.test', 'activo' => true,
        ]);
    }

    private function equipo(Cliente $cliente): Equipo
    {
        $datos = ['taller_id' => $this->taller->id, 'cliente_id' => $cliente->id];
        $modelo = ModeloEquipo::query()->inRandomOrder()->value('id');
        if ($modelo) {
            $datos['modelo_equipo_id'] = $modelo;
        }

        return Equipo::factory()->create($datos);
    }

    /**
     * Trabajos entregados que nacieron de una cotización. [sucursal, mano de obra, repuesto (código, precio), ajuste final, minutos, días atrás]
     */
    private function trabajosCerrados(): void
    {
        $casos = [
            ['MAT', 45, ['FUE-32', 38], 0, 150, 38],
            ['NOR', 60, ['TCON-43', 52], 15, 210, 33],
            ['MAT', 40, ['BAR-LED50', 32], -8, 120, 29],
            ['NOR', 35, ['WIFI-MOD', 22], 0, 90, 24],
            ['MAT', 80, ['MAIN-55', 110], 30, 330, 19],
            ['NOR', 30, ['PAR-8', 11], -5, 75, 13],
            ['MAT', 55, ['CABLE-LVDS', 9], 12, 160, 7],
            ['NOR', 50, ['BAR-LED50', 32], 0, 140, 3],
        ];

        foreach ($casos as [$cod, $manoObra, [$codigoRep, $precioRep], $ajuste, $minutos, $dias]) {
            $sucursal = $this->sucursales[$cod];
            $tecnico = $this->tecnicos[$cod];
            $cliente = $this->cliente();
            $equipo = $this->equipo($cliente);
            $producto = Producto::query()->where('codigo', $codigoRep)->firstOrFail();

            $cotizacion = Cotizacion::create([
                'taller_id' => $this->taller->id, 'sucursal_id' => $sucursal->id, 'cliente_id' => $cliente->id, 'equipo_id' => $equipo->id,
            ]);
            foreach ([['mano_obra', 'Diagnóstico y reparación', $manoObra, null], ['repuesto', $producto->nombre, $precioRep, $producto->id]] as [$tipo, $desc, $precio, $prodId]) {
                CotizacionDetalle::create([
                    'taller_id' => $this->taller->id, 'cotizacion_id' => $cotizacion->id, 'tipo' => $tipo, 'descripcion' => $desc,
                    'cantidad' => 1, 'precio_unitario' => $precio, 'descuento' => 0, 'iva_porcentaje' => 15,
                ]);
            }

            $orden = OrdenServicio::create([
                'taller_id' => $this->taller->id, 'sucursal_id' => $sucursal->id, 'cliente_id' => $cliente->id, 'equipo_id' => $equipo->id,
                'tipo_servicio' => 'reparacion', 'prioridad' => 'normal', 'falla_reportada' => 'Reparación según cotización '.$cotizacion->numero,
                'garantia_tipo' => 'dias', 'garantia_valor' => 30, 'recibido_por_usuario_id' => $this->propietario->id,
            ]);
            $orden->forceFill(['tecnico_id' => $tecnico->id])->saveQuietly();

            $lineaRepuesto = null;
            foreach ([['mano_obra', 'Diagnóstico y reparación', $manoObra + $ajuste, null], ['repuesto', $producto->nombre, $precioRep, $producto->id]] as [$tipo, $desc, $precio, $prodId]) {
                $linea = OrdenDetalle::create([
                    'taller_id' => $this->taller->id, 'orden_servicio_id' => $orden->id, 'tipo' => $tipo, 'descripcion' => $desc,
                    'cantidad' => 1, 'precio_unitario' => $precio, 'descuento' => 0, 'iva_porcentaje' => 15, 'producto_id' => $prodId,
                ]);
                if ($tipo === 'repuesto') {
                    $lineaRepuesto = $linea;
                }
            }

            $lote = $this->lotes[$cod][$codigoRep];
            OrdenDetalleLote::create([
                'taller_id' => $this->taller->id, 'orden_detalle_id' => $lineaRepuesto->id, 'lote_id' => $lote->id,
                'cantidad' => 1, 'costo_unitario' => $lote->costo_unitario,
            ]);

            $inicio = now()->subDays($dias)->setTime(9, 0);
            SesionTrabajo::create([
                'taller_id' => $this->taller->id, 'orden_servicio_id' => $orden->id, 'tecnico_id' => $tecnico->id,
                'inicio' => $inicio, 'fin' => $inicio->copy()->addMinutes($minutos), 'minutos' => $minutos,
                'costo_hora' => $tecnico->costo_hora, 'costo_mano_obra' => round($minutos / 60 * (float) $tecnico->costo_hora, 2),
            ]);

            $orden = $orden->fresh();
            Pago::create([
                'taller_id' => $this->taller->id, 'orden_servicio_id' => $orden->id, 'monto' => $orden->total,
                'forma_pago' => $dias % 2 === 0 ? 'efectivo' : 'transferencia', 'fecha' => now()->subDays($dias)->setTime(17, 30), 'usuario_id' => $this->propietario->id,
            ]);

            foreach ([OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_EN_REPARACION, OrdenServicio::ESTADO_LISTO, OrdenServicio::ESTADO_ENTREGADO] as $estado) {
                $orden->cambiarEstado($estado, $this->propietario, 'Dato de ejemplo');
            }

            $cotizacion->forceFill(['estado' => Cotizacion::CONVERTIDA, 'orden_servicio_id' => $orden->id])->saveQuietly();
        }
    }

    private function ordenesActivas(): void
    {
        // [sucursal, falla, estado final, prioridad, con técnico]
        $casos = [
            ['MAT', 'No enciende, parpadea la luz roja', OrdenServicio::ESTADO_RECIBIDO, 'normal', false],
            ['NOR', 'Pantalla con líneas verticales', OrdenServicio::ESTADO_RECIBIDO, 'urgente', false],
            ['MAT', 'Sin sonido en todas las fuentes', OrdenServicio::ESTADO_EN_DIAGNOSTICO, 'normal', true],
            ['NOR', 'Se apaga solo a los pocos minutos', OrdenServicio::ESTADO_EN_DIAGNOSTICO, 'urgente', true],
            ['MAT', 'Imagen oscura, se ve apenas con linterna', OrdenServicio::ESTADO_ESPERANDO_APROBACION, 'normal', true],
            ['NOR', 'Smart TV no se conecta a Wi-Fi', OrdenServicio::ESTADO_ESPERANDO_APROBACION, 'normal', true],
            ['MAT', 'Mancha oscura en una esquina', OrdenServicio::ESTADO_EN_REPARACION, 'urgente', true],
            ['MAT', 'Control remoto no responde y no enciende', OrdenServicio::ESTADO_EN_REPARACION, 'normal', true],
            ['NOR', 'Sonido con ruido y zumbido', OrdenServicio::ESTADO_EN_REPARACION, 'normal', true],
            ['NOR', 'Pantalla rota por golpe', OrdenServicio::ESTADO_LISTO, 'normal', true],
            ['MAT', 'Cambio de fuente de poder', OrdenServicio::ESTADO_LISTO, 'normal', true],
        ];

        $cadena = [
            OrdenServicio::ESTADO_RECIBIDO => [],
            OrdenServicio::ESTADO_EN_DIAGNOSTICO => [OrdenServicio::ESTADO_EN_DIAGNOSTICO],
            OrdenServicio::ESTADO_ESPERANDO_APROBACION => [OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_ESPERANDO_APROBACION],
            OrdenServicio::ESTADO_EN_REPARACION => [OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_EN_REPARACION],
            OrdenServicio::ESTADO_LISTO => [OrdenServicio::ESTADO_EN_DIAGNOSTICO, OrdenServicio::ESTADO_EN_REPARACION, OrdenServicio::ESTADO_LISTO],
        ];

        foreach ($casos as [$cod, $falla, $estado, $prioridad, $conTecnico]) {
            $cliente = $this->cliente();
            $orden = OrdenServicio::create([
                'taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursales[$cod]->id, 'cliente_id' => $cliente->id,
                'equipo_id' => $this->equipo($cliente)->id, 'tipo_servicio' => 'reparacion', 'prioridad' => $prioridad,
                'falla_reportada' => $falla, 'garantia_tipo' => 'sin_garantia', 'recibido_por_usuario_id' => $this->propietario->id,
            ]);
            if ($conTecnico) {
                $orden->forceFill(['tecnico_id' => $this->tecnicos[$cod]->id])->saveQuietly();
            }
            foreach ($cadena[$estado] as $paso) {
                $orden->cambiarEstado($paso, $this->propietario, 'Dato de ejemplo');
            }
            $orden->forceFill(['created_at' => now()->subDays(random_int(1, 9))])->saveQuietly();
        }
    }

    private function cotizacionesVarias(): void
    {
        // [sucursal, estado, precio de la línea]
        foreach ([['MAT', Cotizacion::BORRADOR, 70], ['NOR', Cotizacion::BORRADOR, 55], ['MAT', Cotizacion::ENVIADA, 95], ['NOR', Cotizacion::ENVIADA, 40], ['MAT', Cotizacion::RECHAZADA, 120], ['NOR', Cotizacion::APROBADA, 85]] as [$cod, $estado, $precio]) {
            $cliente = $this->cliente();
            $cotizacion = Cotizacion::create([
                'taller_id' => $this->taller->id, 'sucursal_id' => $this->sucursales[$cod]->id, 'cliente_id' => $cliente->id, 'equipo_id' => $this->equipo($cliente)->id,
            ]);
            CotizacionDetalle::create([
                'taller_id' => $this->taller->id, 'cotizacion_id' => $cotizacion->id, 'tipo' => 'mano_obra', 'descripcion' => 'Reparación',
                'cantidad' => 1, 'precio_unitario' => $precio, 'descuento' => 0, 'iva_porcentaje' => 15,
            ]);
            if ($estado !== Cotizacion::BORRADOR) {
                $cotizacion->forceFill(['estado' => $estado])->saveQuietly();
            }
        }
    }
}

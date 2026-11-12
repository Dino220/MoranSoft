<?php

use App\Http\Controllers\AbandonoWebController;
use App\Http\Controllers\AmpliacionOrdenWebController;
use App\Http\Controllers\AvisoWebController;
use App\Http\Controllers\CasoCotizacionWebController;
use App\Http\Controllers\CategoriaProductoWebController;
use App\Http\Controllers\CompraWebController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\CosteoWebController;
use App\Http\Controllers\CotizacionWebController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmpresaWebController;
use App\Http\Controllers\EquilibrioWebController;
use App\Http\Controllers\EvidenciaWebController;
use App\Http\Controllers\InsumoBaseWebController;
use App\Http\Controllers\InventarioWebController;
use App\Http\Controllers\MesaTrabajoController;
use App\Http\Controllers\OrdenWebController;
use App\Http\Controllers\ParametrosWebController;
use App\Http\Controllers\ProductoWebController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProveedorWebController;
use App\Http\Controllers\ReabastecimientoWebController;
use App\Http\Controllers\ReporteWebController;
use App\Http\Controllers\RolWebController;
use App\Http\Controllers\SeguimientoController;
use App\Http\Controllers\SeguimientoWebController;
use App\Http\Controllers\SolicitudInsumoWebController;
use App\Http\Controllers\SucursalWebController;
use App\Http\Controllers\UsuarioWebController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('inicio');

// Formulario de la página de inicio: lleva al estado de la orden con el código corto.
Route::get('/consultar', function (Request $request) {
    $codigo = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('codigo')));

    return $codigo === ''
        ? redirect()->route('inicio')
        : redirect()->route('seguimiento.publico', $codigo);
})->middleware('throttle:30,1')->name('consultar');

Route::get('/sitemap.xml', function () {
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>'.e(route('inicio')).'</loc></url></urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml']);
})->name('sitemap');

Route::get('/dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::middleware('permiso:ordenes.crear,ordenes.cambiar_estado,ordenes.asignar,mesa.operar')->group(function () {
        Route::get('/ordenes', [OrdenWebController::class, 'index'])->name('ordenes.index');
        Route::get('/ordenes/{id}', [OrdenWebController::class, 'show'])->whereNumber('id')->name('ordenes.show');
    });
    Route::post('/ordenes/{id}/estado', [OrdenWebController::class, 'cambiarEstado'])
        ->whereNumber('id')->middleware('permiso:ordenes.cambiar_estado')->name('ordenes.estado');
    Route::post('/ordenes/{id}/tecnico', [OrdenWebController::class, 'asignar'])
        ->whereNumber('id')->middleware('permiso:ordenes.asignar')->name('ordenes.asignar');

    Route::middleware('permiso:mesa.operar')->group(function () {
        Route::post('/ordenes/{id}/notas', [OrdenWebController::class, 'agregarNota'])->whereNumber('id')->name('ordenes.notas');
        Route::post('/ordenes/{id}/sesion/iniciar', [OrdenWebController::class, 'iniciarSesion'])->whereNumber('id')->name('ordenes.sesion.iniciar');
        Route::post('/sesion/finalizar', [OrdenWebController::class, 'finalizarSesion'])->name('sesion.finalizar');
    });

    Route::middleware('permiso:ordenes.crear,ordenes.cambiar_estado,ordenes.asignar,mesa.operar')->group(function () {
        Route::get('/evidencias/{id}', [EvidenciaWebController::class, 'ver'])->whereNumber('id')->name('evidencias.ver');
    });
    Route::middleware('permiso:ordenes.crear,ordenes.cambiar_estado,mesa.operar')->group(function () {
        Route::post('/ordenes/{id}/evidencias', [EvidenciaWebController::class, 'store'])->whereNumber('id')->name('evidencias.store');
        Route::delete('/evidencias/{id}', [EvidenciaWebController::class, 'destroy'])->whereNumber('id')->name('evidencias.destroy');
    });

    Route::middleware('permiso:reglas.gestionar,servicios.gestionar')->prefix('casos')->name('casos.')->group(function () {
        Route::get('/', [CasoCotizacionWebController::class, 'index'])->name('index');
        Route::get('/nuevo', [CasoCotizacionWebController::class, 'create'])->name('create');
        Route::post('/', [CasoCotizacionWebController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [CasoCotizacionWebController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [CasoCotizacionWebController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/activo', [CasoCotizacionWebController::class, 'alternarActivo'])->whereNumber('id')->name('activo');
        Route::delete('/{id}', [CasoCotizacionWebController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    Route::middleware('permiso:parametros.editar')->prefix('empresa')->name('empresa.')->group(function () {
        Route::get('/', [EmpresaWebController::class, 'edit'])->name('edit');
        Route::put('/', [EmpresaWebController::class, 'update'])->name('update');
    });

    Route::middleware('permiso:ordenes.crear,ordenes.cambiar_estado,cotizacion.emitir')->prefix('avisos')->name('avisos.')->group(function () {
        Route::get('/', [AvisoWebController::class, 'index'])->name('index');
        Route::post('/', [AvisoWebController::class, 'enviar'])->name('enviar');
    });

    Route::middleware('permiso:parametros.editar')->group(function () {
        Route::get('/avisos/plantillas', [AvisoWebController::class, 'plantillas'])->name('avisos.plantillas');
        Route::put('/avisos/plantillas/{id}', [AvisoWebController::class, 'actualizarPlantilla'])->whereNumber('id')->name('avisos.plantillas.actualizar');
    });

    Route::middleware('permiso:roles.gestionar')->prefix('roles')->name('roles.')->group(function () {
        Route::get('/', [RolWebController::class, 'index'])->name('index');
        Route::get('/nuevo', [RolWebController::class, 'create'])->name('create');
        Route::post('/', [RolWebController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [RolWebController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [RolWebController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [RolWebController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    Route::middleware('permiso:parametros.editar')->group(function () {
        Route::get('/parametros', [ParametrosWebController::class, 'edit'])->name('parametros.edit');
        Route::put('/parametros', [ParametrosWebController::class, 'update'])->name('parametros.update');
    });

    Route::get('/mesa', MesaTrabajoController::class)->middleware('permiso:mesa.operar')->name('mesa.index');

    Route::get('/equilibrio', [EquilibrioWebController::class, 'index'])->middleware('permiso:reportes.ver')->name('equilibrio.index');
    Route::post('/equilibrio', [EquilibrioWebController::class, 'store'])->middleware('permiso:parametros.editar')->name('equilibrio.store');
    Route::delete('/equilibrio/{id}', [EquilibrioWebController::class, 'destroy'])->whereNumber('id')->middleware('permiso:parametros.editar')->name('equilibrio.destroy');

    Route::middleware('permiso:reportes.ver')->prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/', [ReporteWebController::class, 'index'])->name('index');
        Route::get('/cierres.csv', [ReporteWebController::class, 'cierresCsv'])->name('cierres-csv');
    });

    Route::middleware('permiso:compras.registrar')->prefix('compras')->name('compras.')->group(function () {
        Route::get('/', [CompraWebController::class, 'index'])->name('index');
        Route::get('/nueva', [CompraWebController::class, 'create'])->name('create');
        Route::post('/', [CompraWebController::class, 'store'])->name('store');
        Route::get('/{id}', [CompraWebController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/recibir', [CompraWebController::class, 'recibir'])->whereNumber('id')->name('recibir');
        Route::post('/{id}/anular', [CompraWebController::class, 'anular'])->whereNumber('id')->name('anular');
    });

    Route::post('/ordenes/{id}/solicitudes-insumo', [SolicitudInsumoWebController::class, 'store'])
        ->whereNumber('id')->middleware('permiso:mesa.operar,ordenes.cambiar_estado')->name('solicitudes-insumo.store');
    Route::post('/ordenes/{id}/insumos-base/registrar', [SolicitudInsumoWebController::class, 'registrarUso'])
        ->whereNumber('id')->middleware('permiso:mesa.operar,ordenes.cambiar_estado')->name('ordenes.insumos-base.registrar');
    Route::post('/ordenes/{id}/ampliaciones', [AmpliacionOrdenWebController::class, 'store'])
        ->whereNumber('id')->middleware('permiso:mesa.operar,ordenes.cambiar_estado')->name('ampliaciones.store');
    Route::post('/ampliaciones/{id}/aprobar', [AmpliacionOrdenWebController::class, 'aprobar'])
        ->whereNumber('id')->middleware('permiso:servicios.gestionar')->name('ampliaciones.aprobar');
    Route::post('/ampliaciones/{id}/rechazar', [AmpliacionOrdenWebController::class, 'rechazar'])
        ->whereNumber('id')->middleware('permiso:servicios.gestionar')->name('ampliaciones.rechazar');
    Route::post('/solicitudes-insumo/{id}/aprobar', [SolicitudInsumoWebController::class, 'aprobar'])
        ->whereNumber('id')->middleware('permiso:servicios.gestionar')->name('solicitudes-insumo.aprobar');
    Route::post('/solicitudes-insumo/{id}/rechazar', [SolicitudInsumoWebController::class, 'rechazar'])
        ->whereNumber('id')->middleware('permiso:servicios.gestionar')->name('solicitudes-insumo.rechazar');

    Route::middleware('permiso:servicios.gestionar')->group(function () {
        Route::get('/costeo', [CosteoWebController::class, 'index'])->name('costeo.index');
        Route::patch('/costeo/{id}', [CosteoWebController::class, 'update'])->whereNumber('id')->name('costeo.update');
        Route::post('/costeo/foto', [CosteoWebController::class, 'foto'])->name('costeo.foto');
    });

    Route::middleware('permiso:servicios.gestionar')->prefix('insumos-base')->name('insumos-base.')->group(function () {
        Route::get('/', [InsumoBaseWebController::class, 'index'])->name('index');
        Route::post('/', [InsumoBaseWebController::class, 'store'])->name('store');
        Route::delete('/{id}', [InsumoBaseWebController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    Route::middleware('permiso:compras.registrar,inventario.ajustar')->prefix('categorias')->name('categorias.')->group(function () {
        Route::get('/', [CategoriaProductoWebController::class, 'index'])->name('index');
        Route::post('/', [CategoriaProductoWebController::class, 'store'])->name('store');
        Route::put('/{id}', [CategoriaProductoWebController::class, 'update'])->whereNumber('id')->name('update');
        Route::delete('/{id}', [CategoriaProductoWebController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });

    Route::middleware('permiso:compras.registrar,inventario.ajustar')->prefix('productos')->name('productos.')->group(function () {
        Route::get('/', [ProductoWebController::class, 'index'])->name('index');
        Route::get('/nuevo', [ProductoWebController::class, 'create'])->name('create');
        Route::post('/', [ProductoWebController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [ProductoWebController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [ProductoWebController::class, 'update'])->whereNumber('id')->name('update');
    });

    Route::middleware('permiso:compras.registrar')->prefix('proveedores')->name('proveedores.')->group(function () {
        Route::get('/', [ProveedorWebController::class, 'index'])->name('index');
        Route::get('/nuevo', [ProveedorWebController::class, 'create'])->name('create');
        Route::post('/', [ProveedorWebController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [ProveedorWebController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [ProveedorWebController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/activo', [ProveedorWebController::class, 'alternarActivo'])->whereNumber('id')->name('activo');
    });

    Route::middleware('permiso:parametros.editar')->prefix('sucursales')->name('sucursales.')->group(function () {
        Route::get('/', [SucursalWebController::class, 'index'])->name('index');
        Route::get('/nueva', [SucursalWebController::class, 'create'])->name('create');
        Route::post('/', [SucursalWebController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [SucursalWebController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [SucursalWebController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/activo', [SucursalWebController::class, 'alternarActivo'])->whereNumber('id')->name('activo');
    });

    Route::middleware('permiso:usuarios.gestionar')->prefix('usuarios')->name('usuarios.')->group(function () {
        Route::get('/', [UsuarioWebController::class, 'index'])->name('index');
        Route::get('/nuevo', [UsuarioWebController::class, 'create'])->name('create');
        Route::post('/', [UsuarioWebController::class, 'store'])->name('store');
        Route::get('/{id}/editar', [UsuarioWebController::class, 'edit'])->whereNumber('id')->name('edit');
        Route::put('/{id}', [UsuarioWebController::class, 'update'])->whereNumber('id')->name('update');
        Route::post('/{id}/desbloquear', [UsuarioWebController::class, 'desbloquear'])->whereNumber('id')->name('desbloquear');
        Route::post('/{id}/activo', [UsuarioWebController::class, 'alternarActivo'])->whereNumber('id')->name('activo');
    });

    Route::middleware('permiso:inventario.ajustar,ordenes.entregar')->prefix('abandonos')->name('abandonos.')->group(function () {
        Route::get('/', [AbandonoWebController::class, 'index'])->name('index');
        Route::post('/ordenes/{ordenId}/declarar', [AbandonoWebController::class, 'declarar'])->whereNumber('ordenId')->name('declarar');
        Route::post('/{id}/desarmar', [AbandonoWebController::class, 'desarmar'])->whereNumber('id')->name('desarmar');
        Route::post('/{id}/chatarra', [AbandonoWebController::class, 'chatarra'])->whereNumber('id')->name('chatarra');
    });

    Route::get('/reabastecimiento', [ReabastecimientoWebController::class, 'index'])
        ->middleware('permiso:inventario.ver')->name('reabastecimiento.index');
    Route::get('/inventario', [InventarioWebController::class, 'index'])
        ->middleware('permiso:inventario.ver')->name('inventario.index');
    Route::post('/inventario/{id}/ajustar', [InventarioWebController::class, 'ajustar'])
        ->whereNumber('id')->middleware('permiso:inventario.ajustar')->name('inventario.ajustar');
    Route::get('/inventario/movimientos', [InventarioWebController::class, 'movimientos'])
        ->middleware('permiso:inventario.ver')->name('inventario.movimientos');
    Route::post('/inventario/abandono', [InventarioWebController::class, 'abandono'])
        ->middleware('permiso:inventario.ajustar')->name('inventario.abandono');
    Route::post('/inventario/{id}/minimo', [InventarioWebController::class, 'minimo'])
        ->whereNumber('id')->middleware('permiso:inventario.ajustar')->name('inventario.minimo');

    Route::middleware('permiso:cotizacion.emitir')->prefix('cotizaciones')->name('cotizaciones.')->group(function () {
        Route::get('/', [CotizacionWebController::class, 'index'])->name('index');
        Route::get('/nueva', [CotizacionWebController::class, 'crear'])->name('crear');
        Route::get('/clientes', [CotizacionWebController::class, 'buscarClientes'])->name('clientes');
        Route::post('/', [CotizacionWebController::class, 'guardar'])->name('guardar');
        Route::post('/{id}/lineas', [CotizacionWebController::class, 'agregarLinea'])->whereNumber('id')->name('lineas.agregar');
        Route::delete('/{id}/lineas/{lineaId}', [CotizacionWebController::class, 'quitarLinea'])->whereNumber(['id', 'lineaId'])->name('lineas.quitar');
        Route::get('/{id}/cliente', [CotizacionWebController::class, 'paraCliente'])->whereNumber('id')->name('cliente');
        Route::get('/{id}/pdf', [CotizacionWebController::class, 'pdf'])->whereNumber('id')->name('pdf');
        Route::put('/{id}/documento', [CotizacionWebController::class, 'documento'])->whereNumber('id')->name('documento');
        Route::get('/{id}', [CotizacionWebController::class, 'show'])->whereNumber('id')->name('show');
        Route::post('/{id}/ajuste', [CotizacionWebController::class, 'ajustar'])->whereNumber('id')->name('ajustar');
        Route::delete('/{id}/ajuste', [CotizacionWebController::class, 'quitarAjuste'])->whereNumber('id')->name('quitar-ajuste');
        Route::post('/{id}/emitir', [CotizacionWebController::class, 'emitir'])->whereNumber('id')->name('emitir');
        Route::post('/{id}/aprobar', [CotizacionWebController::class, 'aprobar'])->whereNumber('id')->name('aprobar');
        Route::post('/{id}/rechazar', [CotizacionWebController::class, 'rechazar'])->whereNumber('id')->name('rechazar');
        Route::post('/{id}/convertir', [CotizacionWebController::class, 'convertir'])->whereNumber('id')->name('convertir');
        Route::post('/{id}/autorizar', [CotizacionWebController::class, 'autorizar'])
            ->whereNumber('id')->middleware('permiso:cotizacion.autorizar_bajo_umbral')->name('autorizar');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Consulta pública del estado de una orden con el código que recibe el cliente (para la app móvil y la web).
Route::get('/seguimiento/{token}', SeguimientoController::class)
    ->middleware('throttle:30,1')
    ->name('seguimiento');

// Página del QR: lo que ve el cliente al escanear el comprobante con la cámara, sin app ni cuenta.
Route::get('/s/{token}', SeguimientoWebController::class)
    ->middleware('throttle:30,1')
    ->name('seguimiento.publico');

// PDF de la cotización con enlace firmado y temporal: es lo que se manda por WhatsApp.
Route::get('/c/{id}/pdf', [CotizacionWebController::class, 'pdfPublico'])
    ->whereNumber('id')->middleware(['signed', 'throttle:30,1'])->name('cotizaciones.pdf-publico');

// Logo de la empresa: público porque sale en el comprobante y en la página del cliente.
Route::get('/taller/{id}/logo', [EmpresaWebController::class, 'logo'])->whereNumber('id')->name('taller.logo');

// Comprobante de ingreso con el QR, para imprimir y entregar al cliente.
Route::get('/ordenes/{id}/comprobante', ComprobanteController::class)
    ->whereNumber('id')
    ->middleware(['auth', 'permiso:ordenes.crear,ordenes.cambiar_estado'])
    ->name('ordenes.comprobante');

require __DIR__.'/auth.php';

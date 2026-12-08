<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\SalaController;
use App\Http\Controllers\MesaController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\MedioPagoController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\SalonController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\ComprobanteController;
use App\Http\Controllers\SunatController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\PromocionController;
use App\Http\Controllers\ReservaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RespaldoController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::get('/inicio', fn() => Inertia::render('Inicio'))
        ->name('inicio');

    Route::get('/perfil', [ProfileController::class, 'edit'])
        ->name('profile.edit');
    Route::patch('/perfil', [ProfileController::class, 'update'])
        ->name('profile.update');

    // Usuarios
    Route::get('/usuarios', [UserController::class, 'index'])
        ->name('usuarios.index')->middleware('can:usuarios.ver');
    Route::post('/usuarios', [UserController::class, 'store'])
        ->name('usuarios.store')->middleware('can:usuarios.crear');
    Route::put('/usuarios/{user}', [UserController::class, 'update'])
        ->name('usuarios.update')->middleware('can:usuarios.editar');
    Route::patch('/usuarios/{user}/estado', [UserController::class, 'toggleEstado'])
        ->name('usuarios.estado')->middleware('can:usuarios.estado');
    Route::delete('/usuarios/{user}', [UserController::class, 'destroy'])
        ->name('usuarios.destroy')->middleware('can:usuarios.eliminar');

    // Roles
    Route::get('/roles', [RoleController::class, 'index'])
        ->name('roles.index')->middleware('can:roles.ver');
    Route::post('/roles', [RoleController::class, 'store'])
        ->name('roles.store')->middleware('can:roles.crear');
    Route::put('/roles/{role}', [RoleController::class, 'update'])
        ->name('roles.update')->middleware('can:roles.editar');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
        ->name('roles.destroy')->middleware('can:roles.eliminar');

    // Salas
    Route::get('/salas', [SalaController::class, 'index'])
        ->name('salas.index')->middleware('can:salas.ver');
    Route::post('/salas', [SalaController::class, 'store'])
        ->name('salas.store')->middleware('can:salas.crear');
    Route::put('/salas/{sala}', [SalaController::class, 'update'])
        ->name('salas.update')->middleware('can:salas.editar');
    Route::patch('/salas/{sala}/estado', [SalaController::class, 'toggleEstado'])
        ->name('salas.estado')->middleware('can:salas.estado');
    Route::delete('/salas/{sala}', [SalaController::class, 'destroy'])
        ->name('salas.destroy')->middleware('can:salas.eliminar');

    // Mesas
    Route::get('/mesas', [MesaController::class, 'index'])
        ->name('mesas.index')->middleware('can:mesas.ver');
    Route::post('/mesas', [MesaController::class, 'store'])
        ->name('mesas.store')->middleware('can:mesas.crear');
    Route::put('/mesas/{mesa}', [MesaController::class, 'update'])
        ->name('mesas.update')->middleware('can:mesas.editar');
    Route::patch('/mesas/{mesa}/estado', [MesaController::class, 'toggleEstado'])
        ->name('mesas.estado')->middleware('can:mesas.estado');
    Route::delete('/mesas/{mesa}', [MesaController::class, 'destroy'])
        ->name('mesas.destroy')->middleware('can:mesas.eliminar');

    // Categorías
    Route::get('/categorias', [CategoriaController::class, 'index'])
        ->name('categorias.index')->middleware('can:categorias.ver');
    Route::post('/categorias', [CategoriaController::class, 'store'])
        ->name('categorias.store')->middleware('can:categorias.crear');
    Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])
        ->name('categorias.update')->middleware('can:categorias.editar');
    Route::patch('/categorias/{categoria}/estado', [CategoriaController::class, 'toggleEstado'])
        ->name('categorias.estado')->middleware('can:categorias.estado');
    Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])
        ->name('categorias.destroy')->middleware('can:categorias.eliminar');

    // Medios de pago
    Route::get('/medios-pago', [MedioPagoController::class, 'index'])
        ->name('medios-pago.index')->middleware('can:medios_pago.ver');
    Route::post('/medios-pago', [MedioPagoController::class, 'store'])
        ->name('medios-pago.store')->middleware('can:medios_pago.crear');
    Route::put('/medios-pago/{medioPago}', [MedioPagoController::class, 'update'])
        ->name('medios-pago.update')->middleware('can:medios_pago.editar');
    Route::patch('/medios-pago/{medioPago}/estado', [MedioPagoController::class, 'toggleEstado'])
        ->name('medios-pago.estado')->middleware('can:medios_pago.estado');
    Route::delete('/medios-pago/{medioPago}', [MedioPagoController::class, 'destroy'])
        ->name('medios-pago.destroy')->middleware('can:medios_pago.eliminar');

    // Productos
    Route::get('/productos', [ProductoController::class, 'index'])
        ->name('productos.index')->middleware('can:productos.ver');
    Route::post('/productos', [ProductoController::class, 'store'])
        ->name('productos.store')->middleware('can:productos.crear');
    Route::put('/productos/{producto}', [ProductoController::class, 'update'])
        ->name('productos.update')->middleware('can:productos.editar');
    Route::patch('/productos/{producto}/disponibilidad', [ProductoController::class, 'toggleDisponibilidad'])
        ->name('productos.disponibilidad')->middleware('can:productos.disponibilidad');
    Route::patch('/productos/{producto}/estado', [ProductoController::class, 'toggleEstado'])
        ->name('productos.estado')->middleware('can:productos.estado');
    Route::delete('/productos/{producto}', [ProductoController::class, 'destroy'])
        ->name('productos.destroy')->middleware('can:productos.eliminar');

    // Caja
    Route::get('/caja/turno', [CajaController::class, 'turno'])
        ->name('caja.turno')->middleware('can:caja.ver');
    Route::post('/caja/turno', [CajaController::class, 'abrir'])
        ->name('caja.abrir')->middleware('can:caja.abrir');
    Route::post('/caja/turno/movimientos', [CajaController::class, 'movimiento'])
        ->name('caja.movimientos')->middleware('can:caja.movimientos');
    Route::post('/caja/turno/cerrar', [CajaController::class, 'cerrar'])
        ->name('caja.cerrar')->middleware('can:caja.cerrar');
    Route::get('/caja/turnos', [CajaController::class, 'historial'])
        ->name('caja.historial')->middleware('can:caja.historial');
    Route::get('/caja/turnos/{turno}', [CajaController::class, 'detalle'])
        ->name('caja.detalle')->middleware('can:caja.historial');
    Route::post('/caja/turnos/{turno}/ajustes', [CajaController::class, 'ajustar'])
        ->name('caja.ajustar')->middleware('can:caja.ajustar');

    // Salón
    Route::get('/salon', [SalonController::class, 'index'])
        ->name('salon.index')->middleware('can:salon.ver');
    Route::post('/salon/mesas/{mesa}/cuenta', [SalonController::class, 'abrir'])
        ->name('salon.abrir')->middleware('can:salon.abrir');
    Route::get('/salon/cuentas/{cuenta}', [SalonController::class, 'cuenta'])
        ->name('salon.cuenta')->middleware('can:salon.ver');
    Route::post('/salon/cuentas/{cuenta}/anular', [SalonController::class, 'anular'])
        ->name('salon.anular')->middleware('can:salon.anular');

    Route::post('/salon/cuentas/{cuenta}/items', [SalonController::class, 'agregarItem'])
        ->name('salon.items.store')->middleware('can:salon.pedido');
    Route::patch('/salon/cuentas/{cuenta}/items/{item}', [SalonController::class, 'actualizarItem'])
        ->name('salon.items.update')->middleware('can:salon.pedido');
    Route::delete('/salon/cuentas/{cuenta}/items/{item}', [SalonController::class, 'eliminarItem'])
        ->name('salon.items.destroy')->middleware('can:salon.pedido');
    Route::post('/salon/cuentas/{cuenta}/enviar', [SalonController::class, 'enviarCocina'])
        ->name('salon.enviar')->middleware('can:salon.pedido');

    Route::post('/salon/cuentas/{cuenta}/pedir-cuenta', [SalonController::class, 'pedirCuenta'])
        ->name('salon.pedir-cuenta')->middleware('can:salon.pedido');
    Route::post('/salon/cuentas/{cuenta}/reabrir', [SalonController::class, 'reabrir'])
        ->name('salon.reabrir')->middleware('can:salon.pedido');
    Route::post('/salon/cuentas/{cuenta}/cobrar', [SalonController::class, 'cobrar'])
        ->name('salon.cobrar')->middleware('can:salon.cobrar');

        // Recibo y tickets
    Route::get('/salon/comprobantes/{comprobante}', [SalonController::class, 'comprobante'])
        ->name('salon.comprobante')->middleware('can:salon.cobrar');
    Route::get('/comprobantes/{comprobante}/ticket', [TicketController::class, 'comprobante'])
        ->name('tickets.comprobante')->middleware('can:salon.cobrar');
    Route::get('/salon/cuentas/{cuenta}/precuenta', [TicketController::class, 'precuenta'])
        ->name('tickets.precuenta')->middleware('can:salon.pedido');    

            // Tickets emitidos
    Route::get('/comprobantes', [ComprobanteController::class, 'index'])
        ->name('comprobantes.index')->middleware('can:comprobantes.ver');
    Route::post('/comprobantes/{comprobante}/anular', [ComprobanteController::class, 'anular'])
        ->name('comprobantes.anular')->middleware('can:comprobantes.anular');

     // SUNAT (boletas y facturas por declarar)
    Route::get('/sunat', [SunatController::class, 'index'])
        ->name('sunat.index')->middleware('can:sunat.ver');
    Route::post('/sunat/{comprobante}/marcar', [SunatController::class, 'marcar'])
        ->name('sunat.marcar')->middleware('can:sunat.marcar');
    Route::post('/sunat/{comprobante}/desmarcar', [SunatController::class, 'desmarcar'])
        ->name('sunat.desmarcar')->middleware('can:sunat.marcar');

    // Delivery
    Route::get('/delivery', [DeliveryController::class, 'index'])
        ->name('delivery.index')->middleware('can:delivery.ver');
    Route::post('/delivery', [DeliveryController::class, 'store'])
        ->name('delivery.store')->middleware('can:delivery.crear');
    Route::post('/delivery/{cuenta}/cerrar', [DeliveryController::class, 'cerrar'])
        ->name('delivery.cerrar')->middleware('can:delivery.crear');
    Route::post('/delivery/{cuenta}/estado', [DeliveryController::class, 'estado'])
        ->name('delivery.estado')->middleware('can:delivery.despachar');
    Route::post('/delivery/{cuenta}/anular', [DeliveryController::class, 'anular'])
        ->name('delivery.anular')->middleware('can:delivery.anular');

    // Promociones
    Route::get('/promociones', [PromocionController::class, 'index'])
        ->name('promociones.index')->middleware('can:promociones.ver');
    Route::post('/promociones', [PromocionController::class, 'store'])
        ->name('promociones.store')->middleware('can:promociones.crear');
    Route::put('/promociones/{promocion}', [PromocionController::class, 'update'])
        ->name('promociones.update')->middleware('can:promociones.editar');
    Route::patch('/promociones/{promocion}/estado', [PromocionController::class, 'toggleEstado'])
        ->name('promociones.estado')->middleware('can:promociones.estado');
    Route::delete('/promociones/{promocion}', [PromocionController::class, 'destroy'])
        ->name('promociones.destroy')->middleware('can:promociones.eliminar');

    // Reservas
    Route::get('/reservas', [ReservaController::class, 'index'])
        ->name('reservas.index')->middleware('can:reservas.ver');
    Route::post('/reservas', [ReservaController::class, 'store'])
        ->name('reservas.store')->middleware('can:reservas.crear');
    Route::put('/reservas/{reserva}', [ReservaController::class, 'update'])
        ->name('reservas.update')->middleware('can:reservas.editar');
    Route::patch('/reservas/{reserva}/estado', [ReservaController::class, 'estado'])
        ->name('reservas.estado')->middleware('can:reservas.estado');   

    // Reportes
    Route::get('/reportes', [ReporteController::class, 'index'])
        ->name('reportes.index')->middleware('can:reportes.ver');
});


// Copias de seguridad
Route::get('/respaldos', [RespaldoController::class, 'index'])
    ->name('respaldos.index')->middleware('can:respaldos.ver');
Route::post('/respaldos', [RespaldoController::class, 'store'])
    ->name('respaldos.store')->middleware('can:respaldos.crear');
Route::get('/respaldos/{respaldo}/descargar', [RespaldoController::class, 'descargar'])
    ->name('respaldos.descargar')->middleware('can:respaldos.descargar');
Route::delete('/respaldos/{respaldo}', [RespaldoController::class, 'destroy'])
    ->name('respaldos.destroy')->middleware('can:respaldos.eliminar');

require __DIR__ . '/auth.php';
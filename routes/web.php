<?php

use App\Http\Controllers\CasaController;
use App\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\AutorizacionRetiroController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\GuardaController;
use App\Http\Controllers\PaqueteController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\ResidenteController;
use App\Http\Controllers\ResidentePaqueteController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']))->name('health');
Route::view('/demo-react', 'demo-react')->name('demo-react');

Route::get('/', [PaqueteController::class, 'inicio'])->middleware('active')->name('inicio');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::middleware('role:admin,vigilante,residente,superadmin')->group(function () {
        Route::get('/dashboard', [PaqueteController::class, 'dashboard'])->name('dashboard');
    });

    Route::middleware('role:vigilante')->group(function () {
        Route::get('/registro-paquetes', [PaqueteController::class, 'create'])->name('registro-paquetes');
        Route::get('/casas/{casa}/residentes', [PaqueteController::class, 'residentesPorCasa'])->name('casas.residentes');
        Route::get('/paquetes', [PaqueteController::class, 'index'])->name('paquetes');
        Route::post('/paquetes', [PaqueteController::class, 'store'])->name('paquetes.store');
        Route::get('/entrega/{paquete?}', [PaqueteController::class, 'entrega'])->name('entrega');
        Route::post('/entrega/{paquete}/validar-codigo', [PaqueteController::class, 'validarCodigoEntrega'])->name('entrega.validar');
        Route::post('/entrega/{paquete}', [PaqueteController::class, 'confirmarEntrega'])->name('entrega.confirmar');
        Route::get('/consultar', [PaqueteController::class, 'consultar'])->name('consultar');
    });

    Route::middleware('role:admin,superadmin')->group(function () {
        Route::get('/residentes', [ResidenteController::class, 'index'])->name('residentes');
        Route::get('/guardas', [GuardaController::class, 'index'])->name('guardas');
        Route::get('/guardas/{user}/editar', [GuardaController::class, 'edit'])->name('guardas.edit');
        Route::patch('/guardas/{user}', [GuardaController::class, 'update'])->name('guardas.update');
        Route::patch('/guardas/{user}/estado', [GuardaController::class, 'toggle'])->name('guardas.toggle');

        Route::get('/casas', [CasaController::class, 'index'])->name('casas');
        Route::post('/casas', [CasaController::class, 'store'])->name('casas.store');
        Route::patch('/casas/{casa}', [CasaController::class, 'update'])->name('casas.update');
        Route::patch('/casas/{casa}/estado', [CasaController::class, 'toggle'])->name('casas.toggle');

        Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes');
        Route::get('/reportes/exportar', [ReporteController::class, 'exportar'])->name('reportes.exportar');

        Route::get('/configuracion', [ConfiguracionController::class, 'index'])->name('configuracion');
    });

    Route::middleware('role:vigilante,residente,superadmin')->group(function () {
        Route::post('/configuracion/perfil', [ConfiguracionController::class, 'actualizarPerfil'])->name('configuracion.perfil');
        Route::post('/configuracion/password', [ConfiguracionController::class, 'actualizarPassword'])->name('configuracion.password');
    });

    Route::middleware('role:superadmin')->group(function () {
        Route::post('/configuracion/mensaje', [ConfiguracionController::class, 'actualizarMensaje'])->name('configuracion.mensaje');
    });

    Route::middleware('role:admin,vigilante,residente,superadmin')->group(function () {
        Route::get('/historial', [PaqueteController::class, 'historial'])->name('historial');
    });

    Route::middleware('role:admin,vigilante,superadmin')->group(function () {
        Route::get('/paquetes/{paquete}/auditoria', [PaqueteController::class, 'auditoria'])->name('paquetes.auditoria');
    });

    Route::middleware('role:superadmin')->group(function () {
        Route::get('/paquetes/{paquete}/editar', [PaqueteController::class, 'edit'])->name('paquetes.edit');
        Route::patch('/paquetes/{paquete}', [PaqueteController::class, 'update'])->name('paquetes.update');
        Route::get('/usuarios', [UserManagementController::class, 'index'])->name('usuarios');
        Route::post('/usuarios', [UserManagementController::class, 'store'])->name('usuarios.store');
        Route::post('/guardas', [GuardaController::class, 'store'])->name('guardas.store');
        Route::post('/residentes', [ResidenteController::class, 'store'])->name('residentes.store');
        Route::get('/residentes/{residente}/editar', [ResidenteController::class, 'edit'])->name('residentes.edit');
        Route::patch('/residentes/{residente}', [ResidenteController::class, 'update'])->name('residentes.update');
        Route::patch('/residentes/{residente}/estado', [ResidenteController::class, 'toggle'])->name('residentes.toggle');
        Route::get('/residentes/{residente}/cuenta/crear', [ResidenteController::class, 'createAccount'])->name('residentes.cuenta.create');
        Route::post('/residentes/{residente}/cuenta', [ResidenteController::class, 'storeAccount'])->name('residentes.cuenta.store');
    });

    Route::middleware('role:residente')->group(function () {
        Route::get('/dashboard-residente', [ResidentePaqueteController::class, 'dashboard'])->name('dashboard-residente');
        Route::get('/mis-paquetes', [ResidentePaqueteController::class, 'index'])->name('mis-paquetes');
        Route::get('/mis-paquetes/{paquete}/autorizacion', [AutorizacionRetiroController::class, 'create'])->name('autorizaciones.create');
        Route::post('/mis-paquetes/{paquete}/autorizacion', [AutorizacionRetiroController::class, 'store'])->name('autorizaciones.store');
        Route::patch('/mis-paquetes/{paquete}/autorizacion/{autorizacion}/cancelar', [AutorizacionRetiroController::class, 'cancelar'])->name('autorizaciones.cancelar');
    });

    Route::get('/confirmacion', function () {
        return view('confirmacion');
    })->name('confirmacion');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

<?php

use App\Enums\UserRole;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AlternativaInversionController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CuentaController;
use App\Http\Controllers\Admin\EmpresaController;
use App\Http\Controllers\Admin\EvidenciaDocumentalController;
use App\Http\Controllers\Admin\PartidaController;
use App\Http\Controllers\EvaluacionController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\EstadoFinancieroController;
use App\Http\Controllers\Admin\ImportacionContableController;

// Rutas públicas (Acceso libre de solo lectura)
Route::get('/', [EvaluacionController::class, 'inicio'])->name('inicio');
Route::get('/dashboard', [EvaluacionController::class, 'dashboard'])->name('dashboard');
Route::get('/reemplazo', [EvaluacionController::class, 'reemplazo'])->name('reemplazo');

// Autenticación administrativa
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Panel Administrativo protegido
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {

    // Dentro del grupo admin:
    Route::get('/estados-financieros', [EstadoFinancieroController::class, 'index'])
        ->name('estados-financieros.index');

    Route::get('/estados-financieros/exportar-excel', [EstadoFinancieroController::class, 'exportarExcel'])
        ->name('estados-financieros.excel');

    Route::get('/estados-financieros/exportar-csv', [EstadoFinancieroController::class, 'exportarCsv'])
        ->name('estados-financieros.csv');
    
    Route::get('/importacion-contable', [ImportacionContableController::class, 'index'])->name('importacion.index');
    Route::post('/importacion-contable/cuentas', [ImportacionContableController::class, 'importarCuentas'])->name('importacion.cuentas');
    Route::post('/importacion-contable/partidas', [ImportacionContableController::class, 'importarPartidas'])->name('importacion.partidas');
    Route::get('/importacion-contable/plantilla/{tipo}', [ImportacionContableController::class, 'descargarPlantilla'])->name('importacion.plantilla');
    Route::get('/estados-financieros', [EstadoFinancieroController::class, 'index'])
        ->name('estados-financieros.index');

    // Panel principal administrativo
    Route::get('/', [AdminDashboardController::class, 'index'])->name('index');

    // Ingeniería Económica (Admin y Economista): Empresa, Alternativas y Evidencias
    Route::middleware('role:' . UserRole::ADMIN->value . ',' . UserRole::ECONOMISTA->value)->group(function () {
        // Empresa (ISR y datos generales para evaluación)
        Route::get('/empresas/create', [EmpresaController::class, 'create'])->name('empresas.create');
        Route::post('/empresas', [EmpresaController::class, 'store'])->name('empresas.store');
        Route::get('/empresas/{empresa}/edit', [EmpresaController::class, 'edit'])->name('empresas.edit');
        Route::put('/empresas/{empresa}', [EmpresaController::class, 'update'])->name('empresas.update');

        // Alternativas de Inversión
        Route::get('/alternativas/create', [AlternativaInversionController::class, 'create'])->name('alternativas.create');
        Route::post('/alternativas', [AlternativaInversionController::class, 'store'])->name('alternativas.store');
        Route::get('/alternativas/{alternativa}/edit', [AlternativaInversionController::class, 'edit'])->name('alternativas.edit');
        Route::put('/alternativas/{alternativa}', [AlternativaInversionController::class, 'update'])->name('alternativas.update');
        Route::delete('/alternativas/{alternativa}', [AlternativaInversionController::class, 'destroy'])->name('alternativas.destroy');

        // Evidencias Documentales
        Route::post('/alternativas/{alternativa}/evidencias', [EvidenciaDocumentalController::class, 'store'])->name('evidencias.store');
        Route::delete('/evidencias/{evidencia}', [EvidenciaDocumentalController::class, 'destroy'])->name('evidencias.destroy');
    });

    // Sistemas Contables (Admin y Contador): Cuentas T y Partidas
    Route::middleware('role:' . UserRole::ADMIN->value . ',' . UserRole::CONTADOR->value)->group(function () {
        // Cuentas T
        Route::get('/cuentas', [CuentaController::class, 'index'])->name('cuentas.index');
        Route::get('/cuentas/create', [CuentaController::class, 'create'])->name('cuentas.create');
        Route::post('/cuentas', [CuentaController::class, 'store'])->name('cuentas.store');
        Route::get('/cuentas/{cuenta}', [CuentaController::class, 'show'])->name('cuentas.show');
        Route::get('/cuentas/{cuenta}/edit', [CuentaController::class, 'edit'])->name('cuentas.edit');
        Route::put('/cuentas/{cuenta}', [CuentaController::class, 'update'])->name('cuentas.update');
        Route::delete('/cuentas/{cuenta}', [CuentaController::class, 'destroy'])->name('cuentas.destroy');

        // Registro de partidas
        Route::get('/partidas', [PartidaController::class, 'index'])->name('partidas.index');
        Route::get('/partidas/create', [PartidaController::class, 'create'])->name('partidas.create');
        Route::post('/partidas', [PartidaController::class, 'store'])->name('partidas.store');
        Route::get('/partidas/{partida}', [PartidaController::class, 'show'])->name('partidas.show');
        Route::get('/partidas/{partida}/edit', [PartidaController::class, 'edit'])->name('partidas.edit');
        Route::put('/partidas/{partida}', [PartidaController::class, 'update'])->name('partidas.update');
        Route::delete('/partidas/{partida}', [PartidaController::class, 'destroy'])->name('partidas.destroy');
    });
});
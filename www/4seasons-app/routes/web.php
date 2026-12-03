<?php

use App\Enums\UserRole;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AlternativaInversionController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CuentaController;
use App\Http\Controllers\Admin\EmpresaController;
use App\Http\Controllers\Admin\EstadoFinancieroController;
use App\Http\Controllers\Admin\EvidenciaDocumentalController;
use App\Http\Controllers\Admin\PartidaController;
use App\Http\Controllers\Admin\LibroMayorController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\EvaluacionController;
use Illuminate\Support\Facades\Route;


//inicio
Route::get('/', [EvaluacionController::class, 'inicio'])->name('inicio');

//evaluación económica (solo admin y economista autenticados)
Route::middleware(['auth', 'prevent-back-history', 'role:' . UserRole::ADMIN->value . ',' . UserRole::ECONOMISTA->value])->group(function () {
    Route::get('/dashboard', [EvaluacionController::class, 'dashboard'])->name('dashboard');
    Route::get('/reemplazo', [EvaluacionController::class, 'reemplazo'])->name('reemplazo');
    Route::get('/storage/evidencias/{archivo}', [EvidenciaDocumentalController::class, 'mostrar'])
        ->where('archivo', '[A-Za-z0-9._-]+')
        ->name('evidencias.mostrar');
});




//contable (solo admin y contable)
Route::middleware(['auth', 'prevent-back-history', 'role:' . UserRole::ADMIN->value . ',' . UserRole::CONTADOR->value])->group(function () {
    Route::get('/cuentas', [CuentaController::class, 'index'])->name('public.cuentas.index');
    Route::get('/cuentas/{cuenta}', [CuentaController::class, 'show'])->name('public.cuentas.show');
    Route::get('/partidas', [PartidaController::class, 'index'])->name('public.partidas.index');
    Route::get('/partidas/libro-diario', [PartidaController::class, 'libroDiario'])->name('public.partidas.libro-diario');
    Route::get('/partidas/{partida}', [PartidaController::class, 'show'])->name('public.partidas.show');
    Route::get('/partidas/{partida}/documento', [PartidaController::class, 'documento'])->name('public.partidas.documento');
    Route::get('/estados-financieros', [EstadoFinancieroController::class, 'index'])->name('public.estados-financieros.index');
    Route::get('/estados-financieros/exportar-excel', [EstadoFinancieroController::class, 'exportarExcel'])->name('public.estados-financieros.excel');
    Route::get('/estados-financieros/exportar-csv', [EstadoFinancieroController::class, 'exportarCsv'])->name('public.estados-financieros.csv');
    Route::get('/libro-mayor', [LibroMayorController::class, 'index'])->name('public.libro-mayor.index');
    Route::get('/libro-mayor/exportar-excel', [LibroMayorController::class, 'exportarExcel'])->name('public.libro-mayor.excel');
    Route::get('/libro-mayor/exportar-csv', [LibroMayorController::class, 'exportarCsv'])->name('public.libro-mayor.csv');
});

//autenticación
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

//panel administrativo y crud
Route::middleware(['auth', 'prevent-back-history'])->prefix('admin')->name('admin.')->group(function () {

    //solo admin entra al panel general /admin (contable y economista reciben 403 si pegan /admin)
    Route::middleware('role:' . UserRole::ADMIN->value)->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('index');
        Route::get('/usuarios', [UsuarioController::class, 'index'])->name('usuarios.index');
        Route::get('/usuarios/create', [UsuarioController::class, 'create'])->name('usuarios.create');
        Route::post('/usuarios', [UsuarioController::class, 'store'])->name('usuarios.store');
        Route::get('/usuarios/{usuario}/edit', [UsuarioController::class, 'edit'])->name('usuarios.edit');
        Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update'])->name('usuarios.update');
        Route::delete('/usuarios/{usuario}', [UsuarioController::class, 'destroy'])->name('usuarios.destroy');
    });

    //economista y admin
    Route::middleware('role:' . UserRole::ADMIN->value . ',' . UserRole::ECONOMISTA->value)->group(function () {
        Route::get('/empresas/create', [EmpresaController::class, 'create'])->name('empresas.create');
        Route::post('/empresas', [EmpresaController::class, 'store'])->name('empresas.store');
        Route::get('/empresas/{empresa}/edit', [EmpresaController::class, 'edit'])->name('empresas.edit');
        Route::put('/empresas/{empresa}', [EmpresaController::class, 'update'])->name('empresas.update');
        Route::get('/alternativas', [AlternativaInversionController::class, 'index'])->name('alternativas.index');
        Route::get('/alternativas/create', [AlternativaInversionController::class, 'create'])->name('alternativas.create');
        Route::post('/alternativas', [AlternativaInversionController::class, 'store'])->name('alternativas.store');
        Route::get('/alternativas/{alternativa}/edit', [AlternativaInversionController::class, 'edit'])->name('alternativas.edit');
        Route::put('/alternativas/{alternativa}', [AlternativaInversionController::class, 'update'])->name('alternativas.update');
        Route::delete('/alternativas/{alternativa}', [AlternativaInversionController::class, 'destroy'])->name('alternativas.destroy');

        Route::post('/alternativas/{alternativa}/evidencias', [EvidenciaDocumentalController::class, 'store'])->name('evidencias.store');
        Route::delete('/evidencias/{evidencia}', [EvidenciaDocumentalController::class, 'destroy'])->name('evidencias.destroy');
    });

    //contable y admin
    Route::middleware('role:' . UserRole::ADMIN->value . ',' . UserRole::CONTADOR->value)->group(function () {
        Route::get('/cuentas', [CuentaController::class, 'index'])->name('cuentas.index');
        Route::get('/cuentas/create', [CuentaController::class, 'create'])->name('cuentas.create');
        Route::post('/cuentas', [CuentaController::class, 'store'])->name('cuentas.store');
        Route::post('/cuentas/importar', [CuentaController::class, 'importar'])->name('cuentas.importar');
        Route::get('/cuentas/importar/formato/{formato}', [CuentaController::class, 'formato'])->whereIn('formato', ['xlsx', 'csv'])->name('cuentas.formato');
        Route::get('/cuentas/{cuenta}', [CuentaController::class, 'show'])->name('cuentas.show');
        Route::get('/cuentas/{cuenta}/edit', [CuentaController::class, 'edit'])->name('cuentas.edit');
        Route::put('/cuentas/{cuenta}', [CuentaController::class, 'update'])->name('cuentas.update');
        Route::delete('/cuentas/{cuenta}', [CuentaController::class, 'destroy'])->name('cuentas.destroy');

        Route::get('/partidas', [PartidaController::class, 'index'])->name('partidas.index');
        Route::get('/partidas/create', [PartidaController::class, 'create'])->name('partidas.create');
        Route::post('/partidas', [PartidaController::class, 'store'])->name('partidas.store');
        Route::get('/partidas/libro-diario', [PartidaController::class, 'libroDiario'])->name('partidas.libro-diario');
        Route::get('/partidas/{partida}', [PartidaController::class, 'show'])->name('partidas.show');
        Route::get('/partidas/{partida}/edit', [PartidaController::class, 'edit'])->name('partidas.edit');
        Route::put('/partidas/{partida}', [PartidaController::class, 'update'])->name('partidas.update');
        Route::delete('/partidas/{partida}', [PartidaController::class, 'destroy'])->name('partidas.destroy');

        Route::get('/estados-financieros', [EstadoFinancieroController::class, 'index'])->name('estados-financieros.index');
        Route::get('/estados-financieros/exportar-excel', [EstadoFinancieroController::class, 'exportarExcel'])->name('estados-financieros.excel');
        Route::get('/estados-financieros/exportar-csv', [EstadoFinancieroController::class, 'exportarCsv'])->name('estados-financieros.csv');
    });
});

<?php

use App\Http\Controllers\ClassificationController;
use App\Http\Controllers\CollectedBarcodeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EtiquetaAvulsaController;
use App\Http\Controllers\EtiquetaLombadaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PdfController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TombosBffController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes — Sistema de Etiquetas STI/FFLCH
|--------------------------------------------------------------------------
|
| Autenticação via Senha Única USP (senhaunica-socialite).
| O pacote uspdev/senhaunica-socialite fornece automaticamente as rotas
| de login (/login) e callback (/auth/callback).
|
| # CREATE / # READ / # UPDATE / # DELETE — Padrão STI-FFLCH
|
*/

// # READ
Route::get('/', [HomeController::class, 'index']);

// Rota legada de login local desativada: redireciona para a Senha Única.
Route::redirect('/loginlocal', '/login');

// # READ
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->name('dashboard')
    ->middleware('auth');

// # CREATE — Classificações
Route::get('/classifications', [ClassificationController::class, 'index'])
    ->name('classifications.index')
    ->middleware(['auth', 'sector:stl,sau,pcd,oficina']);
Route::get('/classifications/create', [ClassificationController::class, 'create'])
    ->name('classifications.create')
    ->middleware(['auth', 'sector:stl,sau,pcd,oficina']);
Route::post('/classifications', [ClassificationController::class, 'store'])
    ->name('classifications.store')
    ->middleware(['auth', 'sector:stl,sau,pcd,oficina']);

// # CREATE — Códigos Coletados
Route::get('/collected-barcodes', [CollectedBarcodeController::class, 'index'])
    ->name('collected-barcodes.index')
    ->middleware(['auth', 'sector:stl,sau,pcd,oficina']);
Route::get('/collected-barcodes/create', [CollectedBarcodeController::class, 'create'])
    ->name('collected-barcodes.create')
    ->middleware(['auth', 'sector:stl,sau,pcd,oficina']);
Route::post('/collected-barcodes', [CollectedBarcodeController::class, 'store'])
    ->name('collected-barcodes.store')
    ->middleware(['auth', 'sector:stl,sau,pcd,oficina']);

// # READ + # CREATE — PDF / Etiquetas
Route::get('/pdf', [PdfController::class, 'index'])
    ->name('pdf.index')
    ->middleware('auth');
Route::post('/pdf/generate', [PdfController::class, 'generate'])
    ->name('pdf.generate')
    ->middleware('auth');

// # CREATE — Etiquetas Lombada (SAU)
Route::get('/etiquetas-lombada', [EtiquetaLombadaController::class, 'index'])
    ->name('etiquetas.lombada.index')
    ->middleware(['auth', 'sector:sau']);
Route::post('/etiquetas-lombada/gerar', [EtiquetaLombadaController::class, 'gerar'])
    ->name('etiquetas.lombada.gerar')
    ->middleware(['auth', 'sector:sau']);

// # CREATE — Etiquetas Avulsas (STL/Oficina)
Route::get('/etiquetas/avulsa', [EtiquetaAvulsaController::class, 'form'])
    ->name('etiquetas.avulsa.form')
    ->middleware(['auth', 'sector:stl,oficina']);
Route::post('/etiquetas/avulsa/gerar', [EtiquetaAvulsaController::class, 'gerar'])
    ->name('etiquetas.avulsa.gerar')
    ->middleware(['auth', 'sector:stl,oficina']);

// # READ + # UPDATE — Usuários (Admin)
Route::middleware(['auth', 'admin'])->prefix('users')->name('users.')->group(function () {
    Route::get('/', [UserController::class, 'index'])->name('index');
    Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
    Route::patch('/{user}', [UserController::class, 'update'])->name('update');
});

// # CRUD — Tombos BFF (Admin)
Route::permanentRedirect('/tombos-bff/importar', '/tombos-bff/import');
Route::middleware(['auth', 'admin'])->prefix('tombos-bff')->name('tombos-bff.')->group(function () {
    Route::get('/', [TombosBffController::class, 'index'])->name('index');
    Route::get('/create', [TombosBffController::class, 'create'])->name('create');
    Route::post('/', [TombosBffController::class, 'store'])->name('store');
    Route::get('/import', [TombosBffController::class, 'import'])->name('import');
    Route::post('/import', [TombosBffController::class, 'processImport'])->name('process-import');
    Route::get('/import/{import}/status', [TombosBffController::class, 'importStatus'])->name('import-status');
    Route::get('/{tombo}', [TombosBffController::class, 'show'])->name('show');
    Route::get('/{tombo}/edit', [TombosBffController::class, 'edit'])->name('edit');
    Route::patch('/{tombo}', [TombosBffController::class, 'update'])->name('update');
    Route::delete('/{tombo}', [TombosBffController::class, 'destroy'])->name('destroy');
});

// # UPDATE — Perfil / Setor
Route::middleware('auth')->prefix('profile')->name('profile.')->group(function () {
    Route::get('/setor', [ProfileController::class, 'editSetor'])->name('setor');
    Route::post('/setor', [ProfileController::class, 'updateSetor'])->name('setor.update');
});

// # LOGOUT
Route::post('/logout', [HomeController::class, 'logout'])->name('logout');
Route::get('/login/sair', [HomeController::class, 'logoutMessage']);

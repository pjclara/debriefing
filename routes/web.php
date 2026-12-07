<?php

use App\Http\Controllers\BriefingController;
use App\Http\Controllers\ConsumivelTipoController;
use App\Http\Controllers\ConsumoController;
use App\Http\Controllers\DebriefingController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EstatisticasController;
use App\Http\Controllers\LibraryDocumentController;
use App\Http\Controllers\ProcedureController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockMovimentoController;
use App\Http\Controllers\SurgeryController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Settings\DarkModeController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::inertia('/guide', 'guide')->name('guide');

Route::middleware(['auth', 'visitante.restrict'])->group(function () {
    Route::get('dashboard', App\Http\Controllers\DashboardController::class)->name('dashboard');

    // ── Estatísticas agregadas (sem dados identificativos de doentes) ──────
    Route::get('estatisticas', EstatisticasController::class)->name('estatisticas');

    // ── Dark Mode ───────────────────────────────────────────────────────────
    Route::post('api/user/dark-mode', [DarkModeController::class, 'update'])
        ->name('user.dark-mode.update');

    // ── Briefings (sem destroy — apenas admin pode eliminar) ────────────────
    Route::resource('briefings', BriefingController::class)->except(['destroy']);
    Route::get('briefings/{briefing}/print', [BriefingController::class, 'print'])
        ->name('briefings.print');

    // ── Valores mais frequentes por procedimento (passos 4 e 5 do formulário) ─
    Route::get('surgeries/defaults', [SurgeryController::class, 'defaults'])
        ->name('surgeries.defaults');

    // ── Cirurgias aninhadas (sem destroy) ───────────────────────────────────
    Route::resource('briefings.surgeries', SurgeryController::class)
        ->shallow()
        ->except(['index', 'show', 'destroy']);

    // ── Stock (visão agregada) ──────────────────────────────────────────────
    Route::get('stock', [StockController::class, 'index'])->name('stock.index');

    // ── Consumos por cirurgia ───────────────────────────────────────────────
    Route::get('consumos/historico', [ConsumoController::class, 'historico'])
        ->name('consumos.historico');
    Route::get('consumos/historico/print', [ConsumoController::class, 'printHistorico'])
        ->name('consumos.historico.print');
    Route::get('consumos/material-por-cirurgia', [ConsumoController::class, 'materialPorCirurgia'])
        ->name('consumos.material-por-cirurgia');
    Route::get('surgeries/{surgery}/consumos', [ConsumoController::class, 'index'])
        ->name('surgeries.consumos.index');
    Route::post('surgeries/{surgery}/consumos', [ConsumoController::class, 'store'])
        ->name('surgeries.consumos.store');
    Route::post('surgeries/{surgery}/consumos/batch', [ConsumoController::class, 'storeBatch'])
        ->name('surgeries.consumos.storeBatch');
    Route::put('surgeries/{surgery}/consumos/{consumo}', [ConsumoController::class, 'update'])
        ->name('surgeries.consumos.update');
    Route::delete('surgeries/{surgery}/consumos/{consumo}', [ConsumoController::class, 'destroy'])
        ->name('surgeries.consumos.destroy');

    // ── Tempos operatórios (inline edit no show) ─────────────────────────────
    Route::patch('surgeries/{surgery}/resultado', [SurgeryController::class, 'updateResultado'])
        ->name('surgeries.resultado.update');
    Route::patch('surgeries/{surgery}/tempos',[SurgeryController::class, 'updateTempos'])
        ->name('surgeries.tempos.update');

    // ── Debriefing ──────────────────────────────────────────────────────────
    Route::get('briefings/{briefing}/debriefing/create', [DebriefingController::class, 'create'])
        ->name('briefings.debriefing.create');
    Route::post('briefings/{briefing}/debriefing', [DebriefingController::class, 'store'])
        ->name('briefings.debriefing.store');
    Route::get('briefings/{briefing}/debriefing/edit', [DebriefingController::class, 'edit'])
        ->name('briefings.debriefing.edit');
    Route::put('briefings/{briefing}/debriefing', [DebriefingController::class, 'update'])
        ->name('briefings.debriefing.update');

    // ── Biblioteca de Apoio aos Procedimentos Cirúrgicos ────────────────────
    Route::get('library', [LibraryDocumentController::class, 'index'])
        ->name('library.index');
    Route::get('library/{library}/download', [LibraryDocumentController::class, 'download'])
        ->name('library.download');

    // ── Rotas exclusivas de admin ───────────────────────────────────────────
    Route::middleware('admin')->group(function () {
        // Biblioteca — gestão de documentos
        Route::post('library', [LibraryDocumentController::class, 'store'])
            ->name('library.store');
        Route::put('library/{library}', [LibraryDocumentController::class, 'update'])
            ->name('library.update');
        Route::delete('library/{library}', [LibraryDocumentController::class, 'destroy'])
            ->name('library.destroy');

        // Eliminar briefing e cirurgia
        Route::delete('briefings/{briefing}', [BriefingController::class, 'destroy'])
            ->name('briefings.destroy');
        Route::delete('surgeries/{surgery}', [SurgeryController::class, 'destroy'])
            ->name('surgeries.destroy');

        // Movimentos de stock
        Route::get('stock_movimentos/print', [StockMovimentoController::class, 'print'])
            ->name('stock_movimentos.print');
        Route::post('stock_movimentos/{stock_movimento}/reconciliar-vidas', [StockMovimentoController::class, 'reconciliarVidas'])
            ->name('stock_movimentos.reconciliar-vidas');
        Route::resource('stock_movimentos', StockMovimentoController::class)->except(['show']);

        // Tipos de consumível
        Route::resource('consumivel_tipos', ConsumivelTipoController::class)->except(['show']);

        // Departamentos
        Route::resource('departments', DepartmentController::class)->except(['destroy', 'show']);

        // Serviços
        Route::resource('services', ServiceController::class);

        // Procedimentos
        Route::resource('procedures', ProcedureController::class)->except(['show']);

        // Utilizadores
        Route::resource('users', UserController::class)->except(['show']);
    });
});

require __DIR__.'/settings.php';

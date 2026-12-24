<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\InboundTransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WasteTransactionController;
use App\Http\Controllers\WasteTypeController;
use App\Http\Controllers\WasteTypePriceController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/ringkasan', [DashboardController::class, 'summary'])->name('dashboard.summary');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/ekspor/excel', [ReportController::class, 'excel'])->name('reports.excel');
    Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
    Route::get('/pusat-bantuan', [HelpController::class, 'index'])->name('help.index');

    Route::resource('pengguna', UserController::class)
        ->parameters(['pengguna' => 'user'])
        ->except(['show'])
        ->names('users');

    Route::resource('jenis-sampah', WasteTypeController::class)
        ->parameters(['jenis-sampah' => 'wasteType'])
        ->except(['show'])
        ->names('waste-types');
    Route::post('/jenis-sampah/{wasteType}/restore', [WasteTypeController::class, 'restore'])->name('waste-types.restore');
    Route::get('/jenis-sampah/{wasteType}/harga', [WasteTypePriceController::class, 'quote'])->name('waste-types.quote');
    Route::post('/transaksi/nota/terpilih', [WasteTransactionController::class, 'invoiceSelected'])->name('transactions.invoice.selected');
    Route::get('/transaksi/{wasteTransaction}/nota', [WasteTransactionController::class, 'invoice'])->name('transactions.invoice');
    Route::resource('transaksi', WasteTransactionController::class)
        ->parameters(['transaksi' => 'wasteTransaction'])
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy'])
        ->names('transactions');
    Route::resource('barang-masuk', InboundTransactionController::class)
        ->parameters(['barang-masuk' => 'wasteTransaction'])
        ->except(['show'])
        ->names('incoming-transactions');
});

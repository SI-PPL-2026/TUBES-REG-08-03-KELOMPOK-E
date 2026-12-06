<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\InboundTransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\WasteTransactionController;
use App\Http\Controllers\WasteTypeController;
use App\Http\Controllers\WasteTypePriceController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));
Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::get('/dashboard/laporan', [DashboardController::class, 'export'])->name('dashboard.export');
Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
Route::get('/laporan/ekspor/excel', [ReportController::class, 'excel'])->name('reports.excel');
Route::get('/laporan/ekspor/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
Route::get('/pengaturan', [SettingsController::class, 'index'])->name('settings.index');
Route::put('/pengaturan', [SettingsController::class, 'update'])->name('settings.update');
Route::get('/pusat-bantuan', [HelpController::class, 'index'])->name('help.index');

Route::resource('jenis-sampah', WasteTypeController::class)
    ->parameters(['jenis-sampah' => 'wasteType'])
    ->except(['show'])
    ->names('waste-types');
Route::post('/jenis-sampah/{wasteType}/restore', [WasteTypeController::class, 'restore'])->name('waste-types.restore');
Route::get('/jenis-sampah/{wasteType}/harga', [WasteTypePriceController::class, 'quote'])->name('waste-types.quote');
Route::get('/harga-barang', [WasteTypePriceController::class, 'index'])->name('waste-prices.index');
Route::get('/harga-barang/create', [WasteTypePriceController::class, 'create'])->name('waste-prices.create');
Route::post('/harga-barang', [WasteTypePriceController::class, 'store'])->name('waste-prices.store');
Route::get('/harga-barang/{wastePrice}/edit', [WasteTypePriceController::class, 'edit'])->name('waste-prices.edit');
Route::put('/harga-barang/{wastePrice}', [WasteTypePriceController::class, 'update'])->name('waste-prices.update');
Route::resource('transaksi', WasteTransactionController::class)
    ->parameters(['transaksi' => 'wasteTransaction'])
    ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
    ->names('transactions');
Route::resource('barang-masuk', InboundTransactionController::class)
    ->parameters(['barang-masuk' => 'wasteTransaction'])
    ->except(['show'])
    ->names('incoming-transactions');

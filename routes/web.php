<?php

use App\Http\Controllers\CashboxController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseInvoiceController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleInvoiceController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('products', ProductController::class)->except(['show']);
    Route::resource('suppliers', SupplierController::class)->except(['destroy']);
    Route::post('suppliers/{supplier}/pay', [SupplierController::class, 'pay'])->name('suppliers.pay');

    Route::resource('customers', CustomerController::class)->except(['destroy']);
    Route::post('customers/{customer}/receive', [CustomerController::class, 'receive'])->name('customers.receive');

    Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');

    Route::resource('purchases', PurchaseInvoiceController::class)->except(['destroy'])->parameters(['purchases' => 'purchase']);
    Route::post('purchases/{purchase}/post', [PurchaseInvoiceController::class, 'post'])->name('purchases.post');
    Route::post('purchases/{purchase}/pay', [PurchaseInvoiceController::class, 'pay'])->name('purchases.pay');
    Route::post('purchases/{purchase}/cancel', [PurchaseInvoiceController::class, 'cancel'])->name('purchases.cancel');

    Route::resource('sales', SaleInvoiceController::class)->only(['index', 'create', 'store', 'show'])->parameters(['sales' => 'sale']);
    Route::post('sales/preview', [SaleInvoiceController::class, 'preview'])->name('sales.preview');
    Route::post('sales/{sale}/post', [SaleInvoiceController::class, 'post'])->name('sales.post');
    Route::post('sales/{sale}/pay', [SaleInvoiceController::class, 'pay'])->name('sales.pay');
    Route::post('sales/{sale}/cancel', [SaleInvoiceController::class, 'cancel'])->name('sales.cancel');

    Route::get('cashbox', [CashboxController::class, 'index'])->name('cashbox.index');
    Route::post('cashbox', [CashboxController::class, 'store'])->name('cashbox.store');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');
    Route::get('reports/purchases', [ReportController::class, 'purchases'])->name('reports.purchases');
    Route::get('reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('reports/suppliers', [ReportController::class, 'suppliers'])->name('reports.suppliers');
    Route::get('reports/customers', [ReportController::class, 'customers'])->name('reports.customers');
    Route::get('reports/cashbox', [ReportController::class, 'cashbox'])->name('reports.cashbox');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryLogController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Models\Customer;
use Illuminate\Support\Facades\Route;

// Redirect root to login (or dashboard if already signed in)
Route::get('/', function () {
    return auth()->check() ? redirect('/dashboard') : redirect('/login');
});

// Protected APS Distribution Staff Routes
Route::middleware(['auth'])->group(function () {
    // Executive Overview Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Inventory Management Routes (List, Add, Edit, Remove)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    // Customer Verification Route
    Route::get('/customers', function () {
        return Customer::all();
    });

    // Order API & Dashboard Routes
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');

    // Livewire Container Views & UI Routes
    Route::get('/order-form', function () {
        return view('order-form-container');
    });

    Route::get('/orders-ui', function () {
        return redirect('/orders');
    });

    // Delivery Log Route
    Route::get('/delivery-log', [DeliveryLogController::class, 'index']);

    // Stock Procurement Route
    Route::get('/stock-procurement', function () {
        return view('stock-procurement-container');
    });

    // Invoice / Printable Receipt Route
    Route::get('/invoices/{id}', [InvoiceController::class, 'show']);

    // CSV Financial & Inventory Exports
    Route::get('/exports/orders', [ExportController::class, 'ordersCsv'])->name('exports.orders');
    Route::get('/exports/inventory', [ExportController::class, 'inventoryCsv'])->name('exports.inventory');
    Route::get('/exports/procurements', [ExportController::class, 'procurementsCsv'])->name('exports.procurements');

    // Breeze Staff Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
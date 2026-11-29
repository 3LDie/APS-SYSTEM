<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryLogController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Models\Customer;
use Illuminate\Support\Facades\Route;

// Default Home Redirects to Executive Dashboard
Route::get('/', function () {
    return redirect('/dashboard');
});

// Executive Overview Dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Inventory Management Routes
Route::get('/products', [ProductController::class, 'index']);
Route::patch('/products/{product}', [ProductController::class, 'updateStock'])->name('products.update');

// Customer Verification Route
Route::get('/customers', function() {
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

// Delivery Log Route (Wired to DeliveryLogController)
Route::get('/delivery-log', [DeliveryLogController::class, 'index']);

Route::get('/stock-procurement', function () {
    return view('stock-procurement-container');
});

// Invoice / Printable Receipt Route
Route::get('/invoices/{id}', [InvoiceController::class, 'show']);

// CSV Financial & Inventory Exports
Route::get('/exports/orders', [ExportController::class, 'ordersCsv'])->name('exports.orders');
Route::get('/exports/inventory', [ExportController::class, 'inventoryCsv'])->name('exports.inventory');
Route::get('/exports/procurements', [ExportController::class, 'procurementsCsv'])->name('exports.procurements');
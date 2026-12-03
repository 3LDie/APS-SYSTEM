<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryLogController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffController;
use App\Models\Customer;
use Illuminate\Support\Facades\Route;

// Redirect root based on role (Admin -> Dashboard, Staff -> Orders)
Route::get('/', function () {
    if (! auth()->check()) {
        return redirect('/login');
    }

    return auth()->user()->isAdmin()
        ? redirect('/dashboard')
        : redirect('/orders');
});

// Shared Routes (Accessible by BOTH Admin and Delivery Staff)
Route::middleware(['auth'])->group(function () {
    // Orders & Delivery Status Updates
    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');

    Route::get('/orders-ui', function () {
        return redirect('/orders');
    });

    // Delivery Log Route
    Route::get('/delivery-log', [DeliveryLogController::class, 'index'])->name('delivery-log.index');

    // Invoice / Printable Receipt Route
    Route::get('/invoices/{id}', [InvoiceController::class, 'show'])->name('invoices.show');

    // Breeze Profile Routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin-Only Routes (Blocked for Staff)
Route::middleware(['auth', 'admin'])->group(function () {
    // Executive Overview Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Inventory Management Routes (List, Add, Edit, Remove)
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    // Staff & User Account Management
    Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
    Route::delete('/staff/{user}', [StaffController::class, 'destroy'])->name('staff.destroy');

    // Customer Verification & Order Creation
    Route::get('/customers', function () {
        return Customer::all();
    });
    Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('/order-form', function () {
        return view('order-form-container');
    })->name('order-form');

    // Stock Procurement Route
    Route::get('/stock-procurement', function () {
        return view('stock-procurement-container');
    })->name('stock-procurement');

    // CSV Financial & Inventory Exports
    Route::get('/exports/orders', [ExportController::class, 'ordersCsv'])->name('exports.orders');
    Route::get('/exports/inventory', [ExportController::class, 'inventoryCsv'])->name('exports.inventory');
    Route::get('/exports/procurements', [ExportController::class, 'procurementsCsv'])->name('exports.procurements');
});

require __DIR__.'/auth.php';
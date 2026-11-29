<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // Remaining collectible balance across Unpaid and Partial orders (excluding Cancelled)
        $totalCollectibles = Order::whereIn('payment_status', ['Unpaid', 'Partial'])
            ->where('status', '!=', 'Cancelled')
            ->sum(DB::raw('total_amount - amount_paid'));

        // Actual cash collected across all non-cancelled orders (Paid + Partial installments)
        $totalCollected = Order::where('status', '!=', 'Cancelled')
            ->sum('amount_paid');

        $pendingDeliveriesCount = Order::where('status', 'Pending')->count();
        $totalCustomersCount = Customer::count();

        // Low Stock Products (15 units or fewer)
        $lowStockProducts = Product::where('stock_quantity', '<=', 500)
            ->orderBy('stock_quantity', 'asc')
            ->get();

        // Recent & Pending Orders for Quick View
        $pendingOrders = Order::with(['customer', 'orderItems.product'])
            ->where('status', 'Pending')
            ->orderBy('delivery_date', 'asc')
            ->take(5)
            ->get();

        return view('dashboard', compact(
            'totalCollectibles',
            'totalCollected',
            'pendingDeliveriesCount',
            'totalCustomersCount',
            'lowStockProducts',
            'pendingOrders'
        ));
    }
}
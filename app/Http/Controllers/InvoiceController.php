<?php

namespace App\Http\Controllers;

use App\Models\Order;

class InvoiceController extends Controller
{
    public function show($id)
    {
        $order = Order::with(['customer', 'orderItems.product', 'deliveredBy'])->findOrFail($id);

        return view('invoices.receipt', compact('order'));
    }
}
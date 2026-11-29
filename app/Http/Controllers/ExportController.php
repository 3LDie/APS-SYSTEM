<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Models\StockProcurement;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function ordersCsv(): StreamedResponse
    {
        $fileName = 'APS-Orders-Report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Microsoft Excel displays the ₱ symbol cleanly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Invoice #',
                'Order Date',
                'Target Delivery Date',
                'Farmer / Customer',
                'Delivery Post Location',
                'Contact Number',
                'Items Ordered',
                'Total Amount (PHP)',
                'Amount Paid (PHP)',
                'Remaining Balance (PHP)',
                'Payment Status',
                'Delivery Status',
            ]);

            $orders = Order::with(['customer', 'orderItems.product'])
                ->latest()
                ->get();

            foreach ($orders as $order) {
                $itemsSummary = $order->orderItems->map(function ($item) {
                    return "{$item->product->variety_name} ({$item->product->style_type}) x{$item->quantity}";
                })->implode('; ');

                fputcsv($handle, [
                    str_pad($order->id, 5, '0', STR_PAD_LEFT),
                    $order->order_date,
                    $order->delivery_date,
                    $order->customer->name ?? 'N/A',
                    $order->customer->delivery_post_location ?? 'N/A',
                    $order->customer->contact_number ?? 'N/A',
                    $itemsSummary,
                    number_format($order->total_amount, 2, '.', ''),
                    number_format($order->amount_paid, 2, '.', ''),
                    number_format($order->balance, 2, '.', ''),
                    $order->payment_status,
                    $order->status,
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function inventoryCsv(): StreamedResponse
    {
        $fileName = 'APS-Inventory-Report-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Product ID',
                'Newspaper Variety',
                'Style Type',
                'Current Stock (Bundles)',
                'Reorder Level',
                'Stock Status',
                'Unit Price (PHP)',
                'Total Stock Value (PHP)',
            ]);

            $products = Product::all();

            foreach ($products as $product) {
                $reorderLevel = $product->reorder_level ?? 15;
                $status = $product->stock_quantity <= $reorderLevel ? 'Low Stock' : 'In Stock';
                $stockValue = $product->stock_quantity * $product->unit_price;

                fputcsv($handle, [
                    $product->id,
                    $product->variety_name,
                    $product->style_type,
                    $product->stock_quantity,
                    $reorderLevel,
                    $status,
                    number_format($product->unit_price, 2, '.', ''),
                    number_format($stockValue, 2, '.', ''),
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function procurementsCsv(): StreamedResponse
    {
        $fileName = 'APS-Stock-Procurements-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'Log ID',
                'Date & Time',
                'Supplier / Manufacturer',
                'Contact Person',
                'Newspaper Variety',
                'Style Type',
                'Bundles Added',
                'Supplier Unit Cost (PHP)',
                'Total Batch Cost (PHP)',
                'Batch Notes',
            ]);

            $logs = StockProcurement::with(['supplier', 'product'])
                ->latest()
                ->get();

            foreach ($logs as $log) {
                $batchCost = $log->unit_cost ? ($log->unit_cost * $log->quantity_added) : null;

                fputcsv($handle, [
                    $log->id,
                    $log->created_at->format('Y-m-d H:i:s'),
                    $log->supplier->name ?? 'Unknown',
                    $log->supplier->contact_person ?? 'N/A',
                    $log->product->variety_name ?? 'N/A',
                    $log->product->style_type ?? 'N/A',
                    $log->quantity_added,
                    $log->unit_cost ? number_format($log->unit_cost, 2, '.', '') : 'N/A',
                    $batchCost ? number_format($batchCost, 2, '.', '') : 'N/A',
                    $log->notes ?? '',
                ]);
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
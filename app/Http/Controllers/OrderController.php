<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\SemaphoreSmsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    // Display a list of orders
    public function index()
    {
        $orders = Order::with(['customer', 'orderItems.product', 'deliveredBy'])->latest()->get();

        if (request()->wantsJson()) {
            return response()->json($orders);
        }

        return view('orders.index', compact('orders'));
    }

    // Store a new order placed by a farmer
    public function store(Request $request, SemaphoreSmsService $sms)
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'delivery_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $totalAmount = 0;

            $order = Order::create([
                'customer_id' => $request->customer_id,
                'order_date' => now(),
                'delivery_date' => $request->delivery_date,
                'status' => 'Pending',
                'payment_status' => 'Unpaid',
                'total_amount' => 0,
                'amount_paid' => 0,
            ]);

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);

                if ($product->stock_quantity < $item['quantity']) {
                    throw new \Exception("Insufficient stock for {$product->variety_name} ({$product->style_type}). Available: {$product->stock_quantity}");
                }

                $subtotal = $product->unit_price * $item['quantity'];
                $totalAmount += $subtotal;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'subtotal' => $subtotal,
                ]);

                $product->decrement('stock_quantity', $item['quantity']);
            }

            $order->update(['total_amount' => $totalAmount]);

            DB::commit();

            // Send automated SMS confirmation to the farmer
            $order->load('customer');
            $phone = $order->customer->phone_number ?? $order->customer->contact_number ?? $order->customer->phone ?? null;

            if ($phone) {
                $formattedTotal = number_format($totalAmount, 2);
                $formattedDate = \Carbon\Carbon::parse($order->delivery_date)->format('M d, Y');
                $sms->send(
                    $phone,
                    "APS Distribution: Hi {$order->customer->name}, your Order #{$order->id} (Total: PHP {$formattedTotal}) is confirmed for delivery on {$formattedDate}. Thank you!"
                );
            }

            if (request()->wantsJson()) {
                return response()->json([
                    'message' => 'Order successfully created and inventory updated!',
                    'order' => $order->load('orderItems.product', 'customer'),
                ], 201);
            }

            return redirect('/orders')->with('success', 'Order successfully created and inventory updated!');

        } catch (\Exception $e) {
            DB::rollBack();

            if (request()->wantsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    // Update order status, payment status, partial amount paid, and optional proof of payment slip
    public function updateStatus(Request $request, Order $order, SemaphoreSmsService $sms)
    {
        $isAdmin = $request->user()->isAdmin();
        $previousStatus = $order->status;

        $validated = $request->validate([
            'status' => 'required|in:Pending,Picked Up,Delivered,Cancelled',
            'payment_status' => $isAdmin ? 'required|in:Unpaid,Partial,Paid' : 'nullable|in:Unpaid,Partial,Paid',
            'amount_paid' => 'nullable|numeric|min:0|max:' . $order->total_amount,
            'proof_of_payment' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        // Preserve existing payment figures by default (Staff cannot alter payments)
        $paymentStatus = $order->payment_status;
        $amountPaid = (float) $order->amount_paid;

        // Only Admin can modify payment status or peso amount paid
        if ($isAdmin && isset($validated['payment_status'])) {
            $paymentStatus = $validated['payment_status'];

            if ($paymentStatus === 'Paid') {
                $amountPaid = (float) $order->total_amount;
            } elseif ($paymentStatus === 'Unpaid') {
                $amountPaid = 0;
            } elseif ($request->filled('amount_paid')) {
                $amountPaid = (float) $validated['amount_paid'];

                if ($amountPaid >= (float) $order->total_amount) {
                    $paymentStatus = 'Paid';
                    $amountPaid = (float) $order->total_amount;
                } elseif ($amountPaid <= 0) {
                    $paymentStatus = 'Unpaid';
                    $amountPaid = 0;
                }
            }
        }

        $imagePath = $order->proof_of_payment_path;

        if ($request->hasFile('proof_of_payment')) {
            if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('proof_of_payment')->store('payment-proofs', 'public');
        }

        // Delivery Rider Accountability: Record who marked it Delivered and when
        $deliveredBy = $order->delivered_by;
        $deliveredAt = $order->delivered_at;

        if ($validated['status'] === 'Delivered' && $previousStatus !== 'Delivered') {
            $deliveredBy = $request->user()->id;
            $deliveredAt = now();
        } elseif ($validated['status'] !== 'Delivered') {
            $deliveredBy = null;
            $deliveredAt = null;
        }

        $order->update([
            'status' => $validated['status'],
            'delivered_by' => $deliveredBy,
            'delivered_at' => $deliveredAt,
            'payment_status' => $paymentStatus,
            'amount_paid' => $amountPaid,
            'proof_of_payment_path' => $imagePath,
        ]);

        // Send automated SMS alert when status changes to Picked Up or Delivered
        if ($validated['status'] !== $previousStatus) {
            $order->load('customer');
            $phone = $order->customer->phone_number ?? $order->customer->contact_number ?? $order->customer->phone ?? null;

            if ($phone) {
                if ($validated['status'] === 'Picked Up') {
                    $sms->send(
                        $phone,
                        "APS Distribution: Hi {$order->customer->name}, your Order #{$order->id} is now OUT FOR DELIVERY with {$request->user()->name}."
                    );
                } elseif ($validated['status'] === 'Delivered') {
                    $balance = max(0, (float) $order->total_amount - $amountPaid);
                    $balanceText = $balance > 0 ? ' Remaining balance: PHP ' . number_format($balance, 2) . '.' : ' Fully paid.';
                    $sms->send(
                        $phone,
                        "APS Distribution: Hi {$order->customer->name}, your Order #{$order->id} has been DELIVERED by {$request->user()->name}.{$balanceText} Thank you!"
                    );
                }
            }
        }

        if (! $isAdmin) {
            return redirect('/orders')->with(
                'success',
                "Order #{$order->id} delivery status updated to {$validated['status']}."
            );
        }

        $balance = max(0, (float) $order->total_amount - $amountPaid);

        return redirect('/orders')->with(
            'success',
            "Order #{$order->id} updated — Paid: ₱" . number_format($amountPaid, 2) . " | Balance: ₱" . number_format($balance, 2)
        );
    }
}
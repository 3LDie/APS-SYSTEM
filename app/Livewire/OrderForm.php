<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\SemaphoreSmsService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class OrderForm extends Component
{
    public $customers;
    public $products;

    public $customer_name = '';
    public $delivery_post_location = '';
    public $contact_number = '';
    public $delivery_date;
    public $items = [];

    public function mount()
    {
        $this->customers = Customer::orderBy('name')->get();
        $this->products = Product::all();
        $this->delivery_date = date('Y-m-d');
        $this->addItemRow();
    }

    public function updatedCustomerName($value)
    {
        $existing = Customer::where('name', trim($value))->first();

        if ($existing) {
            $this->delivery_post_location = $existing->delivery_post_location;
            $this->contact_number = $existing->contact_number ?? '';
        }
    }

    public function addItemRow()
    {
        $this->items[] = ['product_id' => '', 'quantity' => 1];
    }

    public function removeItemRow($index)
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);
    }

    public function submitOrder(SemaphoreSmsService $smsService)
    {
        $this->validate([
            'customer_name' => 'required|string|max:255',
            'delivery_post_location' => 'required|string|max:255',
            'contact_number' => 'nullable|string|max:50',
            'delivery_date' => 'required|date',
            'items.*.product_id' => 'required',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        try {
            DB::beginTransaction();

            $customer = Customer::firstOrCreate(
                ['name' => trim($this->customer_name)],
                [
                    'delivery_post_location' => trim($this->delivery_post_location),
                    'contact_number' => $this->contact_number ? trim($this->contact_number) : null,
                ]
            );

            if (!$customer->wasRecentlyCreated) {
                $customer->update([
                    'delivery_post_location' => trim($this->delivery_post_location),
                    'contact_number' => $this->contact_number ? trim($this->contact_number) : $customer->contact_number,
                ]);
            }

            $totalAmount = 0;

            $order = Order::create([
                'customer_id' => $customer->id,
                'order_date' => now(),
                'delivery_date' => $this->delivery_date,
                'status' => 'Pending',
                'payment_status' => 'Unpaid',
                'total_amount' => 0,
            ]);

            foreach ($this->items as $item) {
                $product = Product::findOrFail($item['product_id']);

                if ($product->stock_quantity < $item['quantity']) {
                    throw new \Exception("Insufficient stock for {$product->variety_name} ({$product->style_type}). Only {$product->stock_quantity} left.");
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

            if (!empty($customer->contact_number)) {
                $formattedDate = Carbon::parse($order->delivery_date)->format('M d, Y');
                $formattedTotal = number_format($totalAmount, 2);
                $message = "APS Distribution: Hi {$customer->name}, your Order #{$order->id} (Total: PHP {$formattedTotal}) is confirmed for delivery on {$formattedDate}.";

                $smsService->send($customer->contact_number, $message);
            }

            session()->flash('success', 'Order successfully placed and inventory updated!');
            return redirect()->to('/orders');

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.order-form');
    }
}
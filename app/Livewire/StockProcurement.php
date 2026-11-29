<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\StockProcurement as StockProcurementModel;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class StockProcurement extends Component
{
    public $supplier_name = '';
    public $contact_person = '';
    public $product_id;
    public $quantity_added = 1;
    public $unit_cost;
    public $notes;

    public $suppliers;
    public $products;

    public function mount()
    {
        $this->suppliers = Supplier::orderBy('name')->get();
        $this->products = Product::all();
    }

    public function updatedSupplierName($value)
    {
        $existing = Supplier::where('name', trim($value))->first();

        if ($existing) {
            $this->contact_person = $existing->contact_person ?? '';
        }
    }

    public function submitProcurement()
    {
        $this->validate([
            'supplier_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'product_id' => 'required|exists:products,id',
            'quantity_added' => 'required|integer|min:1',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            $supplier = Supplier::firstOrCreate(
                ['name' => trim($this->supplier_name)],
                [
                    'contact_person' => $this->contact_person ? trim($this->contact_person) : null,
                ]
            );

            if (!$supplier->wasRecentlyCreated && $this->contact_person) {
                $supplier->update([
                    'contact_person' => trim($this->contact_person),
                ]);
            }

            $product = Product::findOrFail($this->product_id);
            $product->increment('stock_quantity', $this->quantity_added);

            StockProcurementModel::create([
                'supplier_id' => $supplier->id,
                'product_id' => $this->product_id,
                'quantity_added' => $this->quantity_added,
                'unit_cost' => $this->unit_cost ?: null,
                'notes' => $this->notes,
            ]);

            DB::commit();

            $this->reset(['supplier_name', 'contact_person', 'product_id', 'unit_cost', 'notes']);
            $this->quantity_added = 1;
            $this->suppliers = Supplier::orderBy('name')->get();
            $this->products = Product::all();

            session()->flash('success', "Successfully added {$product->variety_name} ({$product->style_type}) stock from {$supplier->name} and logged procurement!");

        } catch (\Exception $e) {
            DB::rollBack();
            session()->flash('error', $e->getMessage());
        }
    }

    public function render()
    {
        $procurements = StockProcurementModel::with(['supplier', 'product'])
            ->latest()
            ->take(20)
            ->get();

        return view('livewire.stock-procurement', [
            'procurements' => $procurements,
        ]);
    }
}
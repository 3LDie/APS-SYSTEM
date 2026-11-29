<div class="max-w-5xl mx-auto space-y-8">
    <!-- Procurement Entry Form -->
    <div class="max-w-3xl mx-auto p-6 bg-white shadow-sm border border-gray-200 rounded-xl">
        <div class="flex justify-between items-center mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-800">Log Supplier Stock Procurement</h2>
                <p class="text-sm text-gray-500 mt-1">Record incoming newspaper deliveries to replenish inventory levels.</p>
            </div>
            <a href="/products" class="text-sm text-gray-600 hover:text-gray-900 font-semibold">&larr; Back to Inventory</a>
        </div>

        @if (session()->has('success'))
            <div class="mb-4 p-4 bg-green-100 border border-green-300 text-green-800 rounded-lg font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if (session()->has('error'))
            <div class="mb-4 p-4 bg-red-100 border border-red-300 text-red-800 rounded-lg font-medium">
                {{ session('error') }}
            </div>
        @endif

        <form wire:submit.prevent="submitProcurement">
            <!-- Fillable Supplier / Manufacturer & Contact Person -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Supplier / Manufacturer</label>
                    <input
                        type="text"
                        list="supplierSuggestions"
                        wire:model.live="supplier_name"
                        placeholder="Type or select supplier..."
                        class="w-full border border-gray-300 rounded-lg shadow-sm p-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                    <datalist id="supplierSuggestions">
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->name }}">{{ $supplier->contact_person ?? '' }}</option>
                        @endforeach
                    </datalist>
                    @error('supplier_name') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Contact Person <span class="text-gray-400 font-normal">(Optional)</span></label>
                    <input
                        type="text"
                        wire:model="contact_person"
                        placeholder="e.g. Mang Juan"
                        class="w-full border border-gray-300 rounded-lg shadow-sm p-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                    @error('contact_person') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <!-- Select Product Variety & Style -->
            <div class="mb-4">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Newspaper Variety & Style to Replenish</label>
                <select wire:model="product_id" class="w-full border border-gray-300 rounded-lg shadow-sm p-2.5 text-sm bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Select Newspaper Stock...</option>
                    @foreach($products as $product)
                        <option value="{{ $product->id }}">
                            {{ $product->variety_name }} [{{ $product->style_type }}] — Current Stock: {{ $product->stock_quantity }} units
                        </option>
                    @endforeach
                </select>
                @error('product_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
            </div>

            <!-- Quantity Added & Optional Supplier Cost -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Quantity Picked Up / Received (Bundles)</label>
                    <input type="number" wire:model="quantity_added" min="1" class="w-full border border-gray-300 rounded-lg shadow-sm p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('quantity_added') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">Supplier Cost / Bundle (₱) <span class="text-gray-400 font-normal">(Optional)</span></label>
                    <input type="number" step="0.01" wire:model="unit_cost" min="0" placeholder="e.g. 25.00" class="w-full border border-gray-300 rounded-lg shadow-sm p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @error('unit_cost') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>

            <!-- Procurement Notes -->
            <div class="mb-6">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Notes / Batch Remarks</label>
                <textarea wire:model="notes" rows="3" placeholder="e.g. Picked up 50 bundles of Korean Cut from Mang Juan..." class="w-full border border-gray-300 rounded-lg shadow-sm p-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>

            <button type="submit" class="w-full bg-blue-600 text-white font-bold py-3 rounded-lg hover:bg-blue-700 shadow-sm transition">
                Save Procurement & Replenish Stock
            </button>
        </form>
    </div>

    <!-- Past Stock Procurement History -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center bg-gray-50">
            <div>
                <h3 class="text-lg font-bold text-gray-800">Past Stock Procurement History</h3>
                <p class="text-xs text-gray-500">Audit log of all supplier deliveries and inventory replenishments.</p>
            </div>
            <div class="flex items-center space-x-4">
                <span class="text-xs font-semibold text-gray-500">Showing latest {{ $procurements->count() }} logs</span>
                <a href="{{ route('exports.procurements') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-3.5 py-2 rounded-lg shadow-sm transition">
                    📥 Export History CSV
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-200 text-xs font-bold text-gray-500 uppercase tracking-wider">
                        <th class="p-4">Date & Time</th>
                        <th class="p-4">Supplier</th>
                        <th class="p-4">Variety & Style</th>
                        <th class="p-4 text-center">Qty Added</th>
                        <th class="p-4 text-right">Unit Cost</th>
                        <th class="p-4">Batch Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    @forelse($procurements as $log)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="p-4 text-gray-600 whitespace-nowrap">
                                {{ $log->created_at->format('M d, Y h:i A') }}
                            </td>
                            <td class="p-4">
                                <div class="font-semibold text-gray-900">{{ $log->supplier->name ?? 'Unknown Supplier' }}</div>
                                @if($log->supplier?->contact_person)
                                    <div class="text-xs text-gray-500">{{ $log->supplier->contact_person }}</div>
                                @endif
                            </td>
                            <td class="p-4">
                                <span class="font-bold text-gray-800">{{ $log->product->variety_name }}</span>
                                <span class="ml-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-50 text-blue-700">
                                    {{ $log->product->style_type }}
                                </span>
                            </td>
                            <td class="p-4 text-center">
                                <span class="px-2.5 py-1 text-xs font-bold rounded-md bg-green-100 text-green-800">
                                    +{{ $log->quantity_added }} bundles
                                </span>
                            </td>
                            <td class="p-4 text-right text-gray-700 font-medium">
                                {{ $log->unit_cost ? '₱' . number_format($log->unit_cost, 2) : '—' }}
                            </td>
                            <td class="p-4 text-gray-500 text-xs max-w-xs">
                                {{ $log->notes ?: '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-center text-gray-500">
                                No stock procurement history recorded yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@extends('layouts.app')

@section('title', 'Inventory & Pricing - APS Distribution')

@section('content')
    <div class="max-w-7xl mx-auto px-6">
        <div class="flex flex-wrap justify-between items-center gap-4 mb-6">
            <div>
                <h1 class="text-3xl font-bold text-gray-800">Inventory Stock & Pricing Management</h1>
                <p class="text-sm text-gray-500 mt-1">Add new newspaper varieties, edit bundle pricing and stock levels, or remove unused varieties.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" onclick="toggleAddVarietyForm()" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2.5 rounded-lg shadow-sm transition">
                    + Add Variety
                </button>
                <a href="{{ route('exports.inventory') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2.5 rounded-lg shadow-sm transition">
                    📥 Export CSV
                </a>
                <a href="/stock-procurement" class="bg-purple-600 hover:bg-purple-700 text-white font-bold px-4 py-2.5 rounded-lg shadow-sm transition">
                    📦 Replenish Stock
                </a>
                <a href="/orders" class="bg-slate-700 hover:bg-slate-800 text-white font-bold px-4 py-2.5 rounded-lg shadow-sm transition">
                    View Orders
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="mb-4 p-4 bg-green-100 border border-green-300 text-green-800 rounded-lg font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 p-4 bg-red-100 border border-red-300 text-red-800 rounded-lg text-sm">
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Collapsible Add New Variety Form -->
        <div id="addVarietyPanel" class="{{ $errors->any() && old('variety_name') ? 'block' : 'hidden' }} mb-6 bg-white rounded-xl shadow-sm border border-blue-200 p-5">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-lg font-bold text-gray-800">Add New Newspaper Variety</h2>
                <button type="button" onclick="toggleAddVarietyForm()" class="text-gray-400 hover:text-gray-600 font-bold text-xl">&times;</button>
            </div>

            <form action="{{ route('products.store') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Variety Name</label>
                    <input type="text" name="variety_name" value="{{ old('variety_name') }}" placeholder="e.g. Manila Bulletin" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Style Type</label>
                    <input type="text" name="style_type" list="styleTypeOptions" value="{{ old('style_type', 'Standard') }}" placeholder="Standard or Cut" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Initial Stock (Units)</label>
                    <input type="number" name="stock_quantity" min="0" value="{{ old('stock_quantity', 0) }}" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase mb-1">Unit Price (₱)</label>
                    <input type="number" step="0.01" min="0" name="unit_price" value="{{ old('unit_price') }}" placeholder="0.00" required
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold px-4 py-2 rounded-lg text-sm transition">
                        Save Variety
                    </button>
                </div>
            </form>
        </div>

        <datalist id="styleTypeOptions">
            <option value="Standard">
            <option value="Cut">
        </datalist>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200 text-xs font-bold text-gray-500 uppercase tracking-wider">
                            <th class="p-4">Variety</th>
                            <th class="p-4">Type</th>
                            <th class="p-4">Current Stock</th>
                            <th class="p-4">Unit Price (₱)</th>
                            <th class="p-4">Edit & Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 text-sm">
                        @forelse($products as $product)
                            @php
                                $formId = 'edit-product-' . $product->id;
                                $threshold = $product->reorder_level ?? 500;
                            @endphp
                            <tr class="hover:bg-gray-50 transition">
                                <!-- Editable Variety Name -->
                                <td class="p-4 align-middle">
                                    <input type="text"
                                           form="{{ $formId }}"
                                           name="variety_name"
                                           value="{{ $product->variety_name }}"
                                           required
                                           class="w-44 border border-gray-300 rounded-md px-2.5 py-1.5 font-bold text-gray-900 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </td>

                                <!-- Editable Style Type -->
                                <td class="p-4 align-middle">
                                    <input type="text"
                                           form="{{ $formId }}"
                                           name="style_type"
                                           list="styleTypeOptions"
                                           value="{{ $product->style_type }}"
                                           required
                                           class="w-28 border border-blue-200 rounded-full bg-blue-50 text-blue-700 font-semibold px-3 py-1 text-xs focus:outline-none focus:ring-2 focus:ring-blue-500">
                                </td>

                                <!-- Current Stock Status Badge -->
                                <td class="p-4 align-middle whitespace-nowrap">
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-md {{ $product->stock_quantity <= $threshold ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                                        {{ $product->stock_quantity }} units
                                    </span>
                                </td>

                                <!-- Formatted Unit Price -->
                                <td class="p-4 font-bold text-gray-900 align-middle whitespace-nowrap">
                                    ₱{{ number_format($product->unit_price, 2) }}
                                </td>

                                <!-- Inline Update & Remove Actions -->
                                <td class="p-4 align-middle">
                                    <div class="flex flex-wrap items-end gap-2.5">
                                        <form id="{{ $formId }}" action="{{ route('products.update', $product->id) }}" method="POST" class="flex items-end space-x-2.5">
                                            @csrf
                                            @method('PATCH')
                                            <div>
                                                <label class="block text-[11px] font-semibold text-gray-500 mb-1">Stock Qty</label>
                                                <input type="number" name="stock_quantity" value="{{ $product->stock_quantity }}" min="0" required class="w-24 border border-gray-300 rounded-md px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-semibold text-gray-500 mb-1">Price (₱)</label>
                                                <input type="number" step="0.01" name="unit_price" value="{{ intval($product->unit_price) == $product->unit_price ? intval($product->unit_price) : $product->unit_price }}" min="0" required class="w-24 border border-gray-300 rounded-md px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                                            </div>
                                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-1.5 rounded-md text-xs transition">
                                                Save
                                            </button>
                                        </form>

                                        <form action="{{ route('products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('Remove {{ $product->variety_name }} ({{ $product->style_type }}) from inventory?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 font-semibold px-3 py-1.5 rounded-md text-xs transition">
                                                Remove
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-6 text-center text-gray-500">No newspaper inventory items found. Click <strong>+ Add Variety</strong> above to create one.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function toggleAddVarietyForm() {
            document.getElementById('addVarietyPanel').classList.toggle('hidden');
        }
    </script>
@endsection
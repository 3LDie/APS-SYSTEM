<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    // Display all inventory products
    public function index()
    {
        $products = Product::orderBy('variety_name')
            ->orderBy('style_type')
            ->get();

        if (request()->wantsJson()) {
            return response()->json($products);
        }

        return view('products.index', compact('products'));
    }

    // Add a new newspaper variety
    public function store(Request $request)
    {
        $validated = $request->validate([
            'variety_name' => 'required|string|max:255',
            'style_type' => 'required|string|max:100',
            'stock_quantity' => 'required|integer|min:0',
            'unit_price' => 'required|numeric|min:0',
        ]);

        $exists = Product::whereRaw('LOWER(variety_name) = ?', [strtolower(trim($validated['variety_name']))])
            ->whereRaw('LOWER(style_type) = ?', [strtolower(trim($validated['style_type']))])
            ->exists();

        if ($exists) {
            return back()
                ->withErrors(['variety_name' => "The variety '{$validated['variety_name']} ({$validated['style_type']})' already exists in inventory."])
                ->withInput();
        }

        Product::create([
            'variety_name' => trim($validated['variety_name']),
            'style_type' => trim($validated['style_type']),
            'stock_quantity' => $validated['stock_quantity'],
            'unit_price' => $validated['unit_price'],
        ]);

        return redirect('/products')->with('success', "Added new variety: {$validated['variety_name']} ({$validated['style_type']})!");
    }

    // Update variety details, stock quantity, and pricing
    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'variety_name' => 'required|string|max:255',
            'style_type' => 'required|string|max:100',
            'stock_quantity' => 'required|integer|min:0',
            'unit_price' => 'required|numeric|min:0',
        ]);

        $duplicate = Product::where('id', '!=', $product->id)
            ->whereRaw('LOWER(variety_name) = ?', [strtolower(trim($validated['variety_name']))])
            ->whereRaw('LOWER(style_type) = ?', [strtolower(trim($validated['style_type']))])
            ->exists();

        if ($duplicate) {
            return back()
                ->withErrors(['variety_name' => "Another product already uses '{$validated['variety_name']} ({$validated['style_type']})'."]);
        }

        $product->update([
            'variety_name' => trim($validated['variety_name']),
            'style_type' => trim($validated['style_type']),
            'stock_quantity' => $validated['stock_quantity'],
            'unit_price' => $validated['unit_price'],
        ]);

        return redirect('/products')->with('success', "Inventory updated successfully for {$product->variety_name} ({$product->style_type})!");
    }

    // Remove an unused newspaper variety
    public function destroy(Product $product)
    {
        if ($product->orderItems()->exists()) {
            return back()->withErrors([
                'delete' => "Cannot remove '{$product->variety_name} ({$product->style_type})' because it is referenced in existing farmer orders."
            ]);
        }

        $label = "{$product->variety_name} ({$product->style_type})";
        $product->delete();

        return redirect('/products')->with('success', "Removed variety: {$label}.");
    }
}
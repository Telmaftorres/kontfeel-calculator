<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\ProductTemplate;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['command.client', 'category'])
            ->orderBy('id', 'desc')
            ->paginate(50);
        
        return view('admin.products.index', compact('products'));
    }
    
    public function edit($id)
    {
        $product = Product::with('elements')->findOrFail($id);
        $categories = Category::all();
        $templates = ProductTemplate::all();
        
        return view('admin.products.edit', compact('product', 'categories', 'templates'));
    }
    
    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        
        $product->update([
            'product_name' => $request->product_name,
            'quantity' => $request->quantity,
            'unit_price' => $request->unit_price,
            'total_price' => $request->quantity * $request->unit_price,
            'category_id' => $request->category_id,
        ]);
        
        return redirect()->route('admin.products.index')
            ->with('success', 'Produit mis à jour avec succès !');
    }
    
    public function create()
    {
        $categories = Category::all();
        $templates = ProductTemplate::all();
        
        return view('admin.products.create', compact('categories', 'templates'));
    }
    
    public function store(Request $request)
    {
        $product = Product::create([
            'command_id' => null, // Produit standalone
            'product_name' => $request->product_name,
            'quantity' => $request->quantity,
            'unit_price' => $request->unit_price,
            'total_price' => $request->quantity * $request->unit_price,
            'category_id' => $request->category_id,
        ]);
        
        return redirect()->route('admin.products.index')
            ->with('success', 'Produit créé avec succès !');
    }
    
    public function destroy($id)
    {
        Product::findOrFail($id)->delete();
        
        return redirect()->route('admin.products.index')
            ->with('success', 'Produit supprimé avec succès !');
    }
}
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductOption;
use Illuminate\Http\Request;

class ProductOptionController extends Controller
{
    public function index()
    {
        $options = ProductOption::orderBy('order')->get();
        return view('admin.options.index', compact('options'));
    }
    
    public function create()
    {
        $categories = \App\Models\Category::orderBy('name')->get();
        return view('admin.options.create', compact('categories'));
    }
    
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|max:255',
            'type' => 'required|in:select,text,checkbox,number',
        ]);
        
        // Si aucune catégorie n'est cochée, mettre null (= applicable à toutes)
        $applicableCategories = $request->applicable_categories ?? null;
        
        ProductOption::create([
            'name' => $request->name,
            'type' => $request->type,
            'values' => $request->values,
            'default_value' => $request->default_value,
            'is_required' => $request->has('is_required'),
            'order' => $request->order ?? 0,
            'applicable_categories' => $applicableCategories,
        ]);
        
        return redirect()->route('admin.options.index')
            ->with('success', 'Option créée avec succès !');
    }
    
    public function edit($id)
    {
        $option = ProductOption::findOrFail($id);
        return view('admin.options.edit', compact('option'));
    }
    
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:255',
            'type' => 'required|in:select,text,checkbox,number',
        ]);
        
        $option = ProductOption::findOrFail($id);
        $option->update($request->all());
        
        return redirect()->route('admin.options.index')
            ->with('success', 'Option mise à jour avec succès !');
    }
    
    public function destroy($id)
    {
        ProductOption::findOrFail($id)->delete();
        
        return redirect()->route('admin.options.index')
            ->with('success', 'Option supprimée avec succès !');
    }
}
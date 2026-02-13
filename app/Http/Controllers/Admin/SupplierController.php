<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index()
    {
        $suppliers = Supplier::withCount(['materials', 'accessories'])->orderBy('name')->get();
        return view('admin.suppliers.index', compact('suppliers'));
    }
    
    public function create()
    {
        return view('admin.suppliers.create');
    }
    
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|max:255',
        ]);
        
        Supplier::create(['name' => $request->name]);
        
        return redirect()->route('admin.suppliers.index')
            ->with('success', 'Fournisseur créé avec succès !');
    }
    
    public function edit($id)
    {
        $supplier = Supplier::findOrFail($id);
        return view('admin.suppliers.edit', compact('supplier'));
    }
    
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:255',
        ]);
        
        $supplier = Supplier::findOrFail($id);
        $supplier->update(['name' => $request->name]);
        
        return redirect()->route('admin.suppliers.index')
            ->with('success', 'Fournisseur mis à jour avec succès !');
    }
    
    public function destroy($id)
    {
        Supplier::findOrFail($id)->delete();
        
        return redirect()->route('admin.suppliers.index')
            ->with('success', 'Fournisseur supprimé avec succès !');
    }
}
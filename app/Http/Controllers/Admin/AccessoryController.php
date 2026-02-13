<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Accessory;
use App\Models\Supplier;
use Illuminate\Http\Request;

class AccessoryController extends Controller
{
    public function index()
    {
        $accessories = Accessory::with('supplier')->orderBy('name')->get();
        return view('admin.accessories.index', compact('accessories'));
    }
    
    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();
        return view('admin.accessories.create', compact('suppliers'));
    }
    
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|max:255',
            'weight_g' => 'nullable|integer|min:0',
        ]);
        
        Accessory::create($request->all());
        
        return redirect()->route('admin.accessories.index')
            ->with('success', 'Accessoire créé avec succès !');
    }
    
    public function edit($id)
    {
        $accessory = Accessory::findOrFail($id);
        $suppliers = Supplier::orderBy('name')->get();
        return view('admin.accessories.edit', compact('accessory', 'suppliers'));
    }
    
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:255',
            'weight_g' => 'nullable|integer|min:0',

        ]);
        
        $accessory = Accessory::findOrFail($id);
        $accessory->update($request->all());
        
        return redirect()->route('admin.accessories.index')
            ->with('success', 'Accessoire mis à jour avec succès !');
    }
    
    public function destroy($id)
    {
        Accessory::findOrFail($id)->delete();
        
        return redirect()->route('admin.accessories.index')
            ->with('success', 'Accessoire supprimé avec succès !');
    }
}
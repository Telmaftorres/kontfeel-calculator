<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrintType;
use Illuminate\Http\Request;

class PrintTypeController extends Controller
{
    public function index()
    {
        $printTypes = PrintType::orderBy('name')->get();
        return view('admin.print-types.index', compact('printTypes'));
    }
    
    public function create()
    {
        return view('admin.print-types.create');
    }
    
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|max:255',
        ]);
        
        PrintType::create([
            'name' => $request->name,
            'specification' => $request->specification,
            'mode_prod' => $request->has('mode_prod'),
            'recto' => $request->has('recto'),
            'verso' => $request->has('verso'),
            'recto_verso_type' => $request->verso ? $request->recto_verso_type : null,
            'price_per_m2' => $request->price_per_m2,
        ]);
        
        return redirect()->route('admin.print-types.index')
            ->with('success', 'Type d\'impression créé avec succès !');
    }
    
    public function edit($id)
    {
        $printType = PrintType::findOrFail($id);
        return view('admin.print-types.edit', compact('printType'));
    }
    
    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|max:255',
        ]);
        
        $printType = PrintType::findOrFail($id);
        
        $printType->update([
            'name' => $request->name,
            'specification' => $request->specification,
            'mode_prod' => $request->has('mode_prod'),
            'recto' => $request->has('recto'),
            'verso' => $request->has('verso'),
            'recto_verso_type' => $request->verso ? $request->recto_verso_type : null,
            'price_per_m2' => $request->price_per_m2,
        ]);
        
        return redirect()->route('admin.print-types.index')
            ->with('success', 'Type d\'impression mis à jour avec succès !');
    }
    
    public function destroy($id)
    {
        PrintType::findOrFail($id)->delete();
        
        return redirect()->route('admin.print-types.index')
            ->with('success', 'Type d\'impression supprimé avec succès !');
    }
}

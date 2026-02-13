<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(): JsonResponse
    {
        $suppliers = Supplier::orderBy('name')->get();
        return response()->json([
            'data' => $suppliers
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|max:255',
        ]);
        
        $supplier = Supplier::create(['name' => $request->name]);
        
        return response()->json([
            'message' => 'Fournisseur créé avec succès',
            'data' => $supplier
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);
        return response()->json([
            'data' => $supplier
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $request->validate([
            'name' => 'required|max:255',
        ]);
        
        $supplier = Supplier::findOrFail($id);
        $supplier->update(['name' => $request->name]);
        
        return response()->json([
            'message' => 'Fournisseur mis à jour avec succès',
            'data' => $supplier
        ]);
    }

    public function destroy($id): JsonResponse
    {
        Supplier::findOrFail($id)->delete();
        
        return response()->json([
            'message' => 'Fournisseur supprimé avec succès'
        ]);
    }
}

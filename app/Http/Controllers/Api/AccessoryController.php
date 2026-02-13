<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Accessory;
use Illuminate\Http\Request;

class AccessoryController extends Controller
{
    public function index()
    {
        return response()->json(Accessory::with('supplier')->orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|max:255',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'price' => 'nullable|numeric|min:0',
            'weight_g' => 'nullable|integer|min:0',
        ]);

        $accessory = Accessory::create($validated);

        return response()->json($accessory, 201);
    }

    public function show(Accessory $accessory)
    {
        return response()->json($accessory->load('supplier'));
    }

    public function update(Request $request, Accessory $accessory)
    {
        $validated = $request->validate([
            'name' => 'required|max:255',
            'supplier_id' => 'nullable|exists:suppliers,id',
            'price' => 'nullable|numeric|min:0',
            'weight_g' => 'nullable|integer|min:0',
        ]);

        $accessory->update($validated);

        return response()->json($accessory);
    }

    public function destroy(Accessory $accessory)
    {
        $accessory->delete();
        return response()->json(null, 204);
    }
}

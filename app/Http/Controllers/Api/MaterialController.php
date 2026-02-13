<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Material;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    public function index(): JsonResponse
    {
        $materials = Material::with('suppliers')->orderBy('name')->get();
        return response()->json([
            'data' => $materials
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|max:255',
            'specification' => 'nullable|string',
            'price_per_unit' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'sheet_width' => 'nullable|integer|min:0',
            'sheet_height' => 'nullable|integer|min:0',
            'sheet_price' => 'nullable|numeric|min:0',
            'weight_g_m2' => 'nullable|integer|min:0',
            'suppliers' => 'nullable|array',
            'suppliers.*' => 'integer|exists:suppliers,id',
            'double_printing' => 'boolean'
        ]);

        if ($request->input('weight_g_m2') === '' || $request->input('weight_g_m2') === null) {
            $validated['weight_g_m2'] = null;
        }

        $material = Material::create([
            'name' => $validated['name'],
            'specification' => $validated['specification'] ?? null,
            'price_per_unit' => $validated['price_per_unit'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'sheet_width' => $validated['sheet_width'] ?? null,
            'sheet_height' => $validated['sheet_height'] ?? null,
            'sheet_price' => $validated['sheet_price'] ?? null,
            'double_printing' => $request->boolean('double_printing'),
            'weight_g_m2' => $validated['weight_g_m2'] ?? null,
        ]);

        if (!empty($validated['suppliers'])) {
            $material->suppliers()->attach($validated['suppliers']);
        }

        return response()->json([
            'message' => 'Matière créée avec succès',
            'data' => $material
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $material = Material::with('suppliers')->findOrFail($id);
        return response()->json([
            'data' => $material
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $material = Material::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|max:255',
            'specification' => 'nullable|string',
            'price_per_unit' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:50',
            'sheet_width' => 'nullable|integer|min:0',
            'sheet_height' => 'nullable|integer|min:0',
            'sheet_price' => 'nullable|numeric|min:0',
            'weight_g_m2' => 'nullable|integer|min:0',
            'suppliers' => 'nullable|array',
            'suppliers.*' => 'integer|exists:suppliers,id',
            'double_printing' => 'boolean'
        ]);

        if ($request->input('weight_g_m2') === '' || $request->input('weight_g_m2') === null) {
            $validated['weight_g_m2'] = null;
        }

        $material->update([
            'name' => $validated['name'],
            'specification' => $validated['specification'] ?? null,
            'price_per_unit' => $validated['price_per_unit'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'sheet_width' => $validated['sheet_width'] ?? null,
            'sheet_height' => $validated['sheet_height'] ?? null,
            'sheet_price' => $validated['sheet_price'] ?? null,
            'double_printing' => $request->boolean('double_printing'),
            'weight_g_m2' => $validated['weight_g_m2'] ?? null,
        ]);

        if (array_key_exists('suppliers', $validated)) {
             $material->suppliers()->sync($validated['suppliers'] ?? []);
        }

        return response()->json([
            'message' => 'Matière mise à jour avec succès',
            'data' => $material
        ]);
    }

    public function destroy($id): JsonResponse
    {
        Material::findOrFail($id)->delete();
        return response()->json([
            'message' => 'Matière supprimée avec succès'
        ]);
    }
}

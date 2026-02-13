<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Models\Supplier;
use Illuminate\Http\Request;

class MaterialController extends Controller
{
    public function index()
    {
        $materials = Material::with('suppliers')->orderBy('name')->get();
        return view('admin.materials.index', compact('materials'));
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();
        return view('admin.materials.create', compact('suppliers'));
    }

    public function store(Request $request)
    {
        // ✅ Validation : les règles sont ICI (pas dans create())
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
        ]);

        // ✅ Checkbox
        $validated['double_printing'] = $request->has('double_printing');

        // ✅ Si input vide => null (évite les soucis quand on efface le champ)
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
            'double_printing' => $validated['double_printing'],
            'weight_g_m2' => $validated['weight_g_m2'] ?? null,
        ]);

        // ✅ Attacher les fournisseurs
        if (!empty($validated['suppliers'])) {
            $material->suppliers()->attach($validated['suppliers']);
        }

        return redirect()->route('admin.materials.index')
            ->with('success', 'Matière créée avec succès !');
    }

    public function edit($id)
    {
        $material = Material::with('suppliers')->findOrFail($id);
        $suppliers = Supplier::orderBy('name')->get();
        return view('admin.materials.edit', compact('material', 'suppliers'));
    }

    public function update(Request $request, $id)
    {
        // ✅ Validation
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
        ]);

        $material = Material::findOrFail($id);

        $validated['double_printing'] = $request->has('double_printing');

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
            'double_printing' => $validated['double_printing'],
            'weight_g_m2' => $validated['weight_g_m2'] ?? null,
        ]);

        // ✅ Mettre à jour les fournisseurs
        if (!empty($validated['suppliers'])) {
            $material->suppliers()->sync($validated['suppliers']);
        } else {
            $material->suppliers()->detach();
        }

        return redirect()->route('admin.materials.index')
            ->with('success', 'Matière mise à jour avec succès !');
    }

    public function destroy($id)
    {
        Material::findOrFail($id)->delete();

        return redirect()->route('admin.materials.index')
            ->with('success', 'Matériau supprimé avec succès !');
    }
}


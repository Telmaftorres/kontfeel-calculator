<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consumable;
use App\Models\Supplier;
use Illuminate\Http\Request;

class ConsumableController extends Controller
{
    public function index()
    {
        // ✅ on trie par type puis nom (sinon c'est mélangé)
        $consumables = Consumable::with('supplier')
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        return view('admin.consumables.index', compact('consumables'));
    }

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();
        return view('admin.consumables.create', compact('suppliers'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type'        => ['required', 'in:packaging,consumable'],
            'name'        => ['required', 'string', 'max:255'],
            'format'      => ['nullable', 'string', 'max:255'],
            'unit_price'  => ['nullable', 'numeric', 'min:0'],
            'weight_g'    => ['nullable', 'integer', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
        ]);

        $data['unit_price'] = $data['unit_price'] ?? 0;
        $data['weight_g'] = ($request->input('weight_g') === '' || $request->input('weight_g') === null)
            ? null
            : (int) $request->input('weight_g');

        Consumable::create($data);

        return redirect()
            ->route('admin.consumables.index')
            ->with('success', '✅ Référence créée');
    }

    public function edit(Consumable $consumable)
    {
        $suppliers = Supplier::orderBy('name')->get();
        return view('admin.consumables.edit', compact('consumable', 'suppliers'));
    }

    public function update(Request $request, Consumable $consumable)
    {
        // ✅ IMPORTANT : type doit aussi être éditable
        $data = $request->validate([
            'type'        => ['required', 'in:packaging,consumable'],
            'name'        => ['required', 'string', 'max:255'],
            'format'      => ['nullable', 'string', 'max:255'],
            'unit_price'  => ['nullable', 'numeric', 'min:0'],
            'weight_g'    => ['nullable', 'integer', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
        ]);

        $data['unit_price'] = $data['unit_price'] ?? 0;

        $data['weight_g'] = ($request->input('weight_g') === '' || $request->input('weight_g') === null)
            ? null
            : (int) $request->input('weight_g');

        $consumable->update($data);

        return redirect()
            ->route('admin.consumables.index')
            ->with('success', '✅ Référence mise à jour');
    }

    public function destroy(Consumable $consumable)
    {
        $consumable->delete();

        return redirect()
            ->route('admin.consumables.index')
            ->with('success', '🗑️ Supprimé');
    }
}



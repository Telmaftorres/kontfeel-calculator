<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Consumable;
use Illuminate\Http\Request;

class ConsumableController extends Controller
{
    public function index(Request $request)
    {
        $query = Consumable::with('supplier');

        if ($request->has('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->has('q')) {
            $q = $request->query('q');
            $query->where(function($sub) use ($q) {
                $sub->where('name', 'ILIKE', "%{$q}%")
                    ->orWhere('format', 'ILIKE', "%{$q}%");
            });
        }

        $consumables = $query->orderBy('type')
            ->orderBy('name')
            ->limit(50) // Limit results for performance
            ->get();
            
        return response()->json($consumables);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type'        => ['required', 'in:packaging,consumable'],
            'name'        => ['required', 'string', 'max:255'],
            'format'      => ['nullable', 'string', 'max:255'],
            'unit_price'  => ['nullable', 'numeric', 'min:0'],
            'weight_g'    => ['nullable', 'integer', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
        ]);

        $validated['unit_price'] = $validated['unit_price'] ?? 0;
        
        $consumable = Consumable::create($validated);

        return response()->json($consumable, 201);
    }

    public function show(Consumable $consumable)
    {
        return response()->json($consumable->load('supplier'));
    }

    public function update(Request $request, Consumable $consumable)
    {
        $validated = $request->validate([
            'type'        => ['required', 'in:packaging,consumable'],
            'name'        => ['required', 'string', 'max:255'],
            'format'      => ['nullable', 'string', 'max:255'],
            'unit_price'  => ['nullable', 'numeric', 'min:0'],
            'weight_g'    => ['nullable', 'integer', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
        ]);

        $validated['unit_price'] = $validated['unit_price'] ?? 0;

        $consumable->update($validated);

        return response()->json($consumable);
    }

    public function destroy(Consumable $consumable)
    {
        $consumable->delete();
        return response()->json(null, 204);
    }
}

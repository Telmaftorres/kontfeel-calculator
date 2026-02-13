<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TransportRate;
use Illuminate\Http\Request;

class TransportRateController extends Controller
{
    public function index(Request $request)
    {
        $query = TransportRate::query();

        // Mode filter (default to affretement if not specified)
        if ($request->has('mode')) {
            $query->where('mode', $request->mode);
        }

        // Year filter
        if ($request->has('year')) {
            $query->where('year', $request->year);
        }

        // Dept filter
        if ($request->has('department_code')) {
            $query->where('department_code', 'like', $request->department_code . '%');
        }

        // Pallet filter (only for affretement)
        if ($request->has('pallet_count')) {
            $query->where('pallet_count', $request->pallet_count);
        }

        // Sorting
        $query->orderBy('department_code')
              ->orderBy('pallet_count')
              ->orderBy('min_kg')
              ->orderBy('max_kg');

        return response()->json($query->paginate(100)); // Pagination to avoid overload
    }

    public function store(Request $request)
    {
        $rules = [
            'mode' => 'required|in:affretement,messagerie_plus,pack30',
            'year' => 'required|integer|min:2000|max:2100',
            'department_code' => 'required|string|max:3',
            'department_name' => 'nullable|string|max:255',
            'price_ht' => 'required|numeric|min:0',
        ];

        // Conditional validation based on mode
        if ($request->mode === 'affretement') {
            $rules['pallet_count'] = 'required|integer|min:1|max:33';
            $rules['max_kg'] = 'nullable|numeric|min:0';
        } elseif ($request->mode === 'messagerie_plus') {
            $rules['min_kg'] = 'required|numeric|min:0';
            $rules['max_kg'] = 'required|numeric|gt:min_kg';
            $rules['pricing_unit'] = 'required|in:FORFAIT,PER_100KG';
        } elseif ($request->mode === 'pack30') {
            $rules['max_kg'] = 'required|numeric|min:0';
        }

        $validated = $request->validate($rules);

        $rate = TransportRate::create($validated);

        return response()->json($rate, 201);
    }

    public function show(TransportRate $transport)
    {
        return response()->json($transport);
    }

    public function update(Request $request, TransportRate $transport)
    {
        $rules = [
            'mode' => 'sometimes|required|in:affretement,messagerie_plus,pack30',
            'year' => 'sometimes|required|integer|min:2000|max:2100',
            'department_code' => 'sometimes|required|string|max:3',
            'price_ht' => 'sometimes|required|numeric|min:0',
        ];

        $mode = $request->mode ?? $transport->mode;

        if ($mode === 'affretement') {
            $rules['pallet_count'] = 'sometimes|required|integer|min:1|max:33';
            $rules['max_kg'] = 'nullable|numeric|min:0';
        } elseif ($mode === 'messagerie_plus') {
            $rules['min_kg'] = 'sometimes|required|numeric|min:0';
            $rules['max_kg'] = 'sometimes|required|numeric';
            $rules['pricing_unit'] = 'sometimes|required|in:FORFAIT,PER_100KG';
        } elseif ($mode === 'pack30') {
            $rules['max_kg'] = 'sometimes|required|numeric|min:0';
        }

        $validated = $request->validate($rules);

        $transport->update($validated);

        return response()->json($transport);
    }

    public function destroy(TransportRate $transport)
    {
        $transport->delete();
        return response()->json(null, 204);
    }
}

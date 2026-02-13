<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PrintType;
use Illuminate\Http\Request;

class PrintTypeController extends Controller
{
    public function index()
    {
        $printTypes = PrintType::orderBy('name')->get();
        return response()->json($printTypes);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|max:255',
            'specification' => 'nullable|string',
            'price_per_m2' => 'nullable|numeric|min:0',
            'recto_verso_type' => 'nullable|string',
        ]);

        $printType = PrintType::create([
            'name' => $request->name,
            'specification' => $request->specification,
            'mode_prod' => $request->has('mode_prod'),
            'recto' => $request->has('recto'),
            'verso' => $request->has('verso'),
            'recto_verso_type' => $request->verso ? $request->recto_verso_type : null,
            'price_per_m2' => $request->price_per_m2,
        ]);

        return response()->json($printType, 201);
    }

    public function show(PrintType $printType)
    {
        return response()->json($printType);
    }

    public function update(Request $request, PrintType $printType)
    {
        $validated = $request->validate([
            'name' => 'required|max:255',
            'specification' => 'nullable|string',
            'price_per_m2' => 'nullable|numeric|min:0',
            'recto_verso_type' => 'nullable|string',
        ]);

        $printType->update([
            'name' => $request->name,
            'specification' => $request->specification,
            'mode_prod' => $request->has('mode_prod'),
            'recto' => $request->has('recto'),
            'verso' => $request->has('verso'),
            'recto_verso_type' => $request->verso ? $request->recto_verso_type : null,
            'price_per_m2' => $request->price_per_m2,
        ]);

        return response()->json($printType);
    }

    public function destroy(PrintType $printType)
    {
        $printType->delete();
        return response()->json(null, 204);
    }
}

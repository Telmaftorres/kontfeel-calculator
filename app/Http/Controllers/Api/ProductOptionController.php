<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ProductOption;
use Illuminate\Http\Request;

class ProductOptionController extends Controller
{
    public function index()
    {
        $options = ProductOption::orderBy('order')->get();
        return response()->json($options);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|max:255',
            'type' => 'required|in:select,text,checkbox,number',
            'values' => 'nullable|string', // JSON or comma-separated, handled by frontend/model
            'default_value' => 'nullable|string',
            'is_required' => 'boolean',
            'order' => 'integer',
            'applicable_categories' => 'nullable|array',
        ]);

        $option = ProductOption::create($validated);

        return response()->json($option, 201);
    }

    public function show(ProductOption $productOption)
    {
        return response()->json($productOption);
    }

    public function update(Request $request, ProductOption $productOption)
    {
        $validated = $request->validate([
            'name' => 'required|max:255',
            'type' => 'required|in:select,text,checkbox,number',
            'values' => 'nullable|string',
            'default_value' => 'nullable|string',
            'is_required' => 'boolean',
            'order' => 'integer',
            'applicable_categories' => 'nullable|array',
        ]);

        $productOption->update($validated);

        return response()->json($productOption);
    }

    public function destroy(ProductOption $productOption)
    {
        $productOption->delete();
        return response()->json(null, 204);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::with('productTemplates')->orderBy('name')->get();
        return response()->json([
            'data' => $categories
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|max:255',
            'product_ids' => 'array',
            'product_ids.*' => 'exists:product_templates,id'
        ]);
        
        $category = Category::create($request->only('name', 'description'));

        if ($request->has('product_ids')) {
            \App\Models\ProductTemplate::whereIn('id', $request->product_ids)->update(['category_id' => $category->id]);
        }
        
        return response()->json([
            'message' => 'Catégorie créée avec succès',
            'data' => $category
        ], 201);
    }

    public function show($id): JsonResponse
    {
        $category = Category::with('productTemplates.material')->findOrFail($id);
        return response()->json([
            'data' => $category
        ]);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $request->validate([
            'name' => 'required|max:255',
            'product_ids' => 'array',
            'product_ids.*' => 'exists:product_templates,id'
        ]);
        
        $category = Category::findOrFail($id);
        $category->update($request->only('name', 'description'));

        if ($request->has('product_ids')) {
            // 1. Unlink products that were in this category but are NOT in the new list
            // This assumes we want to set them to null (unclassified)
            \App\Models\ProductTemplate::where('category_id', $category->id)
                ->whereNotIn('id', $request->product_ids)
                ->update(['category_id' => null]);

            // 2. Link the selected products
            \App\Models\ProductTemplate::whereIn('id', $request->product_ids)
                ->update(['category_id' => $category->id]);
        }
        
        return response()->json([
            'message' => 'Catégorie mise à jour avec succès',
            'data' => $category
        ]);
    }

    public function destroy($id): JsonResponse
    {
        $category = Category::findOrFail($id);
        // Optional: unassign products before deleting? 
        // By default, if relation is SET NULL on delete it happens auto, or restrict.
        // Assuming Laravel default behavior is fine or cascade is handled in DB.
        $category->delete();
        
        return response()->json([
            'message' => 'Catégorie supprimée avec succès'
        ]);
    }
}

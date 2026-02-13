<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductTemplateResource;
use App\Models\ProductTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductTemplateController extends Controller
{
    /**
     * Liste des templates de produits
     * 
     * GET /api/v1/product-templates
     */
    public function index(Request $request): JsonResponse
    {
        $query = ProductTemplate::query()
            ->with(['material', 'category', 'components.component', 'accessories']); // ✅ Eager load relations

        if ($request->boolean('selectable_only')) {
            $query->selectableAsFinalProduct();
        }

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        $templates = $query->orderBy('name')->get();
            
        return response()->json([
            'data' => ProductTemplateResource::collection($templates)
        ]);
    }

    /**
     * Liste des produits simples (pour composants)
     */
    public function simpleIndex(): JsonResponse
    {
        $templates = ProductTemplate::where('type', ProductTemplate::TYPE_SIMPLE)
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => ProductTemplateResource::collection($templates)
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'material_id' => ['required_if:type,simple', 'nullable', 'exists:materials,id'],
            'type' => ['required', \Illuminate\Validation\Rule::in([ProductTemplate::TYPE_SIMPLE, ProductTemplate::TYPE_COMPOSED])],
            'dimension_schema' => ['nullable', \Illuminate\Validation\Rule::in(ProductTemplate::allowedSchemas())],
            'is_component_only' => ['nullable', 'boolean'],
            'requires_custom_dimensions' => ['nullable', 'boolean'],
            'requires_printing' => ['nullable', 'boolean'],
            'cut_time_per_sheet_seconds' => ['nullable', 'integer', 'min:0'],
            'cut_setup_minutes_per_sheet' => ['nullable', 'numeric', 'min:0'],
            'cut_time_note' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'base_price' => ['nullable', 'numeric', 'min:0'],
            'dimension_width' => ['nullable', 'integer'],
            'dimension_height' => ['nullable', 'integer'],
            'dimension_depth' => ['nullable', 'integer'],
            // Component arrays
            'component_ids' => ['nullable', 'array'],
            'component_quantities' => ['nullable', 'array'],
            'component_price_overrides' => ['nullable', 'array'],
            'component_dimension_modes' => ['nullable', 'array'],
            'component_shrink_mms' => ['nullable', 'array'],
            'image' => ['nullable', 'image', 'max:2048'], // Max 2MB
        ]);

        $defaultDimensions = $this->buildDefaultDimensions(
            $validated['dimension_schema'] ?? ProductTemplate::SCHEMA_WH,
            $request
        );

        $template = ProductTemplate::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'category_id' => $validated['category_id'],
            'material_id' => $validated['material_id'] ?? null,
            'description' => $request->input('description'),
            'base_price' => $request->input('base_price'),
            'dimension_schema' => $validated['dimension_schema'] ?? ProductTemplate::SCHEMA_WH,
            'default_dimensions' => $defaultDimensions,
            'is_component_only' => (bool) ($validated['is_component_only'] ?? false),
            'requires_custom_dimensions' => (bool) ($validated['requires_custom_dimensions'] ?? false),
            'requires_printing' => (bool) ($validated['requires_printing'] ?? true),
            'cut_time_per_sheet_seconds' => $request->filled('cut_time_per_sheet_seconds') ? (int) $request->cut_time_per_sheet_seconds : null,
            'cut_setup_minutes_per_sheet' => $request->filled('cut_setup_minutes_per_sheet') ? (float) $request->cut_setup_minutes_per_sheet : null,
            'cut_time_note' => $request->filled('cut_time_note') ? (string) $request->cut_time_note : null,
            'image_path' => $request->file('image') ? $request->file('image')->store('products', 'public') : null,
        ]);

        if ($template->type === ProductTemplate::TYPE_COMPOSED) {
            $this->syncComponentsFromArrays($template, $request);
        }

        return response()->json([
            'message' => 'Produit créé avec succès',
            'data' => new ProductTemplateResource($template)
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id): JsonResponse
    {
        $template = ProductTemplate::with([
            'category',
            'material',
            'templateElements.material',
            'templateElements.printType',
            'accessories',
            'components.component.category',
            'options',
        ])->findOrFail($id);

        return response()->json([
            'data' => new ProductTemplateResource($template)
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id): JsonResponse
    {
        $template = ProductTemplate::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'material_id' => ['required_if:type,simple', 'nullable', 'exists:materials,id'],
            'type' => ['required', \Illuminate\Validation\Rule::in([ProductTemplate::TYPE_SIMPLE, ProductTemplate::TYPE_COMPOSED])],
            'dimension_schema' => ['nullable', \Illuminate\Validation\Rule::in(ProductTemplate::allowedSchemas())],
            'is_component_only' => ['nullable', 'boolean'],
            'requires_custom_dimensions' => ['nullable', 'boolean'],
            'requires_printing' => ['nullable', 'boolean'],
            'cut_time_per_sheet_seconds' => ['nullable', 'integer', 'min:0'],
            'cut_setup_minutes_per_sheet' => ['nullable', 'numeric', 'min:0'],
            'cut_time_note' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'base_price' => ['nullable', 'numeric', 'min:0'],
            'dimension_width' => ['nullable', 'integer'],
            'dimension_height' => ['nullable', 'integer'],
            'dimension_depth' => ['nullable', 'integer'],
            'component_ids' => ['nullable', 'array'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        $defaultDimensions = $this->buildDefaultDimensions(
            $validated['dimension_schema'] ?? ($template->dimension_schema ?? ProductTemplate::SCHEMA_WH),
            $request
        );

        $template->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'category_id' => $validated['category_id'],
            'material_id' => $validated['material_id'] ?? null,
            'description' => $request->input('description'),
            'base_price' => $request->input('base_price'),
            'dimension_schema' => $validated['dimension_schema'] ?? ($template->dimension_schema ?? ProductTemplate::SCHEMA_WH),
            'default_dimensions' => $defaultDimensions,
            'is_component_only' => (bool) ($validated['is_component_only'] ?? false),
            'requires_custom_dimensions' => (bool) ($validated['requires_custom_dimensions'] ?? false),
            'requires_printing' => (bool) ($validated['requires_printing'] ?? true),
            'cut_time_per_sheet_seconds' => $request->filled('cut_time_per_sheet_seconds') ? (int) $request->cut_time_per_sheet_seconds : null,
            'cut_setup_minutes_per_sheet' => $request->filled('cut_setup_minutes_per_sheet') ? (float) $request->cut_setup_minutes_per_sheet : null,
            'cut_time_note' => $request->filled('cut_time_note') ? (string) $request->cut_time_note : null,
        ]);

        if ($request->hasFile('image')) {
            // Delete old image if exists
            if ($template->image_path) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($template->image_path);
            }
            $template->update([
                'image_path' => $request->file('image')->store('products', 'public')
            ]);
        }

        if ($template->type === ProductTemplate::TYPE_COMPOSED && $request->has('component_ids')) {
            \App\Models\ProductComposition::where('product_template_id', $template->id)->delete();
            $this->syncComponentsFromArrays($template, $request);
        }

        return response()->json([
            'message' => 'Produit mis à jour avec succès',
            'data' => new ProductTemplateResource($template)
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id): JsonResponse
    {
        $template = ProductTemplate::findOrFail($id);
        $template->delete();

        return response()->json([
            'message' => 'Produit supprimé avec succès'
        ]);
    }

    /**
     * Helper: Build dimensions array
     */
    private function buildDefaultDimensions(string $schema, Request $request): ?array
    {
        $schema = strtoupper(trim($schema));

        if ($schema === ProductTemplate::SCHEMA_NONE) {
            return null;
        }

        if ($schema === ProductTemplate::SCHEMA_WH) {
            $w = $request->input('dimension_width');
            $h = $request->input('dimension_height');

            if ($w === null && $h === null) return null;

            $dims = [];
            if ($w !== null && $w !== '') $dims['largeur'] = (int) $w;
            if ($h !== null && $h !== '') $dims['hauteur'] = (int) $h;

            return empty($dims) ? null : $dims;
        }

        if ($schema === ProductTemplate::SCHEMA_HWD) {
            $h = $request->input('dimension_height');
            $w = $request->input('dimension_width');
            $d = $request->input('dimension_depth');

            if ($h === null && $w === null && $d === null) return null;

            $dims = [];
            if ($h !== null && $h !== '') $dims['hauteur'] = (int) $h;
            if ($w !== null && $w !== '') $dims['largeur'] = (int) $w;
            if ($d !== null && $d !== '') $dims['profondeur'] = (int) $d;

            return empty($dims) ? null : $dims;
        }

        return null;
    }

    /**
     * Helper: Sync components
     */
    private function syncComponentsFromArrays(ProductTemplate $template, Request $request): void
    {
        $ids = $request->input('component_ids', []);
        $qtys = $request->input('component_quantities', []);
        $overrides = $request->input('component_price_overrides', []);
        $dimensionModes = $request->input('component_dimension_modes', []);
        $shrinkMms = $request->input('component_shrink_mms', []);

        foreach ($ids as $i => $componentId) {
            $componentId = (int) $componentId;

            if ($componentId === (int) $template->id) continue;

            $qty = isset($qtys[$i]) ? (int) $qtys[$i] : 1;
            if ($qty < 1) $qty = 1;

            $override = null;
            if (isset($overrides[$i]) && $overrides[$i] !== '' && $overrides[$i] !== null) {
                $override = (float) $overrides[$i];
                if ($override < 0) $override = 0;
            }

            $dimensionMode = isset($dimensionModes[$i]) ? $dimensionModes[$i] : 'inherit';
            if (!in_array($dimensionMode, ['inherit', 'same', 'shrink'])) {
                $dimensionMode = 'inherit';
            }

            $shrinkMm = null;
            if ($dimensionMode === 'shrink') {
                $shrinkMm = isset($shrinkMms[$i]) ? (int) $shrinkMms[$i] : 10;
                if ($shrinkMm < 0) $shrinkMm = 0;
            }

            $exists = \App\Models\ProductComposition::where('product_template_id', $template->id)
                ->where('component_id', $componentId)
                ->exists();

            if ($exists) continue;

            \App\Models\ProductComposition::create([
                'product_template_id' => $template->id,
                'component_id' => $componentId,
                'quantity' => $qty,
                'price_override' => $override,
                'dimension_mode' => $dimensionMode,
                'shrink_mm' => $shrinkMm,
            ]);
        }
    }
}

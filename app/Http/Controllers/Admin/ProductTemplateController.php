<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Accessory;
use App\Models\Category;
use App\Models\Material;
use App\Models\PrintType;
use App\Models\ProductComposition;
use App\Models\ProductOption;
use App\Models\ProductTemplate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductTemplateController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Index séparés (cahier des charges)
    |--------------------------------------------------------------------------
    */

    public function indexSimple()
    {
        $templates = ProductTemplate::query()
            ->where('type', ProductTemplate::TYPE_SIMPLE)
            ->with(['category', 'material'])
            ->withCount('templateElements')
            ->orderBy('name')
            ->get();

        return view('admin.templates.simple.index', compact('templates'));
    }

    public function indexComposed()
    {
        $templates = ProductTemplate::query()
            ->where('type', ProductTemplate::TYPE_COMPOSED)
            ->with(['category', 'material'])
            ->withCount('components')
            ->orderBy('name')
            ->get();

        return view('admin.templates.composed.index', compact('templates'));
    }

    /**
     * (Optionnel) ancien index générique
     * Si tu gardes une page "templates.index" existante, on la laisse.
     * Sinon tu peux la supprimer et rediriger vers simple.
     */
    public function index()
    {
        // Si tu veux garder l’ancienne page qui mélange tout :
        $templates = ProductTemplate::query()
            ->with(['category', 'material', 'templateElements'])
            ->withCount('templateElements')
            ->orderBy('name')
            ->get();

        return view('admin.templates.index', compact('templates'));

        // Sinon, tu peux faire :
        // return redirect()->route('admin.templates.simple');
    }

    /*
    |--------------------------------------------------------------------------
    | Create / Store
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $categories  = Category::orderBy('name')->get();
        $materials   = Material::orderBy('name')->get();
        $printTypes  = PrintType::orderBy('name')->get();
        $accessories = Accessory::orderBy('name')->get();
        $options     = ProductOption::orderBy('order')->get();

        // ✅ Produits simples disponibles comme composants
        // (on peut inclure is_component_only true/false, ça n’empêche pas d’être composant)
        $simpleProducts = ProductTemplate::query()
            ->where('type', ProductTemplate::TYPE_SIMPLE)
            ->orderBy('name')
            ->get();

        $schemas = ProductTemplate::allowedSchemas();

        return view('admin.templates.create', compact(
            'categories',
            'materials',
            'printTypes',
            'accessories',
            'options',
            'simpleProducts',
            'schemas'
        ));
    }

    public function store(Request $request)
    {
        $validated = $this->validateTemplate($request);

        // Construire default_dimensions selon schema
        $defaultDimensions = $this->buildDefaultDimensions(
            $validated['dimension_schema'] ?? ProductTemplate::SCHEMA_WH,
            $request
        );

        $template = ProductTemplate::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'category_id' => $validated['category_id'],
            'material_id' => $validated['material_id'],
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
        ]);

        // ✅ Composants si kit
        if ($template->type === ProductTemplate::TYPE_COMPOSED) {
            $this->syncComponentsFromArrays($template, $request);
        }

        return redirect()
            ->route('admin.templates.show', $template->id)
            ->with('success', 'Produit créé avec succès !');
    }

    /*
    |--------------------------------------------------------------------------
    | Show
    |--------------------------------------------------------------------------
    */

    public function show($id)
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

        // Liste des produits simples pour la composition
        $simpleProducts = ProductTemplate::query()
            ->where('type', ProductTemplate::TYPE_SIMPLE)
            ->where('id', '!=', $id)
            ->orderBy('name')
            ->get();

        $availableOptions = ProductOption::query()
            ->whereNotIn('id', $template->options->pluck('id'))
            ->orderBy('order')
            ->get();

        $materials   = Material::orderBy('name')->get();
        $printTypes  = PrintType::orderBy('name')->get();
        $accessories = Accessory::orderBy('name')->get();

        $schemas = ProductTemplate::allowedSchemas();

        return view('admin.templates.show', compact(
            'template',
            'materials',
            'printTypes',
            'accessories',
            'simpleProducts',
            'availableOptions',
            'schemas'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Edit / Update
    |--------------------------------------------------------------------------
    */

    public function edit($id)
    {
        $template = ProductTemplate::findOrFail($id);

        $categories  = Category::orderBy('name')->get();
        $materials   = Material::orderBy('name')->get();
        $schemas     = ProductTemplate::allowedSchemas();

        return view('admin.templates.edit', compact('template', 'categories', 'materials', 'schemas'));
    }

    public function update(Request $request, $id)
    {
        $template = ProductTemplate::findOrFail($id);

        $validated = $this->validateTemplate($request, $template->id);

        $defaultDimensions = $this->buildDefaultDimensions(
            $validated['dimension_schema'] ?? ($template->dimension_schema ?? ProductTemplate::SCHEMA_WH),
            $request
        );

        $template->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'category_id' => $validated['category_id'],
            'material_id' => $validated['material_id'],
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
        
        // Important : si on passe un template en composed, on peut vouloir gérer/sync les composants ici.
        // Je te laisse 2 options :
        // - soit tu ne touches pas aux composants dans edit/update (tu les gères dans show + add/remove)
        // - soit tu autorises un update complet depuis le form edit (plus complexe).
        //
        // Ici : on ne sync pas automatiquement pour ne pas écraser ce qui est géré via show().
        // Si tu veux sync quand type=composed ET arrays présents :
        if ($template->type === ProductTemplate::TYPE_COMPOSED && $request->has('component_ids')) {
            // On supprime / recrée proprement
            ProductComposition::where('product_template_id', $template->id)->delete();
            $this->syncComponentsFromArrays($template, $request);
        }

        return redirect()
            ->route('admin.templates.show', $template->id)
            ->with('success', 'Produit mis à jour avec succès !');
    }

    /*
    |--------------------------------------------------------------------------
    | Destroy
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $template = ProductTemplate::findOrFail($id);
        $template->delete();

        return redirect()
            ->route('admin.templates.index')
            ->with('success', 'Produit supprimé avec succès !');
    }

    /*
    |--------------------------------------------------------------------------
    | Components (kits)
    |--------------------------------------------------------------------------
    */

    public function addComponent(Request $request, $id)
    {
        $request->validate([
            'component_id' => ['required', 'exists:product_templates,id', 'different:' . $id],
            'quantity' => ['required', 'integer', 'min:1'],
            'price_override' => ['nullable', 'numeric', 'min:0'],
        
            'dimension_mode' => ['nullable', 'in:inherit,same,shrink'],
            'shrink_mm' => ['nullable', 'integer', 'min:0'],
        ]);
        

        $template = ProductTemplate::findOrFail($id);

        if ($template->type !== ProductTemplate::TYPE_COMPOSED) {
            return back()->with('error', 'Seuls les produits composés peuvent avoir des composants.');
        }

        // Eviter doublon (même composant déjà présent)
        $exists = ProductComposition::where('product_template_id', $id)
            ->where('component_id', $request->component_id)
            ->exists();

        if ($exists) {
            return back()->with('error', 'Ce composant est déjà présent dans ce kit.');
        }

        $dimensionMode = $request->filled('dimension_mode')
        ? $request->input('dimension_mode')
        : 'inherit';
        
        $shrinkMm = null;
        if ($dimensionMode === 'shrink') {
            $shrinkMm = (int) ($request->input('shrink_mm', 10));
            if ($shrinkMm < 0) $shrinkMm = 0;
        }
        
        ProductComposition::create([
            'product_template_id' => $id,
            'component_id'        => (int) $request->component_id,
            'quantity'            => (int) $request->quantity,
            'price_override'      => $request->filled('price_override') ? (float) $request->price_override : null,
            'dimension_mode'      => $dimensionMode,
            'shrink_mm'           => $shrinkMm,
        ]);

        return back()->with('success', 'Composant ajouté avec succès !');
    }

    public function removeComponent($id, $componentId)
    {
        ProductComposition::where('product_template_id', $id)
            ->where('id', $componentId)
            ->delete();

        return back()->with('success', 'Composant retiré avec succès !');
    }

    /*
    |--------------------------------------------------------------------------
    | Options (pivot product_template_options)
    |--------------------------------------------------------------------------
    */

    public function addOption(Request $request, $id)
    {
        $request->validate([
            'product_option_id' => 'required|exists:product_options,id',
            'default_value' => 'nullable|string|max:255',
            'price_modifier' => 'nullable|numeric',
        ]);

        $template = ProductTemplate::with('options')->findOrFail($id);

        if ($template->options->contains($request->product_option_id)) {
            return back()->with('error', 'Cette option est déjà attachée à ce produit.');
        }

        $template->options()->attach($request->product_option_id, [
            'default_value' => $request->default_value,
            'price_modifier' => $request->filled('price_modifier') ? (float) $request->price_modifier : 0,
        ]);

        return back()->with('success', 'Option ajoutée avec succès !');
    }

    public function removeOption($id, $optionId)
    {
        $template = ProductTemplate::findOrFail($id);
        $template->options()->detach($optionId);

        return back()->with('success', 'Option retirée avec succès !');
    }

    /*
    |--------------------------------------------------------------------------
    | Accessories (pivot template_accessories)
    |--------------------------------------------------------------------------
    */

    public function addAccessory(Request $request, $id)
    {
        $request->validate([
            'accessory_id' => 'required|exists:accessories,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $template = ProductTemplate::with('accessories')->findOrFail($id);

        if ($template->accessories->contains($request->accessory_id)) {
            return back()->with('error', 'Cet accessoire est déjà attaché à ce produit.');
        }

        $template->accessories()->attach($request->accessory_id, [
            'quantity' => (int) $request->quantity,
        ]);

        return back()->with('success', 'Accessoire ajouté avec succès !');
    }

    public function removeAccessory($id, $accessoryId)
    {
        $template = ProductTemplate::findOrFail($id);
        $template->accessories()->detach($accessoryId);

        return back()->with('success', 'Accessoire retiré avec succès !');
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers privés
    |--------------------------------------------------------------------------
    */

    private function validateTemplate(Request $request, ?int $templateId = null): array
    {
        return $request->validate([
            'name' => ['required', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'material_id' => ['required_if:type,simple', 'nullable', 'exists:materials,id'],

            'type' => ['required', Rule::in([ProductTemplate::TYPE_SIMPLE, ProductTemplate::TYPE_COMPOSED])],

            // Nouveaux champs cahier des charges
            'dimension_schema' => ['nullable', Rule::in(ProductTemplate::allowedSchemas())],
            'is_component_only' => ['nullable', 'boolean'],
            'requires_custom_dimensions' => ['nullable', 'boolean'],
            'requires_printing' => ['nullable', 'boolean'],

            // Découpe
            'cut_time_per_sheet_seconds' => ['nullable', 'integer', 'min:0'],
            'cut_setup_minutes_per_sheet' => ['nullable', 'numeric', 'min:0'],
            'cut_time_note' => ['nullable', 'string', 'max:255'],
        ]);
    }

    /**
     * Construit default_dimensions selon le schema.
     * On n’impose pas: on pré-remplit seulement.
     *
     * Champs attendus côté form :
     * - WH  : dimension_width, dimension_height
     * - HWD : dimension_height, dimension_width, dimension_depth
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

            if ($w === null && $h === null) {
                return null;
            }

            $dims = [];
            if ($w !== null && $w !== '') $dims['largeur'] = (int) $w;
            if ($h !== null && $h !== '') $dims['hauteur'] = (int) $h;

            return empty($dims) ? null : $dims;
        }

        if ($schema === ProductTemplate::SCHEMA_HWD) {
            $h = $request->input('dimension_height');
            $w = $request->input('dimension_width');
            $d = $request->input('dimension_depth');

            if ($h === null && $w === null && $d === null) {
                return null;
            }

            $dims = [];
            if ($h !== null && $h !== '') $dims['hauteur'] = (int) $h;
            if ($w !== null && $w !== '') $dims['largeur'] = (int) $w;
            if ($d !== null && $d !== '') $dims['profondeur'] = (int) $d;

            return empty($dims) ? null : $dims;
        }

        // Par défaut, on ne met rien si schema inconnu
        return null;
    }

    /**
     * Crée les ProductComposition depuis les arrays du form create/edit.
     * Attendus :
     * - component_ids[]
     * - component_quantities[]
     * - component_price_overrides[] (optionnel)
     */
    private function syncComponentsFromArrays(ProductTemplate $template, Request $request): void
    {
        $ids       = $request->input('component_ids', []);
        $qtys      = $request->input('component_quantities', []);
        $overrides = $request->input('component_price_overrides', []);
        $dimensionModes = $request->input('component_dimension_modes', []);
        $shrinkMms = $request->input('component_shrink_mms', []);

        foreach ($ids as $i => $componentId) {
            $componentId = (int) $componentId;

            // Sécurité : pas de composant = lui-même
            if ($componentId === (int) $template->id) {
                continue;
            }

            $qty = isset($qtys[$i]) ? (int) $qtys[$i] : 1;
            if ($qty < 1) $qty = 1;

            $override = null;
            if (isset($overrides[$i]) && $overrides[$i] !== '' && $overrides[$i] !== null) {
                $override = (float) $overrides[$i];
                if ($override < 0) $override = 0;
            }

            // ✅ Règle dimensionnelle
            $dimensionMode = isset($dimensionModes[$i]) ? $dimensionModes[$i] : 'inherit';
            if (!in_array($dimensionMode, ['inherit', 'same', 'shrink'])) {
                $dimensionMode = 'inherit';
            }

            $shrinkMm = null;
            if ($dimensionMode === 'shrink') {
                $shrinkMm = isset($shrinkMms[$i]) ? (int) $shrinkMms[$i] : 10;
                if ($shrinkMm < 0) $shrinkMm = 0;
            }

            // Eviter doublons
            $exists = ProductComposition::where('product_template_id', $template->id)
                ->where('component_id', $componentId)
                ->exists();

            if ($exists) {
                continue;
            }

            ProductComposition::create([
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

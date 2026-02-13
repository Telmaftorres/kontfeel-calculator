<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Category;
use App\Models\Consumable;
use App\Models\PrintType;
use App\Models\ProductTemplate;
use App\Models\Quote;
use App\Services\QuoteKitExpander;
use App\Services\QuoteService;
use Illuminate\Http\Request;
use App\Http\Requests\Calculator\AddItemRequest;
use App\Http\Requests\Calculator\StorePlatesRequest;

class CalculatorController extends Controller
{
    public function __construct(
        protected QuoteService $quoteService
    ) {}

    public function index()
    {
        // Page d'accueil du calculateur
        return view('calculator.index');
    }

    public function create()
    {
        // ✅ Si on démarre un nouveau devis, réinitialiser la session
        $quoteId = session('quote_id');
        $clearStorage = !$quoteId;

        
        $categories = Category::orderBy('name')->get();
        $allAccessories = Accessory::orderBy('name')->get();
        
        return view('calculator.create', compact('categories', 'allAccessories', 'clearStorage'));
    }

    public function storePlatesStep(StorePlatesRequest $request)
    {
        $data = $request->validated();
        // Pas de logique métier complexe ici, juste session storage pour l'instant
        // Mais idéalement via le service si on voulait persister
        session(['plates_step' => $data]);

        return response()->json(['ok' => true]);
    }

    public function prepress(Request $request)
    {
        return view('calculator.prepress');
    }

    public function calculate(Request $request)
    {
        // 1) Index de l'item à calculer (0 par défaut)
        $i = (int) $request->query('i', 0);

        // 2) Récupérer le devis via le service
        $quote = $this->quoteService->getQuoteFromSession();
        if (!$quote) {
            return redirect()->route('calculator.create');
        }

        // 3) Construire la liste des éléments à calculer via le service
        $calculationItems = $this->quoteService->getCalculationItems($quote);

        // ✅ IMPORTANT : si aucun item, on ne peut pas calculer
        if ($calculationItems->isEmpty()) {
            return redirect()->route('calculator.create')
                ->with('error', 'Aucun élément à calculer.');
        }

        // 4) Sécuriser l'index (évite les bugs si i est trop grand)
        if ($i < 0) $i = 0;
        if ($i >= $calculationItems->count()) $i = 0;

        // 5) Item courant à calculer
        $currentItem = $calculationItems->get($i); // QuoteItem
        $productId = $currentItem->product_template_id;

        // 6) Charger le ProductTemplate correspondant (avec son matériau)
        $product = ProductTemplate::with('material')->findOrFail($productId);

        // 7) Dimensions produit - charger depuis QuoteItem (dimensions personnalisées)
        $productWidth = 0;
        $productHeight = 0;
        $productDepth = 0;

        // Charger les dimensions
        if ($currentItem->dimensions && is_array($currentItem->dimensions)) {
            $productWidth = (int) ($currentItem->dimensions['largeur'] ?? 0);
            $productHeight = (int) ($currentItem->dimensions['hauteur'] ?? 0);
            $productDepth = (int) ($currentItem->dimensions['profondeur'] ?? 0);
        } else {
            // Fallback sur dimensions par défaut
            $productWidth = (int) ($product->getDefaultDimensions()['largeur'] ?? 0);
            $productHeight = (int) ($product->getDefaultDimensions()['hauteur'] ?? 0);
            $productDepth = (int) ($product->getDefaultDimensions()['profondeur'] ?? 0);
        }
        
        // Calculer les dimensions à plat si nécessaire
        $calculator = new \App\Services\FlatDimensionsCalculator();
        $productName = $product->name ?? '';
        
        if ($calculator->requiresFlatCalculation($productName)) {
            $flatDims = $calculator->calculate($productName, [
                'hauteur' => $productHeight,
                'largeur' => $productWidth,
                'profondeur' => $productDepth
            ]);

            // ✅ DEBUG TEMPORAIRE
            \Log::info("Flat dimensions calculation", [
                'product' => $productName,
                'input' => ['h' => $productHeight, 'l' => $productWidth, 'p' => $productDepth],
                'output' => $flatDims
            ]);
            
            // Remplacer par les dimensions à plat
            $productWidth = $flatDims['largeur'];
            $productHeight = $flatDims['hauteur'];
        }

        // 8) Dimensions plaques matière (si matériau manquant => 0)
        $sheetWidth = (int) ($product->material->sheet_width ?? 0);
        $sheetHeight = (int) ($product->material->sheet_height ?? 0);

        // 9) Envoyer à la vue
        return view('calculator.calculate', compact(
            'product',
            'productWidth',
            'productHeight',
            'productDepth',
            'sheetWidth',
            'sheetHeight',
            'i',
            'currentItem'
        ));
    }

    public function getProducts($categoryId)
{
    $products = ProductTemplate::query()
        ->select(['id', 'name', 'type', 'is_component_only', 'requires_custom_dimensions', 'dimension_schema'])
        ->with([
            'accessories:id,name,price',
            // ✅ Charger aussi requires_custom_dimensions + dimension_schema + requires_printing
            'components.component:id,name,type,is_component_only,requires_custom_dimensions,dimension_schema,requires_printing'
        ])
        ->where('category_id', $categoryId)
        // ✅ SUPER IMPORTANT : on ne renvoie QUE les produits finaux
        ->selectableAsFinalProduct()
        ->orderBy('name')
        ->get()
        ->map(function ($p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'type' => $p->type,
                'is_component_only' => (bool) $p->is_component_only,
                'requires_custom_dimensions' => (bool) ($p->requires_custom_dimensions ?? false), // ✅ NOUVEAU
                'dimension_schema' => $p->dimension_schema ?? 'WH', // ✅ NOUVEAU
                'accessories' => $p->accessories->map(fn ($a) => [
                    'id'    => $a->id,
                    'name'  => $a->name,
                    'price' => (float) $a->price,
                    'qty'   => 1,
                ])->values(),
                // ✅ composants uniquement si kit
                'components' => ($p->type === ProductTemplate::TYPE_COMPOSED)
                    ? $p->components
                        ->map(fn ($c) => [
                            'id' => $c->component?->id,
                            'name' => $c->component?->name,
                            'quantity' => (int) ($c->quantity ?? 1),
                            'dimension_mode' => $c->dimension_mode ?? 'inherit',
                            'shrink_mm' => $c->shrink_mm,
                            // ✅ Ajouter requires_custom_dimensions + dimension_schema + requires_printing
                            'requires_custom_dimensions' => (bool) ($c->component?->requires_custom_dimensions ?? false),
                            'dimension_schema' => $c->component?->dimension_schema ?? 'WH',
                            'requires_printing' => (bool) ($c->component?->requires_printing ?? true),
                        ])
                        ->filter(fn ($x) => !empty($x['id']))
                        ->values()
                    : [],
            ];
        });

    return response()->json($products);
}

    public function getProduct($id)
    {
        $product = ProductTemplate::with(['material', 'options'])->findOrFail($id);

        $dimensions = null;
        if ($product->default_dimensions) {
            $w = $product->default_dimensions['largeur'] ?? null;
            $h = $product->default_dimensions['hauteur'] ?? null;
            if ($w && $h) {
                $dimensions = $w . ' × ' . $h . ' mm';
            }
        }

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'material' => $product->material,
            'dimensions' => $dimensions,
            'base_price' => $product->base_price,
            'options' => $product->options->map(fn ($o) => [
                'name'  => $o->name,
                'value' => $o->pivot->default_value ?? $o->default_value,
            ]),
        ]);
    }

    public function printing(Request $request)
    {
        $i = (int) $request->query('i', 0);

        $quote = $this->quoteService->getQuoteFromSession();
        if (!$quote) {
            return redirect()->route('calculator.create');
        }

        $calculationItems = $this->quoteService->getCalculationItems($quote);

        if ($calculationItems->isEmpty()) {
            return redirect()->route('calculator.create');
        }

        // sécurité index
        if ($i < 0) $i = 0;
        if ($i >= $calculationItems->count()) $i = 0;

        $currentItem = $calculationItems->get($i);
        $productId = $currentItem->product_template_id;

        // Charger le produit + matériau
        $product = ProductTemplate::with('material')->findOrFail($productId);

        // Dimensions produit
        $dims = $product->getDefaultDimensions();
        $productWidth  = $dims['largeur'];
        $productHeight = $dims['hauteur'];
        $productDepth  = $dims['profondeur'];

        // Dimensions plaques matière
        $sheetWidth  = (int) ($product->material->sheet_width ?? 0);
        $sheetHeight = (int) ($product->material->sheet_height ?? 0);

        // Types d’impression disponibles
        $printTypes = PrintType::orderBy('name')->get();

        // Étape plaques (session)
        $plates = session('plates_step', []);

        return view('calculator.printing', compact(
            'product',
            'printTypes',
            'plates',
            'productWidth',
            'productHeight',
            'sheetWidth',
            'sheetHeight',
            'i'
        ));
    }

    public function cutting(Request $request)
    {
        $i = (int) $request->query('i', 0);

        $quote = $this->quoteService->getQuoteFromSession();
        if (!$quote) {
            return redirect()->route('calculator.create');
        }

        $calculationItems = $this->quoteService->getCalculationItems($quote);

        if ($calculationItems->isEmpty()) {
            return redirect()->route('calculator.create');
        }

        // sécurité index
        if ($i < 0) $i = 0;
        if ($i >= $calculationItems->count()) $i = 0;

        $currentItem = $calculationItems->get($i);
        $productId = $currentItem->product_template_id;

        // Charger le produit + matériau
        $product = ProductTemplate::with('material')->findOrFail($productId);

        // Dimensions produit
        $dims = $product->getDefaultDimensions();
        $productWidth  = $dims['largeur'];
        $productHeight = $dims['hauteur'];
        $productDepth  = $dims['profondeur'];

        // Dimensions plaques matière
        $sheetWidth  = (int) ($product->material->sheet_width ?? 0);
        $sheetHeight = (int) ($product->material->sheet_height ?? 0);

        // Étape plaques
        $plates = session('plates_step', []);

        return view('calculator.cutting', compact(
            'product',
            'plates',
            'productWidth',
            'productHeight',
            'productDepth',
            'sheetWidth',
            'sheetHeight',
            'i'
        ));
    }

    public function finishing(Request $request)
    {
        $i = (int) $request->query('i', 0);

        $quote = $this->quoteService->getQuoteFromSession();
        if (!$quote) {
            // si pas de devis, on affiche quand même la page vide (ou redirection si tu préfères)
            $product = null;
            return view('calculator.finishing', compact('product'));
        }

        $calculationItems = $this->quoteService->getCalculationItems($quote);

        if ($calculationItems->isEmpty()) {
            $product = null;
            return view('calculator.finishing', compact('product'));
        }

        // sécurité index
        if ($i < 0) $i = 0;
        if ($i >= $calculationItems->count()) $i = 0;

        $currentItem = $calculationItems->get($i);
        $productId = $currentItem->product_template_id;

        $product = ProductTemplate::with(['material', 'accessories'])->findOrFail($productId);

        return view('calculator.finishing', compact('product', 'i'));
    }

    public function summary(Request $request)
    {
        // ✅ Par défaut : on affiche la page, même si on n'a pas de devis en BDD.
        $quote = null;
        $parentItems = collect();

        // ✅ Via le service
        $quote = $this->quoteService->getQuoteFromSession();
        $parentItems = collect();

        if ($quote) {
            $parentItems = $quote->items->whereNull('parent_item_id')->values();
        } else {
             session()->forget('quote_id');
        }

        // ✅ Toujours afficher la recap (ton JS calcule via sessionStorage)
        return view('calculator.summary', compact('quote', 'parentItems'));
    }

    public function getConsumables(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $type = $request->query('type'); // packaging | consumable | null

        $query = Consumable::query()->with('supplier');

        if ($type && in_array($type, ['packaging', 'consumable'], true)) {
            $query->where('type', $type);
        }

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'ILIKE', "%{$q}%")
                    ->orWhere('format', 'ILIKE', "%{$q}%");
            });
        }

        $items = $query->orderBy('name')
            ->limit(25)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'type' => $c->type,
                'name' => $c->name,
                'format' => $c->format,
                'unit_price' => (float) $c->unit_price,
                'supplier' => $c->supplier ? ['id' => $c->supplier->id, 'name' => $c->supplier->name] : null,
            ]);

        return response()->json($items);
    }

    public function addItem(AddItemRequest $request, QuoteKitExpander $expander)
    {
        $data = $request->validated();

        // 1) & 2) Obtenir ou créer le devis
        $quote = $this->quoteService->getOrCreateQuote();

        // 3) Ajouter au devis via le service
        $parentItem = $this->quoteService->addTemplateToQuote($quote, $data);

        // 4) Préparer la liste des items à calculer
        $calculationItems = $this->quoteService->getCalculationItems($quote);

        if ($calculationItems->isEmpty()) {
            // ✅ si appel AJAX (fetch)
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Aucun élément à calculer.'
                ], 422);
            }

            // ✅ sinon form classique
            return redirect()->route('calculator.create')
                ->with('error', 'Aucun élément à calculer.');
        }

        /**
         * ✅ 5) Réponse : TOUJOURS JSON (plus de redirect)
         */
        return response()->json([
            'ok' => true,
            'quote_id' => $quote->id,
            'added_parent_item_id' => $parentItem->id,
            'calculation_count' => $calculationItems->count(),
        ]);
    }


    public function resetQuote(Request $request)
    {
        $this->quoteService->resetQuote();

        // 4) Réponse JSON pour le JS
        return response()->json(['ok' => true]);
    }

    /**
     * ✅ Liste des brouillons (drafts)
     */
    public function getDrafts()
    {
        $drafts = Quote::where('status', 'draft')
            ->withCount('items')
            ->orderBy('last_progress_at', 'desc')
            ->orderBy('updated_at', 'desc')
            ->get()
            ->map(fn($q) => [
                'id' => $q->id,
                'created_at' => $q->created_at,
                'updated_at' => $q->updated_at,
                'last_progress_at' => $q->last_progress_at,
                'current_step' => $q->current_step,
                'items_count' => $q->items_count,
            ]);

        return response()->json($drafts);
    }

    /**
     * ✅ Reprendre un brouillon
     */
    public function resumeDraft(Quote $quote)
    {
        $this->quoteService->resumeDraft($quote);

        return response()->json(['ok' => true]);
    }

    /**
     * ✅ Supprimer un brouillon
     */
    public function deleteDraft(Quote $quote)
    {
        $this->quoteService->deleteDraft($quote);
        return response()->json(['ok' => true]);
    }

    /**
     * ✅ Sauvegarder une étape (appelé par JS)
     */
    public function saveStep(Request $request)
    {
        $quoteId = session('quote_id');
        if (!$quoteId) {
            return response()->json(['ok' => false, 'error' => 'No quote in session'], 400);
        }

        $quote = Quote::find($quoteId);
        if (!$quote) {
            return response()->json(['ok' => false, 'error' => 'Quote not found'], 404);
        }

        $step = $request->input('step'); // 'prepress', 'plates', 'printing', 'cutting', 'finishing'
        $data = $request->input('data');
        $itemIndex = (int) $request->input('item_index', 0);

        $this->quoteService->saveStep($quote, $step, $data, $itemIndex);

        return response()->json(['ok' => true]);
    }

    /**
     * ✅ Récupérer un quote complet (pour chargement depuis BDD)
     */
    public function getQuote(Quote $quote)
    {
        $quote->load([
            'items.template',
            'items.children.template'
        ]);

        return response()->json([
            'id' => $quote->id,
            'status' => $quote->status,
            'current_step' => $quote->current_step,
            'created_at' => $quote->created_at,
            'updated_at' => $quote->updated_at,
            'prepress_data' => $quote->prepress_data,
            'labor_data' => $quote->labor_data,
            'packaging_data' => $quote->packaging_data,
            'consumables_data' => $quote->consumables_data,
            'items' => $quote->items->map(function($item) {
                return [
                    'id' => $item->id,
                    'product_template_id' => $item->product_template_id,
                    'parent_item_id' => $item->parent_item_id,
                    'label' => $item->label,
                    'quantity' => $item->quantity,
                    'dimensions' => $item->dimensions,
                    'plates_data' => $item->plates_data,
                    'print_data' => $item->print_data,
                    'cutting_data' => $item->cutting_data,
                    'accessories' => $item->accessories,
                    'template' => $item->template ? [
                        'id' => $item->template->id,
                        'name' => $item->template->name,
                        'type' => $item->template->type,
                    ] : null,
                    'children' => $item->children->map(function($child) {
                        return [
                            'id' => $child->id,
                            'product_template_id' => $child->product_template_id,
                            'label' => $child->label,
                            'quantity' => $child->quantity,
                            'dimensions' => $child->dimensions,
                            'template' => $child->template ? [
                                'id' => $child->template->id,
                                'name' => $child->template->name,
                                'type' => $child->template->type,
                            ] : null,
                        ];
                    })
                ];
            })
        ]);
    }
    /**
     * Vérifier si un QuoteItem nécessite une impression
     */
    public function getQuoteItemPrintingStatus(Request $request)
    {
        $quoteId = $request->query('quote_id');
        $itemIndex = (int) $request->query('item_index', 0);
        $productId = (int) $request->query('product_id');

        if (!$quoteId) {
            return response()->json(['requires_printing' => true]);
        }

        $quote = Quote::find($quoteId);
        if (!$quote) {
            return response()->json(['requires_printing' => true]);
        }

        $calculationItems = $this->quoteService->getCalculationItems($quote);
        
        if ($itemIndex < 0 || $itemIndex >= $calculationItems->count()) {
            return response()->json(['requires_printing' => true]);
        }

        $currentItem = $calculationItems->get($itemIndex);
        
        if (!$currentItem) {
            return response()->json(['requires_printing' => true]);
        }

        // Retourner le statut requires_printing du QuoteItem
        return response()->json([
            'requires_printing' => (bool) ($currentItem->requires_printing ?? true)
        ]);
    }

    /**
     * Obtenir l'URL de l'étape suivante
     */
    public function getNextCalculationStep(Request $request)
    {
        $quoteId = session('quote_id');
        $currentType = $request->query('current_type'); // 'calculate', 'printing', 'cutting'
        $currentItemIndex = (int) $request->query('current_item_index', 0);
        
        if (!$quoteId) {
            return response()->json(['url' => '/calculator/finishing']);
        }
        
        $quote = Quote::find($quoteId);
        if (!$quote) {
            return response()->json(['url' => '/calculator/finishing']);
        }
        
        $nextStep = $this->quoteService->getNextStep($quote, $currentType, $currentItemIndex);
        
        if (!$nextStep) {
            return response()->json(['url' => '/calculator/finishing']);
        }
        
        if ($nextStep['type'] === 'finishing') {
            return response()->json(['url' => '/calculator/finishing']);
        }
        
        // Construire l'URL
        $url = '/calculator/' . $nextStep['type'] . '?i=' . $nextStep['item_index'] . '&product=' . $nextStep['product_id'];
        
        return response()->json([
            'url' => $url,
            'label' => $nextStep['label'] ?? '',
            'type' => $nextStep['type'],
        ]);
    }
}

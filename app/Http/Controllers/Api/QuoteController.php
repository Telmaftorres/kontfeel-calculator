<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Calculator\AddItemRequest;
use App\Http\Resources\QuoteResource;
use App\Models\Quote;
use App\Services\QuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuoteController extends Controller
{
    public function __construct(
        private QuoteService $quoteService
    ) {}

    /**
     * Liste des devis (brouillons)
     * 
     * GET /api/v1/quotes
     */
    public function index(): JsonResponse
    {
        $quotes = Quote::where('status', 'draft')
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get();
        
        return response()->json([
            'quotes' => QuoteResource::collection($quotes)
        ]);
    }

    /**
     * Créer un nouveau devis
     * 
     * POST /api/v1/quotes
     */
    public function store(Request $request): JsonResponse
    {
        $quote = $this->quoteService->createQuoteStateless();
        
        return response()->json([
            'quote' => new QuoteResource($quote)
        ], 201);
    }

    /**
     * Récupérer un devis
     * 
     * GET /api/v1/quotes/{quote}
     */
    public function show(Quote $quote): JsonResponse
    {
        $quote = $this->quoteService->getQuote($quote->id);
        
        return response()->json([
            'quote' => new QuoteResource($quote)
        ]);
    }

    /**
     * Mettre à jour les données pré-presse
     * 
     * POST /api/v1/quotes/{quote}/prepress
     */
    public function updatePrepress(Request $request, Quote $quote): JsonResponse
    {
        $quote->update($request->only(['prepress_data']));
        
        return response()->json([
            'quote' => new QuoteResource($quote->fresh())
        ]);
    }

    /**
     * Mettre à jour un devis
     * 
     * PUT /api/v1/quotes/{quote}
     */
    public function update(Request $request, Quote $quote): JsonResponse
    {
        $quote->update($request->only([
            'prepress_data',
            'labor_data',
            'packaging_data',
            'consumables_data'
        ]));
        
        return response()->json([
            'quote' => new QuoteResource($quote->fresh())
        ]);
    }

    /**
     * Supprimer un devis
     * 
     * DELETE /api/v1/quotes/{quote}
     */
    public function destroy(Quote $quote): JsonResponse
    {
        $quote->delete();
        
        return response()->json([
            'message' => 'Quote deleted successfully'
        ]);
    }

    /**
     * Ajouter un produit au devis
     * 
     * POST /api/v1/quotes/{quote}/items
     */
    public function addItem(AddItemRequest $request, Quote $quote): JsonResponse
    {
        $parentItem = $this->quoteService->addTemplateToQuote(
            $quote,
            $request->validated()
        );
        
        // Recharger le devis avec toutes les relations
        $quote = $this->quoteService->getQuote($quote->id);
        
        return response()->json([
            'quote' => new QuoteResource($quote),
            'added_item' => $parentItem
        ]);
    }

    /**
     * Supprimer un item du devis
     * 
     * DELETE /api/v1/quotes/{quote}/items/{item}
     */
    public function removeItem(Quote $quote, int $itemId): JsonResponse
    {
        $quote->items()->where('id', $itemId)->delete();
        
        return response()->json([
            'quote' => new QuoteResource($quote->fresh(['items']))
        ]);
    }

    /**
     * Mettre à jour les plaques d'un item
     * 
     * POST /api/v1/quotes/{quote}/plates
     */
    public function updatePlates(Request $request, Quote $quote): JsonResponse
    {
        $itemId = $request->input('item_id');
        $platesData = $request->input('plates_data');
        
        $item = $quote->items()->where('id', $itemId)->first();
        if ($item) {
            $item->update([
                'plates_data' => $platesData,
            ]);
        }
        
        return response()->json([
            'quote' => new QuoteResource($quote->fresh())
        ]);
    }

    /**
     * Mettre à jour l'impression d'un item
     * 
     * POST /api/v1/quotes/{quote}/printing
     */
    public function updatePrinting(Request $request, Quote $quote): JsonResponse
    {
        $itemId = $request->input('item_id');
        $printData = $request->input('print_data');
        
        $item = $quote->items()->where('id', $itemId)->first();
        if ($item) {
            $item->update([
                'print_data' => $printData,
            ]);
        }
        
        return response()->json([
            'quote' => new QuoteResource($quote->fresh())
        ]);
    }

    /**
     * Mettre à jour la découpe d'un item
     * 
     * POST /api/v1/quotes/{quote}/cutting
     */
    public function updateCutting(Request $request, Quote $quote): JsonResponse
    {
        $itemId = $request->input('item_id');
        $cuttingData = $request->input('cutting_data');
        
        $item = $quote->items()->where('id', $itemId)->first();
        if ($item) {
            $item->update([
                'cutting_data' => $cuttingData,
            ]);
        }
        
        return response()->json([
            'quote' => new QuoteResource($quote->fresh())
        ]);
    }

    /**
     * Mettre à jour le façonnage
     * 
     * POST /api/v1/quotes/{quote}/finishing
     */
    public function updateFinishing(Request $request, Quote $quote): JsonResponse
    {
        $quote->update([
            'labor_data' => $request->input('labor_data'),
            'packaging_data' => $request->input('packaging_data'),
            'consumables_data' => $request->input('consumables_data'),
        ]);
        
        return response()->json([
            'quote' => new QuoteResource($quote->fresh())
        ]);
    }
}

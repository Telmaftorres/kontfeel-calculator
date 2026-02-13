<?php

namespace App\Services;

use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\ProductTemplate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;

class QuoteService
{
    public function __construct(
        protected QuoteKitExpander $expander
    ) {}

    /**
     * Récupérer le devis en cours depuis la session
     */
    public function getQuoteFromSession(): ?Quote
    {
        $quoteId = session('quote_id');
        if (!$quoteId) return null;

        return Quote::with(['items.template.material', 'items.children', 'items.parent'])
            ->find($quoteId);
    }

    /**
     * Créer un nouveau devis brouillon et le mettre en session
     * @deprecated Utiliser createQuoteStateless() pour l'API
     */
    public function createQuote(): Quote
    {
        $quote = Quote::create([
            'status' => 'draft',
        ]);
        session(['quote_id' => $quote->id]);
        return $quote;
    }

    /**
     * Créer un nouveau devis (version stateless pour API)
     */
    public function createQuoteStateless(array $data = []): Quote
    {
        return Quote::create([
            'status' => 'draft',
            'current_step' => 'create',
            ...$data
        ]);
    }

    /**
     * Obtenir ou créer le devis en cours
     * @deprecated Utiliser getQuote($id) pour l'API
     */
    public function getOrCreateQuote(): Quote
    {
        $quote = $this->getQuoteFromSession();
        if (!$quote) {
            $quote = $this->createQuote();
        }
        return $quote;
    }

    /**
     * Récupérer un devis avec ses relations (version stateless pour API)
     */
    public function getQuote(int $quoteId): ?Quote
    {
        return Quote::with([
            'items.template.material',
            'items.template.category',
            'items.children.template',
            'items.parent'
        ])->find($quoteId);
    }

    /**
     * Ajouter un template (produit) au devis
     */
    public function addTemplateToQuote(Quote $quote, array $data): QuoteItem
    {
        $template = ProductTemplate::findOrFail($data['product_template_id']);
        
        $dimensions = $data['dimensions'] ?? [];
        $quantity   = (int) ($data['quantity'] ?? 1);
        $customDimensions = $data['custom_dimensions'] ?? [];
        $printingRequirements = $data['printing_requirements'] ?? [];

        $parentItem = $this->expander->addTemplateToQuote(
            $quote, 
            $template, 
            $dimensions, 
            $quantity, 
            $customDimensions, 
            $printingRequirements
        );

        if (isset($data['accessories']) && is_array($data['accessories'])) {
            $parentItem->update([
                'accessories' => $data['accessories']
            ]);
        }
        
        return $parentItem;
    }

    /**
     * Obtenir la liste "plate" des items à calculer (parents + enfants)
     */
    public function getCalculationItems(Quote $quote): Collection
    {
        // Recharger les relations nécessaires pour le calcul
        if (!$quote->relationLoaded('items')) {
            $quote->load(['items.template.material', 'items.children', 'items.parent']);
        }

        $parents = $quote->items->whereNull('parent_item_id')->values();
        $out = collect();

        foreach ($parents as $p) {
            // Kit => on prend les composants (enfants)
            if ($p->children && $p->children->count() > 0) {
                foreach ($p->children as $child) {
                    $out->push($child);
                }
            } else {
                // Simple => on prend le parent lui-même
                $out->push($p);
            }
        }

        return $out->values();
    }

    /**
     * Réinitialiser le devis en cours (suppression + oubli session)
     */
    public function resetQuote(): void
    {
        $quoteId = session('quote_id');
        if ($quoteId) {
            Quote::where('id', $quoteId)->delete();
        }
        session()->forget('quote_id');
    }

    /**
     * Reprendre un brouillon existant
     */
    public function resumeDraft(Quote $quote): void
    {
        session(['quote_id' => $quote->id]);
    }

    /**
     * Supprimer un brouillon
     */
    public function deleteDraft(Quote $quote): void
    {
        $quote->delete();
        // Si c'était le devis en cours, on nettoie la session
        if (session('quote_id') == $quote->id) {
            session()->forget('quote_id');
        }
    }

    /**
     * Sauvegarder les données d'une étape
     */
    public function saveStep(Quote $quote, string $step, array $data, int $itemIndex = 0): void
    {
        switch ($step) {
            case 'prepress':
                $quote->update([
                    'prepress_data' => $data,
                    'current_step' => Quote::STEP_PREPRESS,
                    'last_progress_at' => now(),
                ]);
                break;

            case 'plates':
                $items = $quote->items;
                if (isset($items[$itemIndex])) {
                    $items[$itemIndex]->update([
                        'plates_data' => $data,
                    ]);
                }
                $quote->updateProgress(Quote::STEP_CALCULATE);
                break;

            case 'printing':
                $items = $quote->items;
                if (isset($items[$itemIndex])) {
                    $items[$itemIndex]->update([
                        'print_data' => $data,
                    ]);
                }
                $quote->updateProgress(Quote::STEP_PRINTING);
                break;

            case 'cutting':
                $items = $quote->items;
                if (isset($items[$itemIndex])) {
                    $items[$itemIndex]->update([
                        'cutting_data' => $data,
                    ]);
                }
                $quote->updateProgress(Quote::STEP_CUTTING);
                break;

            case 'finishing':
                $quote->update([
                    'labor_data' => $data['labor'] ?? null,
                    'packaging_data' => $data['packaging'] ?? null,
                    'consumables_data' => $data['consumables'] ?? null,
                    'current_step' => Quote::STEP_FINISHING,
                    'last_progress_at' => now(),
                ]);
                break;
        }
    }

    /**
     * Obtenir la liste ordonnée de tous les calculs à effectuer
     */
    public function getCalculationSteps(Quote $quote): array
    {
        $steps = [];
        $calculationItems = $this->getCalculationItems($quote);
        
        foreach ($calculationItems as $index => $item) {
            // Étape 1 : Calcul des plaques
            $steps[] = [
                'type' => 'calculate',
                'item_index' => $index,
                'product_id' => $item->product_template_id,
                'label' => $item->label,
            ];
            
            // Étape 2 : Impression (si nécessaire)
            if ($item->requires_printing ?? true) {
                $steps[] = [
                    'type' => 'printing',
                    'item_index' => $index,
                    'product_id' => $item->product_template_id,
                    'label' => $item->label,
                ];
            }
            
            // Étape 3 : Découpe
            $steps[] = [
                'type' => 'cutting',
                'item_index' => $index,
                'product_id' => $item->product_template_id,
                'label' => $item->label,
            ];
        }
        
        return $steps;
    }

    /**
     * Trouver l'étape suivante après une étape donnée
     */
    public function getNextStep(Quote $quote, string $currentType, int $currentItemIndex): ?array
    {
        $steps = $this->getCalculationSteps($quote);
        
        // Trouver l'index de l'étape actuelle
        $currentStepIndex = null;
        foreach ($steps as $i => $step) {
            if ($step['type'] === $currentType && $step['item_index'] === $currentItemIndex) {
                $currentStepIndex = $i;
                break;
            }
        }
        
        if ($currentStepIndex === null) {
            return null;
        }
        
        // Retourner l'étape suivante
        if (isset($steps[$currentStepIndex + 1])) {
            return $steps[$currentStepIndex + 1];
        }
        
        // Plus d'étapes → aller au façonnage
        return ['type' => 'finishing'];
    }
}

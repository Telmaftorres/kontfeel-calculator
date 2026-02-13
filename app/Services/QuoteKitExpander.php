<?php

namespace App\Services;

use App\Models\ProductTemplate;
use App\Models\Quote;
use App\Models\QuoteItem;
use App\Models\ProductComposition;
use RuntimeException;

class QuoteKitExpander
{
    public function addTemplateToQuote(Quote $quote, ProductTemplate $template, array $dimensions, int $quantity = 1, array $customDimensions = [], array $printingRequirements = []): QuoteItem {        $quantity = max(1, (int) $quantity);
        $dimensions = $this->normalizeDimensions($dimensions);

        $parent = QuoteItem::create([
            'quote_id' => $quote->id,
            'product_template_id' => $template->id,
            'parent_item_id' => null,
            'label' => $template->name,
            'quantity' => $quantity,
            'dimension_schema' => $template->dimension_schema ?? ProductTemplate::SCHEMA_WH,
            'dimensions' => $dimensions,
            'is_technical_component' => false,
        ]);

        if ($template->type === ProductTemplate::TYPE_SIMPLE) {
            return $parent;
        }

        $template->loadMissing(['components.component']);

        foreach ($template->components as $composition) {
            $componentTemplate = $composition->component;
            if (!$componentTemplate) {
                continue;
            }

            // ✅ NOUVEAU : Multiplier par la quantité du kit parent
            $componentQty = max(1, (int) ($composition->quantity ?? 1)) * $quantity;

            // ✅ NOUVEAU : Vérifier si ce composant a des dimensions personnalisées
            $componentId = $componentTemplate->id;
            $hasCustomDimensions = isset($customDimensions[$componentId]) && !empty($customDimensions[$componentId]);

            if ($hasCustomDimensions) {
                // Utiliser les dimensions personnalisées
                $componentDimensions = $this->normalizeDimensions($customDimensions[$componentId]);
            } else {
                // Calculer les dimensions selon les règles (inherit/same/shrink)
                $componentDimensions = $this->resolveComponentDimensions(
                    parentTemplate: $template,
                    composition: $composition,
                    parentDimensions: $dimensions,
                    customDimensions: $customDimensions
                );
            }

            // ✅ NOUVEAU : Déterminer si impression requise pour ce composant
            $requiresPrinting = true; // Par défaut
            
            if (isset($printingRequirements[$componentId])) {
                // Si l'utilisateur a choisi dans la popup
                $requiresPrinting = (bool) $printingRequirements[$componentId];
            } else {
                // Sinon, utiliser la valeur par défaut du template
                $requiresPrinting = (bool) ($componentTemplate->requires_printing ?? true);
            }

            QuoteItem::create([
                'quote_id' => $quote->id,
                'product_template_id' => $componentTemplate->id,
                'parent_item_id' => $parent->id,
                'label' => $componentTemplate->name,
                'quantity' => $componentQty,
                'dimension_schema' => $componentTemplate->dimension_schema
                    ?? ($template->dimension_schema ?? ProductTemplate::SCHEMA_WH),
                'dimensions' => $componentDimensions,
                'is_technical_component' => true,
                'requires_printing' => $requiresPrinting,
            ]);
        }

        return $parent;
    }

    private function resolveComponentDimensions(ProductTemplate $parentTemplate, ProductComposition $composition, array $parentDimensions, array $customDimensions = []): array
    {
        $mode = $composition->dimension_mode ?: 'inherit';

        if ($mode === 'same' || $mode === 'inherit') {
            return $parentDimensions;
        }

        if ($mode === 'shrink') {
            // ✅ NOUVEAU : Si le parent a des dimensions personnalisées, les utiliser
            $componentTemplate = $composition->component;
            $parentComponentId = null;

            // Trouver le composant parent (celui qui a requires_custom_dimensions = true)
            foreach ($parentTemplate->components as $comp) {
                if ($comp->component && $comp->component->requires_custom_dimensions) {
                    $parentComponentId = $comp->component->id;
                    break;
                }
            }

            // Si on a trouvé le parent avec dimensions personnalisées
            if ($parentComponentId && isset($customDimensions[$parentComponentId])) {
                $baseDimensions = $this->normalizeDimensions($customDimensions[$parentComponentId]);
            } else {
                // Sinon utiliser les dimensions du parent template
                $baseDimensions = $parentDimensions;
            }

            $reduction = (int) ($composition->shrink_mm ?? config('kontfeel.kits.crossbars_reduction_mm', 10));
            return $this->reduceEachDimensionMm($baseDimensions, $reduction);
        }

        // fallback
        return $parentDimensions;
    }

    private function reduceEachDimensionMm(array $dims, int $reduction): array
    {
        if ($reduction < 0) $reduction = 0;

        foreach (['hauteur', 'largeur', 'profondeur'] as $k) {
            if (!array_key_exists($k, $dims)) continue;

            $v = (int) $dims[$k];
            if ($v <= $reduction) {
                throw new RuntimeException("Dimension '$k' invalide (<= {$reduction}mm) : réduction impossible.");
            }
            $dims[$k] = $v - $reduction;
        }

        return $dims;
}

    private function normalizeDimensions(array $dimensions): array
    {
        $out = [];
        foreach (['hauteur', 'largeur', 'profondeur'] as $k) {
            if (isset($dimensions[$k]) && $dimensions[$k] !== '') {
                $out[$k] = (int) $dimensions[$k];
            }
        }
        return $out;
    }
}


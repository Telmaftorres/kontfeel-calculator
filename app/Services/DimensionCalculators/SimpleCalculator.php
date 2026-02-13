<?php

namespace App\Services\DimensionCalculators;

use App\Contracts\DimensionCalculatorInterface;

/**
 * Calculateur par défaut pour les produits simples
 * 
 * Retourne les dimensions telles quelles (pas de transformation)
 */
class SimpleCalculator implements DimensionCalculatorInterface
{
    /**
     * {@inheritDoc}
     */
    public function calculate(array $dimensions): array
    {
        return [
            'hauteur' => $dimensions['hauteur'] ?? 0,
            'largeur' => $dimensions['largeur'] ?? 0,
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function supports(string $productName): bool
    {
        // Le calculateur simple supporte tous les produits (fallback)
        return true;
    }
}

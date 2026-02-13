<?php

namespace App\Services\DimensionCalculators;

use App\Contracts\DimensionCalculatorInterface;

/**
 * Calculateur de dimensions à plat pour les croisillons
 * 
 * Pour les croisillons, on prend H × (L×2)
 * Car un croisillon complet = 2 demi-croisillons collés
 * Exemple : 570×310×390 façonné → 314×950 à plat (314 × 475×2)
 */
class CroisillonsCalculator implements DimensionCalculatorInterface
{
    /**
     * {@inheritDoc}
     */
    public function calculate(array $dimensions): array
    {
        $h = $dimensions['hauteur'] ?? 0;
        $l = $dimensions['largeur'] ?? 0;
        
        // Les croisillons : hauteur inchangée, largeur doublée
        return [
            'hauteur' => max(0, (int) round($h)),
            'largeur' => max(0, (int) round($l * 2)), // ✅ DOUBLÉ
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function supports(string $productName): bool
    {
        $productName = strtolower($productName);
        return str_contains($productName, 'croisillon');
    }
}

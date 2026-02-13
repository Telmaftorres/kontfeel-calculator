<?php

namespace App\Services\DimensionCalculators;

use App\Contracts\DimensionCalculatorInterface;

/**
 * Calculateur de dimensions à plat pour les ceintures de podium
 * 
 * Utilise des formules empiriques basées sur des mesures réelles :
 * - Podium 1 (320×580×400) → 1843×1192 à plat
 * - Podium 2 (660×420×400) → 2208×1392 à plat
 * 
 * Marge d'erreur : ±2-8%
 */
class CeintureCalculator implements DimensionCalculatorInterface
{
    /**
     * {@inheritDoc}
     */
    public function calculate(array $dimensions): array
    {
        $h = $dimensions['hauteur'] ?? 0;
        $l = $dimensions['largeur'] ?? 0;
        $p = $dimensions['profondeur'] ?? 0;
        
        // Formule hauteur à plat (axe vertical du tracé)
        // Hauteur_plat = 3×H + 2×L - 280
        $flatHeight = (3 * $h) + (2 * $l) - 280;
        
        // Formule largeur à plat (axe horizontal du tracé)
        // Largeur_plat = 2×H + L
        $flatWidth = (2 * $h) + $l;
        
        return [
            'hauteur' => max(0, (int) round($flatHeight)),
            'largeur' => max(0, (int) round($flatWidth)),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function supports(string $productName): bool
    {
        $productName = strtolower($productName);
        return str_contains($productName, 'ceinture');
    }
}

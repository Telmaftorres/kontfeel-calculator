<?php

namespace App\Services;

use App\Contracts\DimensionCalculatorInterface;
use App\Services\DimensionCalculators\CeintureCalculator;
use App\Services\DimensionCalculators\CroisillonsCalculator;
use App\Services\DimensionCalculators\SimpleCalculator;

/**
 * Factory pour créer le bon calculateur de dimensions selon le produit
 * 
 * Cette classe choisit automatiquement le calculateur approprié
 * en fonction du nom du produit.
 */
class DimensionCalculatorFactory
{
    /**
     * Liste des calculateurs disponibles (ordre de priorité)
     */
    private array $calculators;

    public function __construct()
    {
        // ⚠️ L'ordre est important : du plus spécifique au plus général
        $this->calculators = [
            new CeintureCalculator(),
            new CroisillonsCalculator(),
            new SimpleCalculator(), // Toujours en dernier (fallback)
        ];
    }

    /**
     * Créer le calculateur approprié pour un produit
     * 
     * @param string $productName Nom du produit
     * @return DimensionCalculatorInterface
     */
    public function create(string $productName): DimensionCalculatorInterface
    {
        foreach ($this->calculators as $calculator) {
            if ($calculator->supports($productName)) {
                return $calculator;
            }
        }

        // Ne devrait jamais arriver car SimpleCalculator supporte tout
        return new SimpleCalculator();
    }
}

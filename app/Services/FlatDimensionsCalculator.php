<?php

namespace App\Services;

/**
 * Service pour calculer les dimensions à plat des produits
 * 
 * Utilise le Pattern Strategy via DimensionCalculatorFactory
 * pour déléguer les calculs aux calculateurs spécialisés.
 */
class FlatDimensionsCalculator
{
    private DimensionCalculatorFactory $factory;

    public function __construct()
    {
        $this->factory = new DimensionCalculatorFactory();
    }

    /**
     * Calculer les dimensions à plat d'un produit selon son type
     * 
     * @param string $productName Nom du produit
     * @param array $dimensions Dimensions façonnées ['hauteur' => int, 'largeur' => int, 'profondeur' => int]
     * @return array Dimensions à plat ['hauteur' => int, 'largeur' => int]
     */
    public function calculate(string $productName, array $dimensions): array
    {
        // ✅ Utilisation du Factory Pattern
        $calculator = $this->factory->create($productName);
        return $calculator->calculate($dimensions);
    }

    /**
     * Vérifier si un produit nécessite un calcul de dimensions à plat
     * 
     * @param string $productName Nom du produit
     * @return bool
     */
    public function requiresFlatCalculation(string $productName): bool
    {
        // Tous les produits sauf les simples nécessitent un calcul
        $calculator = $this->factory->create($productName);
        
        // Si c'est le SimpleCalculator, pas besoin de calcul spécial
        return !($calculator instanceof DimensionCalculators\SimpleCalculator);
    }
}

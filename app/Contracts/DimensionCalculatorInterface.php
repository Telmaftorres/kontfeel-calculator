<?php

namespace App\Contracts;

/**
 * Interface pour les calculateurs de dimensions à plat
 * 
 * Chaque type de produit (ceinture, croisillons, simple) aura son propre calculateur
 * qui implémente cette interface.
 */
interface DimensionCalculatorInterface
{
    /**
     * Calculer les dimensions à plat d'un produit
     * 
     * @param array $dimensions Dimensions façonnées ['hauteur' => int, 'largeur' => int, 'profondeur' => int]
     * @return array Dimensions à plat ['hauteur' => int, 'largeur' => int]
     */
    public function calculate(array $dimensions): array;

    /**
     * Vérifier si ce calculateur peut gérer ce type de produit
     * 
     * @param string $productName Nom du produit
     * @return bool
     */
    public function supports(string $productName): bool;
}

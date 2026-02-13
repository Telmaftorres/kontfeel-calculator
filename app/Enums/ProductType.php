<?php

namespace App\Enums;

/**
 * Enum pour les types de produits
 * 
 * Remplace les constantes TYPE_SIMPLE et TYPE_COMPOSED
 * pour une meilleure sécurité des types.
 */
enum ProductType: string
{
    case SIMPLE = 'simple';
    case COMPOSED = 'composed';

    /**
     * Obtenir tous les types disponibles
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Obtenir le label lisible
     */
    public function label(): string
    {
        return match($this) {
            self::SIMPLE => 'Produit simple',
            self::COMPOSED => 'Kit (composé)',
        };
    }
}

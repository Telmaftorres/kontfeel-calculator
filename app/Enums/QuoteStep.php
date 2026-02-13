<?php

namespace App\Enums;

/**
 * Enum pour les étapes du parcours de devis
 * 
 * Remplace les constantes STEP_* dans le modèle Quote.
 */
enum QuoteStep: string
{
    case CREATE = 'create';
    case PREPRESS = 'prepress';
    case CALCULATE = 'calculate';
    case PRINTING = 'printing';
    case CUTTING = 'cutting';
    case FINISHING = 'finishing';
    case SUMMARY = 'summary';

    /**
     * Obtenir tous les steps disponibles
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
            self::CREATE => 'Création',
            self::PREPRESS => 'Étude technique',
            self::CALCULATE => 'Calcul des plaques',
            self::PRINTING => 'Impression',
            self::CUTTING => 'Découpe',
            self::FINISHING => 'Façonnage',
            self::SUMMARY => 'Récapitulatif',
        };
    }

    /**
     * Obtenir l'URL de reprise pour cette étape
     */
    public function getResumeUrl(): string
    {
        return match($this) {
            self::PREPRESS => route('calculator.prepress'),
            self::CALCULATE => route('calculator.calculate', ['i' => 0]),
            self::PRINTING => route('calculator.printing', ['i' => 0]),
            self::CUTTING => route('calculator.cutting', ['i' => 0]),
            self::FINISHING => route('calculator.finishing'),
            self::SUMMARY => route('calculator.summary'),
            default => route('calculator.create'),
        };
    }
}

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Paramètres métier Kontfeel - Calculateur de devis PLV
    |--------------------------------------------------------------------------
    | Ce fichier centralise toutes les règles métier modifiables
    | sans toucher au code (pourcentage, coefficients, règles kits, etc.)
    */

    /*
    |--------------------------------------------------------------------------
    | Impression
    |--------------------------------------------------------------------------
    */

    // Majoration pour l'option "Applat" (impression 1 couleur)
    // Exemple : 5 = +5%
    'printing' => [
        'applat_markup_percent' => 5,
    ],

    /*
    |--------------------------------------------------------------------------
    | Kits / Produits composés (ex: Podium)
    |--------------------------------------------------------------------------
    */

    'kits' => [

        // Règle des croisillons : réduction en mm sur chaque dimension
        'crossbars_reduction_mm' => 10,

        // (optionnel) nom des composants standards pour le Podium
        // ⚠️ utile tant que tu n’as pas de slug en BDD
        'podium' => [
            'belt_name' => 'ceinture',       // nom du template Ceinture
            'crossbars_name' => 'croisillons', // nom du template Croisillons
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Coûts humains (prestations)
    |--------------------------------------------------------------------------
    | Tu pourras les utiliser plus tard dans ton calculateur
    */

    'human_costs' => [

        // coût horaire standard (€/h)
        'hourly_rate' => 30,

        // temps par défaut (en heures)
        'default_times' => [
            'technical_study' => 1, // étude technique
            'pao' => 1,             // PAO
            'bat' => 1,             // BAT
            'project_management' => 1,
        ],
    ],

];

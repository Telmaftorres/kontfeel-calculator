<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransportRate extends Model
{
    protected $fillable = [
        'mode',
        'year',
        'department_code',
        'department_name',
        'pallet_count',
        'min_kg',
        'max_kg',
        'price_ht',
        'pricing_unit', // FORFAIT | PER_100KG
    ];

    protected $casts = [
        'year' => 'integer',
        'pallet_count' => 'integer',

        // ⚖️ poids : on garde en décimal pour être clean (ex 350.5 kg)
        'min_kg' => 'decimal:2',
        'max_kg' => 'decimal:2',

        // 💰 prix
        'price_ht' => 'decimal:4',
    ];

    /*
    |--------------------------------------------------------------------------
    | Helpers métier (facultatif mais très utile)
    |--------------------------------------------------------------------------
    */

    /**
     * Indique si le tarif est au forfait
     */
    public function isForfait(): bool
    {
        return ($this->pricing_unit ?? 'FORFAIT') === 'FORFAIT';
    }

    /**
     * Indique si le tarif est au prix par 100kg
     */
    public function isPer100Kg(): bool
    {
        return ($this->pricing_unit ?? 'FORFAIT') === 'PER_100KG';
    }

    /**
     * Calcule le coût HT pour un poids donné (utile plus tard dans le calculateur)
     */
    public function computeCost(float $weightKg): float
    {
        if ($this->isPer100Kg()) {
            return round($this->price_ht * ($weightKg / 100), 2);
        }

        return round($this->price_ht, 2);
    }
}

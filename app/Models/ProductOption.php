<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductOption extends Model
{
    protected $fillable = [
        'name', 'type', 'values', 'default_value', 'is_required', 'order', 'applicable_categories'
    ];
    
    protected $casts = [
        'is_required' => 'boolean',
        'applicable_categories' => 'array',
    ];
    
    /**
     * Retourne les valeurs possibles sous forme de tableau
     */
    public function getValuesArray()
    {
        if (!$this->values) {
            return [];
        }
        
        return array_map('trim', explode('|', $this->values));
    }
    
    /**
     * Vérifie si cette option s'applique à une catégorie donnée
     */
    public function appliesTo($categoryId)
    {
        // Si applicable_categories est null ou vide, l'option s'applique à toutes les catégories
        if (!$this->applicable_categories || empty($this->applicable_categories)) {
            return true;
        }
        
        return in_array($categoryId, $this->applicable_categories);
    }
    
    public function productTemplates()
    {
        return $this->belongsToMany(ProductTemplate::class, 'product_template_options')
            ->withPivot('default_value', 'price_modifier')
            ->withTimestamps();
    }
}
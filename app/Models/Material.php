<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $fillable = [
        'name', 'specification', 'price_per_unit', 'unit',
        'sheet_width', 'sheet_height', 'sheet_price', 'double_printing', 'weight_g_m2',
    ];
    
    protected $casts = [
        'price_per_unit' => 'decimal:2',
        'sheet_price' => 'decimal:2',
        'sheet_width' => 'integer',
        'sheet_height' => 'integer',
        'double_printing' => 'boolean',
    ];
    
    public function suppliers()
    {
        return $this->belongsToMany(Supplier::class);
    }
    
    /**
     * Surface d'une feuille en m²
     */
    public function getSheetSurfaceAttribute()
    {
        if (!$this->sheet_width || !$this->sheet_height) {
            return null;
        }
        
        return ($this->sheet_width * $this->sheet_height) / 1000000;
    }
}

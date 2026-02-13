<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuoteItem extends Model
{
    protected $fillable = [
        'quote_id',
        'parent_item_id',
        'product_template_id',
        'label',
        'quantity',
        'dimension_schema',
        'dimensions',
        'is_technical_component',
        'requires_printing', 

        // Données de calcul
        'plates_data',
        'print_data',
        'cutting_data',
        'accessories',
    ];

    protected $casts = [
        'dimensions' => 'array',
        'plates_data' => 'array',
        'print_data' => 'array',
        'cutting_data' => 'array',
        'accessories' => 'array',
        'is_technical_component' => 'boolean',
        'requires_printing' => 'boolean', 
    ];

    public function quote()
    {
        return $this->belongsTo(Quote::class);
    }

    public function template()
    {
        return $this->belongsTo(ProductTemplate::class, 'product_template_id');
    }

    public function parent()
    {
        return $this->belongsTo(QuoteItem::class, 'parent_item_id');
    }

    public function children()
    {
        return $this->hasMany(QuoteItem::class, 'parent_item_id');
    }
}

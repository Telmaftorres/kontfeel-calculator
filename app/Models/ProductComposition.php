<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductComposition extends Model
{
    protected $table = 'product_compositions';

    protected $fillable = [
        'product_template_id',
        'component_id',
        'quantity',
        'price_override',

        // ✅ règle dimensionnelle
        'dimension_mode',
        'shrink_mm',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'price_override' => 'decimal:2',
        'shrink_mm' => 'integer',
    ];

    public function kit()
    {
        return $this->belongsTo(ProductTemplate::class, 'product_template_id');
    }

    public function component()
    {
        return $this->belongsTo(ProductTemplate::class, 'component_id');
    }

    public function unitPrice(): float
    {
        $override = $this->price_override !== null ? (float) $this->price_override : null;
        $base = (float) ($this->component?->base_price ?? 0);

        return $override ?? $base;
    }

    public function lineTotal(): float
    {
        return $this->unitPrice() * (int) ($this->quantity ?? 1);
    }
}



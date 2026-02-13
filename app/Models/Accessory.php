<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Accessory extends Model
{
    protected $fillable = [
        'name', 'description', 'price', 'supplier_id', 'weight_g',
    ];
    
    protected $casts = [
        'price' => 'decimal:2',
    ];
    
    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
}
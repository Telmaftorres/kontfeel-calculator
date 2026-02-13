<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consumable extends Model
{
    protected $fillable = [
        'name',
        'type',
        'format',
        'unit_price',
        'weight_g',  
        'supplier_id',
    ];
    

    protected $casts = [
        'unit_price' => 'decimal:4',
        'weight_g' => 'integer', 
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

}

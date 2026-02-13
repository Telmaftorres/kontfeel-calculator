<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintType extends Model
{
    protected $fillable = [
        'name', 
        'specification', 
        'mode_prod', 
        'recto', 
        'verso', 
        'recto_verso_type',
        'price_per_m2'
    ];
    
    protected $casts = [
        'mode_prod' => 'boolean',
        'recto' => 'boolean',
        'verso' => 'boolean',
        'price_per_m2' => 'decimal:2',
    ];
}
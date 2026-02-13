<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';
    
    public $timestamps = false;
    
    protected $fillable = [
        'command_id', 'product_name', 'quantity',
        'unit_price', 'total_price', 'category_id', 'product_template_id'
    ];
    
    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'total_price' => 'decimal:2',
    ];
    
    public function command()
    {
        return $this->belongsTo(Command::class, 'command_id');
    }
    
    public function elements()
    {
        return $this->hasMany(ProductElement::class, 'product_id');
    }
    
    // 👇 AJOUTE CES DEUX RELATIONS
    public function category()
    {
        return $this->belongsTo(Category::class);
    }
    
    public function template()
    {
        return $this->belongsTo(ProductTemplate::class, 'product_template_id');
    }
}

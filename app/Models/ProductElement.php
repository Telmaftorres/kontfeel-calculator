<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductElement extends Model
{
    protected $table = 'product_elements';
    
    public $timestamps = false;
    
    protected $fillable = [
        'product_id', 'element_name', 'description',
        'dimensions', 'materials', 'impression',
        'finitions', 'accessories', 'surface'
    ];
    
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
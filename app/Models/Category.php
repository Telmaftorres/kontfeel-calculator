<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['name', 'description'];
    
    public function products()
    {
        return $this->hasMany(Product::class);
    }
    
    public function templates()
    {
        return $this->hasMany(ProductTemplate::class);
    }

public function productTemplates()
    {
        return $this->hasMany(ProductTemplate::class);
    }

}   

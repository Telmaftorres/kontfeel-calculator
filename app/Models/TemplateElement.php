<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateElement extends Model
{
    protected $fillable = [
        'product_template_id', 'name', 'order',
        'material_id', 'print_type_id', 'default_dimensions'
    ];
    
    protected $casts = [
        'default_dimensions' => 'array',
    ];
    
    public function template()
    {
        return $this->belongsTo(ProductTemplate::class, 'product_template_id');
    }
    
    public function material()
    {
        return $this->belongsTo(Material::class);
    }
    
    public function printType()
    {
        return $this->belongsTo(PrintType::class);
    }
}
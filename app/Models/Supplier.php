<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $fillable = [
        'name', 'contact_name', 'email', 'phone', 'address'
    ];
    
    public function materials()
    {
        return $this->hasMany(Material::class);
    }
    
    public function accessories()
    {
        return $this->hasMany(Accessory::class);
    }
}
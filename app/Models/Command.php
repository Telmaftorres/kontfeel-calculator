<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Command extends Model
{
    protected $table = 'commands';
    
    protected $fillable = [
        'command_number', 'document_type', 'command_date',
        'client_id', 'contact_name', 'sales_rep', 
        'livraison', 'total_ht'
    ];
    
    protected $casts = [
        'command_date' => 'date',
        'total_ht' => 'decimal:2',
    ];
    
    public function client()
    {
        return $this->belongsTo(Client::class);
    }
    
    public function products()
    {
        return $this->hasMany(Product::class, 'command_id');
    }
}
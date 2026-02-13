<?php

namespace App\Http\Controllers;

use App\Models\Command;
use Illuminate\Http\Request;

class CommandController extends Controller
{
    public function index()
    {
        $commands = Command::with(['client', 'products'])
            ->orderBy('command_date', 'desc')
            ->paginate(20);
        
        $stats = [
            'total' => Command::count(),
            'total_value' => Command::sum('total_ht'),
            'total_products' => \DB::table('products')->count(),
        ];
        
        return view('commands.index', compact('commands', 'stats'));
    }
    
    public function show($id)
    {
        $command = Command::with(['client', 'products.elements'])
            ->findOrFail($id);
        
        return view('commands.show', compact('command'));
    }
}
<?php

use App\Http\Controllers\Api\QuoteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Routes API v1
Route::prefix('v1')->group(function () {
    
    // Devis
    Route::get('/quotes', [QuoteController::class, 'index']);
    Route::post('/quotes', [QuoteController::class, 'store']);
    Route::get('/quotes/{quote}', [QuoteController::class, 'show']);
    Route::put('/quotes/{quote}', [QuoteController::class, 'update']);
    Route::delete('/quotes/{quote}', [QuoteController::class, 'destroy']);
    
    // Items du devis
    Route::post('/quotes/{quote}/items', [QuoteController::class, 'addItem']);
    Route::delete('/quotes/{quote}/items/{item}', [QuoteController::class, 'removeItem']);
    
    // Étapes du devis
    Route::post('/quotes/{quote}/prepress', [QuoteController::class, 'updatePrepress']);
    Route::post('/quotes/{quote}/plates', [QuoteController::class, 'updatePlates']);
    Route::post('/quotes/{quote}/printing', [QuoteController::class, 'updatePrinting']);
    Route::post('/quotes/{quote}/cutting', [QuoteController::class, 'updateCutting']);
    Route::post('/quotes/{quote}/finishing', [QuoteController::class, 'updateFinishing']);
    
    // Produits / Templates
    // Produits / Templates
    Route::get('product-templates/simple', [App\Http\Controllers\Api\ProductTemplateController::class, 'simpleIndex']);
    Route::apiResource('product-templates', App\Http\Controllers\Api\ProductTemplateController::class);

    // Admin/Legacy Resources API
    Route::apiResource('products', \App\Http\Controllers\Admin\ProductController::class);
    Route::apiResource('materials', \App\Http\Controllers\Api\MaterialController::class);
    Route::apiResource('print-types', \App\Http\Controllers\Api\PrintTypeController::class);
    Route::apiResource('transports', \App\Http\Controllers\Api\TransportRateController::class);
    Route::apiResource('accessories', \App\Http\Controllers\Api\AccessoryController::class);
    Route::apiResource('categories', \App\Http\Controllers\Api\CategoryController::class);
    Route::apiResource('suppliers', \App\Http\Controllers\Api\SupplierController::class);
    Route::apiResource('consumables', \App\Http\Controllers\Api\ConsumableController::class);
    Route::apiResource('product-options', \App\Http\Controllers\Api\ProductOptionController::class);

});

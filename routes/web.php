<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\CommandController;
use App\Http\Controllers\CalculatorController;

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\MaterialController;
use App\Http\Controllers\Admin\AccessoryController;
use App\Http\Controllers\Admin\PrintTypeController;
use App\Http\Controllers\Admin\ConsumableController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductTemplateController;
use App\Http\Controllers\Admin\ProductOptionController;
use App\Http\Controllers\Admin\TransportRateController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect('/commands');
});

/*
|--------------------------------------------------------------------------
| Commandes
|--------------------------------------------------------------------------
*/
Route::get('/commands', [CommandController::class, 'index'])->name('commands.index');
Route::get('/commands/{id}', [CommandController::class, 'show'])->name('commands.show');

/*
|--------------------------------------------------------------------------
| Calculateur
|--------------------------------------------------------------------------
*/
Route::get('/calculator', [CalculatorController::class, 'index'])->name('calculator.index');
Route::get('/calculator/create', [CalculatorController::class, 'create'])->name('calculator.create');

Route::get('/calculator/products/{categoryId}', [CalculatorController::class, 'getProducts'])->name('calculator.products');
Route::get('/calculator/product/{id}', [CalculatorController::class, 'getProduct'])->name('calculator.product');
Route::post('/calculator/items', [CalculatorController::class, 'addItem'])->name('calculator.items.add');


Route::get('/calculator/prepress', [CalculatorController::class, 'prepress'])->name('calculator.prepress');
Route::get('/calculator/calculate', [CalculatorController::class, 'calculate'])->name('calculator.calculate');
Route::get('/calculator/printing', [CalculatorController::class, 'printing'])->name('calculator.printing');
Route::get('/calculator/cutting', [CalculatorController::class, 'cutting'])->name('calculator.cutting');
Route::get('/calculator/finishing', [CalculatorController::class, 'finishing'])->name('calculator.finishing');

Route::post('/calculator/step/plates', [CalculatorController::class, 'storePlatesStep'])->name('calculator.step.plates');

Route::get('/calculator/consumables', [CalculatorController::class, 'getConsumables'])->name('calculator.consumables');
Route::get('/calculator/summary', [CalculatorController::class, 'summary'])->name('calculator.summary');
Route::post('/calculator/reset', [CalculatorController::class, 'resetQuote'])->name('calculator.reset');

// ✅ Gestion des brouillons
Route::get('/calculator/drafts', [CalculatorController::class, 'getDrafts'])->name('calculator.drafts');
Route::post('/calculator/resume/{quote}', [CalculatorController::class, 'resumeDraft'])->name('calculator.resume');
Route::delete('/calculator/drafts/{quote}', [CalculatorController::class, 'deleteDraft'])->name('calculator.drafts.delete');

// ✅ Sauvegarde des étapes (appelées par JS)
Route::post('/calculator/save-step', [CalculatorController::class, 'saveStep'])->name('calculator.save-step');
Route::get('/calculator/next-step', [CalculatorController::class, 'getNextCalculationStep']);
Route::get('/calculator/quote/{quote}', [CalculatorController::class, 'getQuote'])->name('calculator.quote');
Route::get('/calculator/quote-item-printing-status', [CalculatorController::class, 'getQuoteItemPrintingStatus']);



/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {

    Route::get('/', function () {
        return redirect()->route('admin.categories.index');
    });

    // Ressources catalogue
    Route::resource('categories', CategoryController::class);
    Route::resource('suppliers', SupplierController::class);
    Route::resource('materials', MaterialController::class);
    Route::resource('accessories', AccessoryController::class);
    Route::resource('print-types', PrintTypeController::class);
    Route::resource('consumables', ConsumableController::class);
    Route::resource('products', ProductController::class);
    Route::resource('templates', ProductTemplateController::class);
    Route::resource('options', ProductOptionController::class);

    // Templates - composants/options/accessoires
    Route::post('templates/{id}/components', [ProductTemplateController::class, 'addComponent'])
        ->name('templates.add-component');

    Route::delete('templates/{id}/components/{componentId}', [ProductTemplateController::class, 'removeComponent'])
        ->name('templates.remove-component');

    Route::post('templates/{id}/options', [ProductTemplateController::class, 'addOption'])
        ->name('templates.add-option');

    Route::delete('templates/{id}/options/{optionId}', [ProductTemplateController::class, 'removeOption'])
        ->name('templates.remove-option');

    Route::post('templates/{id}/accessories', [ProductTemplateController::class, 'addAccessory'])
        ->name('templates.add-accessory');

    Route::delete('templates/{id}/accessories/{accessoryId}', [ProductTemplateController::class, 'removeAccessory'])
        ->name('templates.remove-accessory');

    // ✅ Templates séparés : simples / kits
    Route::get('templates-simple', [ProductTemplateController::class, 'indexSimple'])
    ->name('templates.simple');

    Route::get('templates-composed', [ProductTemplateController::class, 'indexComposed'])
    ->name('templates.composed');

// ⚠️ DOIT être après les routes custom
Route::resource('templates', ProductTemplateController::class);

    /*
    |--------------------------------------------------------------------------
    | ✅ Transport Rates
    |--------------------------------------------------------------------------
    */
    Route::get('transport-rates', [TransportRateController::class, 'index'])
        ->name('transport_rates.index');

    // ✅ Ajout pour modifier une ligne
    Route::get('transport-rates/{id}/edit', [TransportRateController::class, 'edit'])
        ->name('transport_rates.edit');

    Route::put('transport-rates/{id}', [TransportRateController::class, 'update'])
        ->name('transport_rates.update');
});


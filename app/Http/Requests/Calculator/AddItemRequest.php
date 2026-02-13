<?php

namespace App\Http\Requests\Calculator;

use Illuminate\Foundation\Http\FormRequest;

class AddItemRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_template_id' => 'required|exists:product_templates,id',
            'quantity' => 'nullable|integer|min:1',

            // Dimensions possibles selon schema (WH/HWD)
            'dimensions' => 'nullable|array',
            'dimensions.hauteur' => 'nullable|integer|min:1',
            'dimensions.largeur' => 'nullable|integer|min:1',
            'dimensions.profondeur' => 'nullable|integer|min:1',

            // Accessoires
            'accessories' => 'nullable|array',
            'accessories.*.id' => 'required|integer',
            'accessories.*.name' => 'required|string',
            'accessories.*.unit_price' => 'required|numeric',
            'accessories.*.qty' => 'required|integer|min:1',

            // Dimensions personnalisées par composant (pour les kits)
            'custom_dimensions' => 'nullable|array',
            'custom_dimensions.*.largeur' => 'required|integer|min:1',
            'custom_dimensions.*.hauteur' => 'required|integer|min:1',
            'custom_dimensions.*.profondeur' => 'nullable|integer|min:1',

            // Besoins d'impression par composant
            'printing_requirements' => 'nullable|array',
        ];
    }
}

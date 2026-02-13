<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductTemplateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'image_url' => $this->image_path ? asset('storage/' . $this->image_path) : null,
            'type' => $this->type?->value ?? $this->type,
            'description' => $this->description,
            'category_id' => $this->category_id, // ✅ Required for edit form
            'material_id' => $this->material_id, // ✅ Required for edit form
            'base_price' => $this->base_price,
            'dimension_schema' => $this->dimension_schema,
            'default_dimensions' => $this->default_dimensions,
            'requires_custom_dimensions' => $this->requires_custom_dimensions,
            'requires_printing' => $this->requires_printing,
            'requires_custom_dimensions' => $this->requires_custom_dimensions,
            'requires_printing' => $this->requires_printing,
            'is_component_only' => $this->is_component_only,
            'cut_time_per_sheet_seconds' => $this->cut_time_per_sheet_seconds,
            'cut_setup_minutes_per_sheet' => $this->cut_setup_minutes_per_sheet,
            'cut_time_note' => $this->cut_time_note,
            'material' => $this->whenLoaded('material', fn() => [
                'id' => $this->material->id,
                'name' => $this->material->name,
                'sheet_width' => $this->material->sheet_width, // ✅ Needed for calc
                'sheet_height' => $this->material->sheet_height, // ✅ Needed for calc
                'sheet_price' => $this->material->sheet_price, // ✅ Needed for calc
            ]),
            'category' => $this->whenLoaded('category', fn() => [
                'id' => $this->category->id,
                'name' => $this->category->name,
            ]),
            'components' => $this->whenLoaded('components', fn() => $this->components->map(fn($c) => [
                'id' => $c->id, // Pivot ID
                'component_id' => $c->component_id,
                'quantity' => $c->quantity,
                'dimension_mode' => $c->dimension_mode,
                'shrink_mm' => $c->shrink_mm,
                'component' => $c->component ? [
                    'id' => $c->component->id,
                    'name' => $c->component->name,
                    'dimension_schema' => $c->component->dimension_schema,
                    'requires_custom_dimensions' => $c->component->requires_custom_dimensions,
                    'requires_printing' => $c->component->requires_printing,
                ] : null,
            ])),
            'accessories' => $this->whenLoaded('accessories', fn() => $this->accessories->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'price' => $a->price ?? 0,
                'pivot_quantity' => $a->pivot->quantity ?? 1, // Accessing pivot if loaded
            ])),
        ];
    }
}

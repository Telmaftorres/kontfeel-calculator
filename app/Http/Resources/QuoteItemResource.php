<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class QuoteItemResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'quote_id' => $this->quote_id,
            'parent_item_id' => $this->parent_item_id,
            'product_template_id' => $this->product_template_id,
            'label' => $this->label,
            'quantity' => $this->quantity,
            'unit_price' => $this->unit_price,
            'total_price' => $this->total_price,
            'dimensions' => $this->dimensions,
            'flat_dimensions' => $this->flat_dimensions,
            'requires_printing' => $this->requires_printing,
            'plates_data' => $this->plates_data,
            'print_data' => $this->print_data,
            'cutting_data' => $this->cutting_data,
            'accessories' => $this->accessories,
            'is_technical_component' => (bool) $this->is_technical_component,
            'template' => new ProductTemplateResource($this->whenLoaded('template')),
            'children' => QuoteItemResource::collection($this->whenLoaded('children')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}

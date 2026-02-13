<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class QuoteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status?->value ?? $this->status,
            'current_step' => $this->current_step?->value ?? $this->current_step,
            'items' => QuoteItemResource::collection($this->whenLoaded('items')),
            'prepress_data' => $this->prepress_data,
            'labor_data' => $this->labor_data,
            'packaging_data' => $this->packaging_data,
            'consumables_data' => $this->consumables_data,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'last_progress_at' => $this->last_progress_at?->toISOString(),
        ];
    }
}

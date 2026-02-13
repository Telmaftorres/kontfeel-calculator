<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use App\Enums\QuoteStep;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    protected $fillable = [
        'status',
        'current_step',
        'prepress_data',
        'labor_data',
        'packaging_data',
        'consumables_data',
        'last_progress_at',
    ];

    protected $casts = [
        'status' => QuoteStatus::class, // ✅ Cast vers Enum
        'current_step' => QuoteStep::class, // ✅ Cast vers Enum
        'prepress_data' => 'array',
        'labor_data' => 'array',
        'packaging_data' => 'array',
        'consumables_data' => 'array',
        'last_progress_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(QuoteItem::class);
    }

    public function parentItems()
    {
        return $this->hasMany(QuoteItem::class)->whereNull('parent_item_id');
    }

    /**
     * Met à jour l'étape actuelle et le timestamp de progression
     */
    public function updateProgress(QuoteStep $step): void
    {
        $this->update([
            'current_step' => $step,
            'last_progress_at' => now(),
        ]);
    }

    /**
     * Récupère l'URL de reprise selon l'étape actuelle
     */
    public function getResumeUrl(): string
    {
        return $this->current_step?->getResumeUrl() ?? route('calculator.create');
    }
}

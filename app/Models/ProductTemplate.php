<?php

namespace App\Models;

use App\Enums\ProductType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductTemplate extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Constantes
    |--------------------------------------------------------------------------
    */

    // Schémas dimensionnels
    public const SCHEMA_WH   = 'WH';
    public const SCHEMA_HWD  = 'HWD';
    public const SCHEMA_NONE = 'NONE';

    // Types de produits (Mirroring Enum for compatibility)
    public const TYPE_SIMPLE = 'simple';
    public const TYPE_COMPOSED = 'composed';

    /*
    |--------------------------------------------------------------------------
    | Attributs Eloquent
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'name',
        'type',
        'material_id',
        'category_id',
        'image_path',
        'description',
        'base_price',

        // Dimensions & schéma
        'dimension_schema',
        'default_dimensions',
        'requires_custom_dimensions',
        'requires_printing',  // ← NOUVEAU

        // Flag : composant uniquement
        'is_component_only',

        // Données diverses existantes
        'elements',

        // Découpe
        'cut_time_per_sheet_seconds',
        'cut_setup_minutes_per_sheet',
        'cut_time_note',
    ];

    protected $casts = [
        'type' => ProductType::class, // ✅ Cast vers Enum
        'base_price' => 'decimal:2',
        'default_dimensions' => 'array',
        'requires_custom_dimensions' => 'boolean',
        'elements' => 'array',
        'cut_time_per_sheet_seconds' => 'integer',
        'cut_setup_minutes_per_sheet' => 'decimal:2',
        'is_component_only' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function templateElements(): HasMany
    {
        return $this->hasMany(TemplateElement::class);
    }

    public function accessories(): BelongsToMany
    {
        return $this->belongsToMany(Accessory::class, 'template_accessories')
            ->withPivot('quantity');
    }

    public function options(): BelongsToMany
    {
        return $this->belongsToMany(ProductOption::class, 'product_template_options')
            ->withPivot('default_value', 'price_modifier')
            ->withTimestamps();
    }

    /**
     * Composants de ce produit (si kit)
     * Table : product_compositions
     * - product_template_id = kit (parent)
     * - component_id        = composant (template simple)
     */
    public function components(): HasMany
    {
        return $this->hasMany(ProductComposition::class, 'product_template_id');
    }

    /**
     * Kits qui utilisent ce produit comme composant
     */
    public function usedInKits(): HasMany
    {
        return $this->hasMany(ProductComposition::class, 'component_id');
    }

    /**
     * (Optionnel mais super pratique)
     * Accès direct aux templates composants (via la relation components.component)
     *
     * ⚠️ Ce n'est pas une relation Eloquent "pure", c'est un helper
     * pour éviter d'écrire partout $template->components->map->component
     */
    public function componentTemplates()
    {
        $this->loadMissing(['components.component']);
        return $this->components
            ->map(fn ($c) => $c->component)
            ->filter()
            ->values();
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeSimple($query)
    {
        return $query->where('type', ProductType::SIMPLE);
    }

    public function scopeComposed($query)
    {
        return $query->where('type', ProductType::COMPOSED);
    }

    /**
     * Produits sélectionnables dans le calculateur :
     * - un kit est toujours sélectionnable
     * - un simple l'est seulement si is_component_only = false
     */
    public function scopeSelectableAsFinalProduct($query)
    {
        return $query->where(function ($q) {
            $q->where('type', ProductType::COMPOSED)
                ->orWhere(function ($q2) {
                    $q2->where('type', ProductType::SIMPLE)
                        ->where('is_component_only', false);
                });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers métier
    |--------------------------------------------------------------------------
    */

    public static function allowedSchemas(): array
    {
        return [self::SCHEMA_WH, self::SCHEMA_HWD, self::SCHEMA_NONE];
    }

    public function isSimple(): bool
    {
        return $this->type === ProductType::SIMPLE;
    }

    public function isComposed(): bool
    {
        return $this->type === ProductType::COMPOSED;
    }

    public function isComponentOnly(): bool
    {
        return (bool) $this->is_component_only;
    }

    /**
     * Helper: retourne les dimensions par défaut sous forme stable
     * (évite 50 fois les ['largeur'] ?? 0 dans les controllers)
     */
    public function getDefaultDimensions(): array
    {
        $dims = is_array($this->default_dimensions) ? $this->default_dimensions : [];

        return [
            'largeur' => (int) ($dims['largeur'] ?? 0),
            'hauteur' => (int) ($dims['hauteur'] ?? 0),
            'profondeur' => (int) ($dims['profondeur'] ?? 0),
        ];
    }

    /**
     * Prix du template :
     * - simple   => base_price
     * - composed => somme des composants (override ou base_price composant) * qty
     *
     * ⚠️ Sécurisé : ignore les composants null (si suppression en base, etc.)
     */
    public function calculateComposedPrice(): float
    {
        if ($this->isSimple()) {
            return (float) ($this->base_price ?? 0);
        }

        $this->loadMissing(['components.component']);

        $total = 0.0;

        foreach ($this->components as $composition) {
            // Sécurité : si component supprimé / null
            $component = $composition->component;
            if (!$component) {
                continue;
            }

            $componentBase = (float) ($component->base_price ?? 0);

            $unitPrice = $composition->price_override !== null
                ? (float) $composition->price_override
                : $componentBase;

            $qty = (int) ($composition->quantity ?? 1);
            if ($qty < 1) $qty = 1;

            $total += $unitPrice * $qty;
        }

        return $total;
    }

    /**
     * Indique si ce produit nécessite des dimensions personnalisées
     */
    public function requiresCustomDimensions(): bool
    {
        return (bool) $this->requires_custom_dimensions;
    }

    /**
     * Indique si ce produit nécessite une impression
     */
    public function requiresPrinting(): bool
    {
        return (bool) $this->requires_printing;
    }
}


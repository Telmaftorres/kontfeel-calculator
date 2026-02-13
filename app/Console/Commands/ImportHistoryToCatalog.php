<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use App\Models\ProductElement;
use App\Models\Category;
use App\Models\Material;
use App\Models\Accessory;
use App\Models\PrintType;
use App\Models\Finish;
use App\Models\ProductTemplate;
use App\Models\TemplateElement;
use Illuminate\Support\Str;

class ImportHistoryToCatalog extends Command
{
    protected $signature = 'catalog:import';
    protected $description = 'Importe les données de l\'historique dans le catalogue';

    public function handle()
    {
        $this->info('🚀 Import des données dans le catalogue...');
        $this->newLine();
        
        // 1. Créer les catégories à partir des noms de produits
        $this->info('📋 Création des catégories...');
        $this->createCategories();
        
        // 2. Créer les matériaux
        $this->info('🎨 Création des matériaux...');
        $this->createMaterials();
        
        // 3. Créer les types d'impression
        $this->info('🖨️ Création des types d\'impression...');
        $this->createPrintTypes();
        
        // 4. Créer les finitions
        $this->info('✂️ Création des finitions...');
        $this->createFinishes();
        
        // 5. Créer les accessoires
        $this->info('🔩 Création des accessoires...');
        $this->createAccessories();
        
        // 6. Créer les produits templates
        $this->info('📦 Création des produits...');
        $this->createProductTemplates();
        
        $this->newLine();
        $this->info('✅ Import terminé !');
        
        $this->newLine();
        $this->table(
            ['Type', 'Nombre'],
            [
                ['Catégories', Category::count()],
                ['Matériaux', Material::count()],
                ['Types d\'impression', PrintType::count()],
                ['Finitions', Finish::count()],
                ['Accessoires', Accessory::count()],
                ['Produits', ProductTemplate::count()],
            ]
        );
    }
    
    private function createCategories()
    {
        $productNames = Product::whereNotNull('product_name')
            ->where('product_name', '!=', 'Produit principal')
            ->distinct()
            ->pluck('product_name');
        
        $categories = [];
        
        foreach ($productNames as $name) {
            // Extraire le type (premier mot généralement)
            $categoryName = $this->extractCategoryName($name);
            
            if ($categoryName && !isset($categories[$categoryName])) {
                Category::firstOrCreate(
                    ['name' => $categoryName],
                    ['description' => "Catégorie créée automatiquement depuis l'historique"]
                );
                $categories[$categoryName] = true;
                $this->line("  ✓ {$categoryName}");
            }
        }
    }
    
    private function extractCategoryName($productName)
    {
        $keywords = [
            'TOTEM', 'ARCHE', 'STOP RAYON', 'STOP', 'PRÉSENTOIR', 'PRESENTOIR',
            'FRONTON', 'SILHOUETTE', 'CHEVALET', 'STICKER', 'JUPE', 'CONTOUR',
            'BANDES', 'PAV', 'BOX', 'PLV', 'WOBBLER', 'ILV'
        ];
        
        $upper = strtoupper($productName);
        
        foreach ($keywords as $keyword) {
            if (str_contains($upper, $keyword)) {
                return ucfirst(strtolower($keyword));
            }
        }
        
        // Fallback: prendre le premier mot
        $words = explode(' ', trim($productName));
        return ucfirst(strtolower($words[0]));
    }
    
    private function createMaterials()
    {
        $materials = ProductElement::whereNotNull('materials')
            ->where('materials', '!=', '')
            ->pluck('materials');
        
        $uniqueMaterials = [];
        
        foreach ($materials as $materialString) {
            // Séparer par | ou ;
            $parts = preg_split('/[|;]/', $materialString);
            
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part) || strlen($part) < 3) continue;
                
                // Détecter le type
                $type = 'Autre';
                if (stripos($part, 'carton') !== false) $type = 'Carton';
                elseif (stripos($part, 'pvc') !== false) $type = 'PVC';
                elseif (stripos($part, 'akilux') !== false) $type = 'Akilux';
                elseif (stripos($part, 'carte') !== false) $type = 'Carte';
                elseif (stripos($part, 'pp') !== false || stripos($part, 'polypro') !== false) $type = 'Polypro';
                elseif (stripos($part, 'tôle') !== false) $type = 'Tôle';
                
                $key = strtolower($part);
                if (!isset($uniqueMaterials[$key])) {
                    Material::firstOrCreate(
                        ['name' => $part],
                        ['type' => $type]
                    );
                    $uniqueMaterials[$key] = true;
                    $this->line("  ✓ {$part} ({$type})");
                }
            }
        }
    }
    
    private function createPrintTypes()
    {
        $impressions = ProductElement::whereNotNull('impression')
            ->where('impression', '!=', '')
            ->pluck('impression');
        
        $uniqueImpressions = [];
        
        foreach ($impressions as $impressionString) {
            $parts = preg_split('/[|;]/', $impressionString);
            
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part) || strlen($part) < 3) continue;
                
                // Détecter la méthode
                $method = 'Numérique';
                if (stripos($part, 'offset') !== false) $method = 'Offset';
                elseif (stripos($part, 'sérigraphie') !== false) $method = 'Sérigraphie';
                
                $key = strtolower($part);
                if (!isset($uniqueImpressions[$key])) {
                    PrintType::firstOrCreate(
                        ['name' => $part],
                        ['method' => $method]
                    );
                    $uniqueImpressions[$key] = true;
                    $this->line("  ✓ {$part}");
                }
            }
        }
    }
    
    private function createFinishes()
    {
        $finitions = ProductElement::whereNotNull('finitions')
            ->where('finitions', '!=', '')
            ->pluck('finitions');
        
        $uniqueFinitions = [];
        
        foreach ($finitions as $finitionString) {
            $parts = preg_split('/[|;]/', $finitionString);
            
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part) || strlen($part) < 3) continue;
                
                $key = strtolower($part);
                if (!isset($uniqueFinitions[$key])) {
                    Finish::firstOrCreate(['name' => $part]);
                    $uniqueFinitions[$key] = true;
                    $this->line("  ✓ {$part}");
                }
            }
        }
    }
    
    private function createAccessories()
    {
        $accessories = ProductElement::whereNotNull('accessories')
            ->where('accessories', '!=', '')
            ->pluck('accessories');
        
        $uniqueAccessories = [];
        
        foreach ($accessories as $accessoryString) {
            $parts = preg_split('/[|;]/', $accessoryString);
            
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part) || strlen($part) < 3) continue;
                
                $key = strtolower($part);
                if (!isset($uniqueAccessories[$key])) {
                    Accessory::firstOrCreate(['name' => $part]);
                    $uniqueAccessories[$key] = true;
                    $this->line("  ✓ {$part}");
                }
            }
        }
    }
    
    private function createProductTemplates()
{
    // Grouper par nom de produit et calculer prix moyen
    $products = Product::whereNotNull('product_name')
        ->where('product_name', '!=', 'Produit principal')
        ->selectRaw('product_name, AVG(unit_price) as avg_price, COUNT(*) as product_count')
        ->groupBy('product_name')
        ->havingRaw('COUNT(*) >= 2') // Au moins 2 occurrences
        ->get();
    
    foreach ($products as $product) {
        $categoryName = $this->extractCategoryName($product->product_name);
        $category = Category::where('name', $categoryName)->first();
        
        $template = ProductTemplate::firstOrCreate(
            ['name' => $product->product_name],
            [
                'category_id' => $category?->id,
                'description' => "Créé automatiquement depuis {$product->product_count} commandes",
                'base_price' => round($product->avg_price, 2),
                'is_active' => true,
            ]
        );
        
        $this->line("  ✓ {$product->product_name} ({$product->product_count} commandes, prix moyen: " . number_format($product->avg_price, 2) . "€)");
    }
}

}
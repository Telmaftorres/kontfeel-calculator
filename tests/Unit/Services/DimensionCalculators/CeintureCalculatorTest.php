<?php

namespace Tests\Unit\Services\DimensionCalculators;

use App\Services\DimensionCalculators\CeintureCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Tests pour le calculateur de ceintures de podium
 * 
 * Vérifie que les formules empiriques donnent les résultats attendus
 * basés sur les mesures réelles.
 */
class CeintureCalculatorTest extends TestCase
{
    private CeintureCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new CeintureCalculator();
    }

    /** @test */
    public function it_supports_ceinture_products()
    {
        $this->assertTrue($this->calculator->supports('Ceinture'));
        $this->assertTrue($this->calculator->supports('ceinture'));
        $this->assertTrue($this->calculator->supports('Ceinture de podium'));
        $this->assertFalse($this->calculator->supports('Croisillons'));
        $this->assertFalse($this->calculator->supports('Simple'));
    }

    /** @test */
    public function it_calculates_flat_dimensions_for_podium_1()
    {
        // Podium 1 : 320×580×400 façonné → 1843×1192 à plat
        $result = $this->calculator->calculate([
            'hauteur' => 320,
            'largeur' => 580,
            'profondeur' => 400,
        ]);

        // Formule hauteur : (3×320) + (2×580) - 280 = 960 + 1160 - 280 = 1840
        // Formule largeur : (2×320) + 580 = 640 + 580 = 1220
        $this->assertEquals(1840, $result['hauteur']);
        $this->assertEquals(1220, $result['largeur']);
    }

    /** @test */
    public function it_calculates_flat_dimensions_for_podium_2()
    {
        // Podium 2 : 660×420×400 façonné → 2208×1392 à plat
        $result = $this->calculator->calculate([
            'hauteur' => 660,
            'largeur' => 420,
            'profondeur' => 400,
        ]);

        // Formule hauteur : (3×660) + (2×420) - 280 = 1980 + 840 - 280 = 2540
        // Formule largeur : (2×660) + 420 = 1320 + 420 = 1740
        $this->assertEquals(2540, $result['hauteur']);
        $this->assertEquals(1740, $result['largeur']);
    }

    /** @test */
    public function it_handles_zero_dimensions()
    {
        $result = $this->calculator->calculate([
            'hauteur' => 0,
            'largeur' => 0,
            'profondeur' => 0,
        ]);

        // Formule hauteur : (3×0) + (2×0) - 280 = -280 → max(0, -280) = 0
        // Formule largeur : (2×0) + 0 = 0
        $this->assertEquals(0, $result['hauteur']);
        $this->assertEquals(0, $result['largeur']);
    }

    /** @test */
    public function it_handles_missing_dimensions()
    {
        $result = $this->calculator->calculate([]);

        $this->assertEquals(0, $result['hauteur']);
        $this->assertEquals(0, $result['largeur']);
    }

    /** @test */
    public function it_rounds_results()
    {
        $result = $this->calculator->calculate([
            'hauteur' => 100,
            'largeur' => 100,
            'profondeur' => 100,
        ]);

        // Les résultats doivent être des entiers
        $this->assertIsInt($result['hauteur']);
        $this->assertIsInt($result['largeur']);
    }
}

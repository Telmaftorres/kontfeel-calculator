<?php

namespace Tests\Unit\Services\DimensionCalculators;

use App\Services\DimensionCalculators\CroisillonsCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Tests pour le calculateur de croisillons
 * 
 * Vérifie que la largeur est bien doublée (2 demi-croisillons collés).
 */
class CroisillonsCalculatorTest extends TestCase
{
    private CroisillonsCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new CroisillonsCalculator();
    }

    /** @test */
    public function it_supports_croisillons_products()
    {
        $this->assertTrue($this->calculator->supports('Croisillons'));
        $this->assertTrue($this->calculator->supports('croisillons'));
        $this->assertTrue($this->calculator->supports('Croisillon simple'));
        $this->assertFalse($this->calculator->supports('Ceinture'));
        $this->assertFalse($this->calculator->supports('Simple'));
    }

    /** @test */
    public function it_doubles_the_width()
    {
        // 570×310×390 façonné → 570×620 à plat (310×2)
        $result = $this->calculator->calculate([
            'hauteur' => 570,
            'largeur' => 310,
            'profondeur' => 390,
        ]);

        $this->assertEquals(570, $result['hauteur']); // Hauteur inchangée
        $this->assertEquals(620, $result['largeur']); // Largeur doublée (310×2)
    }

    /** @test */
    public function it_keeps_height_unchanged()
    {
        $result = $this->calculator->calculate([
            'hauteur' => 100,
            'largeur' => 50,
            'profondeur' => 75,
        ]);

        $this->assertEquals(100, $result['hauteur']);
        $this->assertEquals(100, $result['largeur']); // 50×2
    }

    /** @test */
    public function it_handles_zero_dimensions()
    {
        $result = $this->calculator->calculate([
            'hauteur' => 0,
            'largeur' => 0,
            'profondeur' => 0,
        ]);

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
            'largeur' => 50,
            'profondeur' => 75,
        ]);

        // Les résultats doivent être des entiers
        $this->assertIsInt($result['hauteur']);
        $this->assertIsInt($result['largeur']);
    }
}

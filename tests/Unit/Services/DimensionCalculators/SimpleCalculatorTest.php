<?php

namespace Tests\Unit\Services\DimensionCalculators;

use App\Services\DimensionCalculators\SimpleCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Tests pour le calculateur simple (fallback)
 * 
 * Vérifie que les dimensions sont retournées telles quelles.
 */
class SimpleCalculatorTest extends TestCase
{
    private SimpleCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new SimpleCalculator();
    }

    /** @test */
    public function it_supports_all_products()
    {
        // Le calculateur simple accepte tout (fallback)
        $this->assertTrue($this->calculator->supports('Anything'));
        $this->assertTrue($this->calculator->supports('Ceinture'));
        $this->assertTrue($this->calculator->supports(''));
    }

    /** @test */
    public function it_returns_dimensions_as_is()
    {
        $result = $this->calculator->calculate([
            'hauteur' => 100,
            'largeur' => 200,
            'profondeur' => 300,
        ]);

        $this->assertEquals(100, $result['hauteur']);
        $this->assertEquals(200, $result['largeur']);
    }

    /** @test */
    public function it_handles_missing_dimensions()
    {
        $result = $this->calculator->calculate([]);

        $this->assertEquals(0, $result['hauteur']);
        $this->assertEquals(0, $result['largeur']);
    }

    /** @test */
    public function it_ignores_profondeur()
    {
        $result = $this->calculator->calculate([
            'hauteur' => 100,
            'largeur' => 200,
            'profondeur' => 999, // Ignoré
        ]);

        // Seules hauteur et largeur sont retournées
        $this->assertArrayHasKey('hauteur', $result);
        $this->assertArrayHasKey('largeur', $result);
        $this->assertArrayNotHasKey('profondeur', $result);
    }
}

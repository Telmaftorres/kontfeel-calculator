<?php

namespace Tests\Unit\Services;

use App\Contracts\DimensionCalculatorInterface;
use App\Services\DimensionCalculatorFactory;
use App\Services\DimensionCalculators\CeintureCalculator;
use App\Services\DimensionCalculators\CroisillonsCalculator;
use App\Services\DimensionCalculators\SimpleCalculator;
use PHPUnit\Framework\TestCase;

/**
 * Tests pour le Factory de calculateurs
 * 
 * Vérifie que le bon calculateur est choisi selon le nom du produit.
 */
class DimensionCalculatorFactoryTest extends TestCase
{
    private DimensionCalculatorFactory $factory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->factory = new DimensionCalculatorFactory();
    }

    /** @test */
    public function it_returns_ceinture_calculator_for_ceinture_products()
    {
        $calculator = $this->factory->create('Ceinture');
        $this->assertInstanceOf(CeintureCalculator::class, $calculator);

        $calculator = $this->factory->create('ceinture de podium');
        $this->assertInstanceOf(CeintureCalculator::class, $calculator);
    }

    /** @test */
    public function it_returns_croisillons_calculator_for_croisillons_products()
    {
        $calculator = $this->factory->create('Croisillons');
        $this->assertInstanceOf(CroisillonsCalculator::class, $calculator);

        $calculator = $this->factory->create('croisillon simple');
        $this->assertInstanceOf(CroisillonsCalculator::class, $calculator);
    }

    /** @test */
    public function it_returns_simple_calculator_for_other_products()
    {
        $calculator = $this->factory->create('Produit quelconque');
        $this->assertInstanceOf(SimpleCalculator::class, $calculator);

        $calculator = $this->factory->create('');
        $this->assertInstanceOf(SimpleCalculator::class, $calculator);
    }

    /** @test */
    public function it_always_returns_a_calculator()
    {
        // Même avec un nom bizarre, on doit toujours avoir un calculateur
        $calculator = $this->factory->create('XYZ123!@#');
        $this->assertInstanceOf(DimensionCalculatorInterface::class, $calculator);
    }

    /** @test */
    public function it_respects_priority_order()
    {
        // Si un produit contient "ceinture", il doit avoir CeintureCalculator
        // même s'il contient aussi d'autres mots
        $calculator = $this->factory->create('Ceinture avec croisillons');
        $this->assertInstanceOf(CeintureCalculator::class, $calculator);
    }
}

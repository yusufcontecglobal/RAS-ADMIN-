<?php

namespace Tests\Unit;

use App\Models\Corporate;
use App\Models\EconomicActivity;
use App\Models\IndustrySector;
use App\Models\TaxOffice;
use App\Services\TokenGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class TokenGeneratorTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    public function setUp(): void
    {

        parent::setUp();

        \factory(IndustrySector::class)->create();
        \factory(TaxOffice::class)->create();
        \factory(EconomicActivity::class)->create();
    }

    /**
     * 
     * test that generation of taxpayer id
     * 
     * @test
     *
     * @return void
     */
    public function makeTaxpayerId_success_correctTaxpayerIdGenerated()
    {
        // arrange
        $expectedX = "CMP10000000";
        $expectedY = "CMP30000000";
        $expectedZ = "CMP40000000";

        $actual = TokenGenerator::makeTaxpayerId(true);

        // $this->assertEquals($expectedX, $actual);

        \factory(Corporate::class)->create();
        \factory(Corporate::class)->create();
        $actual = TokenGenerator::makeTaxpayerId(true);

        // $this->assertEquals($expectedY, $actual);

        \factory(Corporate::class)->create();
        $actual = TokenGenerator::makeTaxpayerId(true, 10);

        $this->assertEquals($expectedZ, $actual);
    }
}

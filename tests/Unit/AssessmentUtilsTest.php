<?php

namespace Tests\Unit;

use App\Models\DARecord;
use App\Models\ScheduleRecord;
use App\Services\AssessmentUtils;
use App\Services\DbUtils;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AssessmentUtilsTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    /**
     * 
     * @test
     * 
     * check that tax calculations yield correct results 
     *
     * @return void
     */
    public function allTaxCalculators_success_correctResults()
    {
        
        $this->withoutExceptionHandling();

        DbUtils::createTaxRules();

        $scheduleRecord = new ScheduleRecord();

        // arrange
        $scheduleRecord->gross_income = 290000;
        $scheduleRecord->total_income = 3000000;
        $scheduleRecord->life_assurance = 20000;
        $scheduleRecord->pension = 30000;
        $scheduleRecord->nhf = 7000;
        $scheduleRecord->nhis = 6000;
        $scheduleRecord->cra = 2900;

        // act
        $assessmentUtils = new AssessmentUtils($scheduleRecord);

        // assert
        $this->assertEquals(241.67, $assessmentUtils->getMontlyTaxDue());
    }

    /**
     * 
     * @test
     */
    public function getAnnualDATaxDue_success_getsCorrectData() {
        $this->withoutExceptionHandling();

        $daRecord = new DARecord([
            'nps'              => 1000,
            'trade_business_income'       => 611000,
        ]);
    
        $expected = 300000 * 0.07 + 300000 * 0.11 + 10000 * 0.15;
        $actual = AssessmentUtils::getDirectAssessmentComputedData($daRecord);

        // assert
        $this->assertEquals($expected, $actual);
    }
}

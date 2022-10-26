<?php

use App\Models\DARecord;
use App\Models\DirectAssessment;
use App\Models\Individual;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DirectAssessmentTableSeeder extends Seeder
{
    private $failures = 0;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run() 
    {
        try {

            $testIndTaxpayerId = 'IND12345678';
            $individual = Individual::where('taxpayer_id', $testIndTaxpayerId)->first();

            if($individual && DirectAssessment::where('taxpayer_id', $testIndTaxpayerId)->count() < 10) {
                $years = [
                    '2006', '2007', '2008', '2009', '2010',
                    '2011', '2012', '2013', '2014', '2015',
                    '2016', '2017', '2018', '2019', '2020',
                ];

                for($i = 0; $i < count($years); $i++) {

                    $carbonDueDate = new Carbon('last day of December ' . $years[$i]);
                    $assessment = factory(DirectAssessment::class)->create([
                        'individual_id' => $individual->id,
                        'taxpayer_id' => $testIndTaxpayerId,
                        'due_date' => Carbon::parse($carbonDueDate)->endOfYear()->format('Y-m-d'),
                    ]);

                    factory(DARecord::class)->create([
                        'direct_assessment_id' => $assessment->id,
                    ]);
                    
                }
            }

            if(DirectAssessment::count() >= 100) {
                dump(['DirectAssessment Count' => DirectAssessment::count()]);
            } else {
                for($i = 0; $i < 10; $i++) {
                    $assessment = factory(DirectAssessment::class)->create();
                    factory(DARecord::class)->create([
                        'direct_assessment_id' => $assessment->id,
                    ]);
                }
            }
        } catch(Throwable $e) {

            if($this->failures > 5) {
                print_r("error: " . $e->getMessage() . " Seeder Error. Failure count for current entity: " . $this->failures);
                return;
            }
            
            $this->failures++;
            $this->run();
        }
    }
}

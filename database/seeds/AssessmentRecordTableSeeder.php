<?php

use App\Models\AssessmentRecord;
use Illuminate\Database\Seeder;

class AssessmentRecordTableSeeder extends Seeder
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
            if(AssessmentRecord::count() >= 500) {
                dump(['AssessmentRecord Count' => AssessmentRecord::count()]);
            } else {
                factory(AssessmentRecord::class, 100)->create();
            }
        } catch(Throwable $e) {

            if($this->failures > 10) {
                print_r("error: " . $e->getMessage() . " Seeder Error. Failure count for current entity: " . $this->failures);
                return;
            }
            
            $this->failures++;
            $this->run();
        }
    }
}

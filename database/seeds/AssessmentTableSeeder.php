<?php

use App\Models\Assessment;
use Illuminate\Database\Seeder;

class AssessmentTableSeeder extends Seeder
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
            
            if(Assessment::count() >= 150) {
                dump(['Assessment Count' => Assessment::count()]);
            } else {
                factory(Assessment::class, 20)->create();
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

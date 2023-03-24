<?php

use App\Models\Corporate;
use Illuminate\Database\Seeder;

class CorporateTableSeeder extends Seeder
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
            
            if(Corporate::count() >= 30) {
                dump(['Corporate Count' => Corporate::count()]);
            } else {
                factory(Corporate::class, 5)->create();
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

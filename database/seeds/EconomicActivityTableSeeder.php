<?php

use App\Models\EconomicActivity;
use Illuminate\Database\Seeder;

class EconomicActivityTableSeeder extends Seeder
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
            factory(EconomicActivity::class, 5)->create();
        } catch(Throwable $e) {

            if($this->failures > 3) {
                print_r("error: " . $e->getMessage() . " Seeder Error. Failure count for current entity: " . $this->failures);
                return;
            }
            
            $this->failures++;
            $this->run();
        }
    }
}

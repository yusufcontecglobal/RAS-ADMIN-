<?php

use App\Models\DARecord;
use Illuminate\Database\Seeder;

class DARecordTableSeeder extends Seeder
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
            
            if(DARecord::count() >= 100) {
                dump(['DARecord Count' => DARecord::count()]);
            } else {
                factory(DARecord::class, 10)->create();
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

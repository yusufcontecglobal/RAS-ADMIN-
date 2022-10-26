<?php

use App\Models\ScheduleRecord;
use Illuminate\Database\Seeder;

class ScheduleRecordTableSeeder extends Seeder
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
            if(ScheduleRecord::count() >= 500) {
                dump(['ScheduleRecord Count' => ScheduleRecord::count()]);
            } else {
                factory(ScheduleRecord::class, 100)->create();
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

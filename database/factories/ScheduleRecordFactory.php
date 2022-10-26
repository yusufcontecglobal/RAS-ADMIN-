<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Application;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\ScheduleRecord;
use App\User;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(ScheduleRecord::class, function (Faker $faker) {

    $schedules = Schedule::all();
    $schedule = $faker->randomElement($schedules);

    $employees = Employee::where('corporate_id', $schedule->corporate_id)->pluck('id')->toArray();
    $employeeId = $faker->randomElement($employees);

    // record exists?
    $record = ScheduleRecord::where([
        'employee_id' => $employeeId,
        'schedule_id' => $schedule->id,
    ])->first();

    if($record) {
        return [];
    }
 
    return [
        'employee_id' => $employeeId, 
        'schedule_id' => $schedule->id,

        'cra' => $faker->numberBetween(100, 1000),
        'nhis' => $faker->numberBetween(100, 1000),
        'nhf' => $faker->numberBetween(100, 1000),
        'pension' => $faker->numberBetween(100, 1000),

        'gross_income' => $faker->numberBetween(100000, 1000000),
        'total_income' => $faker->numberBetween((100000 * 2), 10000000),
        'life_assurance' => $faker->numberBetween(10000, 100000),
    ];
});

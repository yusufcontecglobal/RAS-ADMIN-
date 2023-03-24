<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Assessment;
use App\Models\Corporate;
use App\Models\Schedule;
use App\User;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(Assessment::class, function (Faker $faker) {

    $schedules = Schedule::all();
    $schedule = $faker->randomElement($schedules);

    return [
        'corporate_id' => $schedule->corporate_id,
        'user_id' => $schedule->user_id, 
        'due_date' => $schedule->due_date,
        'status' => $faker->randomElement([1]),
        'monthly_tax_due' => $faker->numberBetween(10000, 1000000),
        'assessment_id' => $faker->unique()->randomNumber(4) . '-' . $faker->unique()->randomNumber(4) . '-' . $faker->unique()->randomNumber(4),
        'payment_status' => $faker->boolean(),
    ];
});

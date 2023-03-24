<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Application;
use App\Models\Corporate;
use App\Models\Schedule;
use App\User;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(Schedule::class, function (Faker $faker) {

    $corporateIds = Corporate::all()->pluck('id')->toArray();
    $corporateId = $faker->randomElement($corporateIds);

    $userIds = User::where('role_id', 5)->pluck('id')->toArray();
    $userId = $faker->randomElement($userIds);

    $appIds = Application::all()->pluck('id')->toArray();
    $appId = $faker->randomElement($appIds);
 
    return [
        'forwarded_to' => $faker->boolean(), 
        'date_forwarded' => Carbon::now(),
        'due_date' => Carbon::now()->subMonths(rand(0, 60))->format('Y-m'), 
        'status' => $faker->boolean(), 
        'user_id' => $userId, 
        'corporate_id' => $corporateId, 
        'created_by_app_id' => $appId
    ];
});

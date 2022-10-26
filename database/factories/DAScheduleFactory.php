<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Application;
use App\Models\Individual;
use App\Models\DASchedule;
use App\Models\DirectAssessment;
use App\Models\TaxOffice;
use App\User;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(DASchedule::class, function (Faker $faker) {

    $individualIds = Individual::all()->pluck('id')->toArray();
    $individualId = $faker->randomElement($individualIds);

    $userIds = User::where('role_id', 5)->pluck('id')->toArray();
    $userId = $faker->randomElement($userIds);

    $appIds = Application::all()->pluck('id')->toArray();
    $appId = $faker->randomElement($appIds);

    $taxOfficeIds = TaxOffice::all()->pluck('id')->toArray();
    $taxOfficeId = $faker->randomElement($taxOfficeIds);
 
    return [
        'forwarded_to' => $faker->boolean(), 
        'date_forwarded' => Carbon::now(),
        'due_date' => Carbon::now()->subMonths(rand(0, 60))->format('Y-m'), 
        'status' => $faker->boolean(), 
        'user_id' => $userId, 
        'individual_id' => $individualId, 
        'created_by_user_id' => $appId,
        'assessment_type' => $faker->randomElement(DirectAssessment::TYPES),
        'tax_office_id' => $taxOfficeId,
    ];
});

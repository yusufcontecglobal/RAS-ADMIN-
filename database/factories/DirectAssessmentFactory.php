<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Application;
use App\Models\DirectAssessment;
use App\Models\Individual;
use App\User;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(DirectAssessment::class, function (Faker $faker) {

    $individuals = Individual::all();
    $individual = $faker->randomElement($individuals);

    $userIds = User::where('role_id', 8)->pluck('id')->toArray();
    $userId = $faker->randomElement($userIds);

    $grossIncome = $faker->numberBetween(100000, 1000000);
    $totalIncome = $faker->numberBetween((100000 * 2), (1000000 * 2));

    return [
        'taxpayer_id' => $individual->taxpayer_id,

        'due_date' => Carbon::now()->subYear(rand(0, 10))->endOfYear()->format('Y-m-d'),
        'assessment_id' => TokenGenerator::makeAssessmentId(),

        // CALCULATED
        'gross_income'  => $grossIncome,
        'total_income' => $totalIncome,
        'life_assurance' => $faker->numberBetween(1000, 100000),
        'non_taxable_income'  => ($grossIncome / 3),
        'taxable_income'  => $grossIncome - ($grossIncome / 3),
        'amount_due'  => ($grossIncome - ($grossIncome / 3) * 0.3),

        'assessment_type' => 'Normal',

        'individual_id' => $individual->id,
        'created_by' => $userId,
        'created_by_app_id' => Application::where('unique_name', Application::UNIQUE_NAME_INDIVIDUAL)->first()->id,
    ];
});

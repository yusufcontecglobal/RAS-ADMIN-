<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\DARecord;
use App\Models\DirectAssessment;
use App\Models\Individual;
use Faker\Generator as Faker;

$factory->define(DARecord::class, function (Faker $faker) {

    $individuals = Individual::all();
    $individual = $faker->randomElement($individuals);

    $directAssessmentIds = DirectAssessment::all()->pluck('id')->toArray();
    $directAssessmentId = $faker->randomElement($directAssessmentIds);

    return [

        'taxpayer_id'  => $individual->taxpayer_id,
        'direct_assessment_id'  => $directAssessmentId,

        // income

        // ----------------------
        'trade_business_income'  => $faker->numberBetween(1000, 10000),
        'other_income'  => $faker->numberBetween(1000, 10000),
        'terminal_bonus'  => $faker->numberBetween(100, 1000),
        'profit_sharing'  => $faker->numberBetween(100, 1000),

        'employment'  => $faker->numberBetween(1000, 10000),
        'director_fees'  => $faker->numberBetween(100, 1000),
        'contract'  => $faker->numberBetween(100, 1000),
        'commission'  => $faker->numberBetween(100, 1000),

        'consultancy_fee'  => $faker->numberBetween(100, 1000),
        'benefit_of_kind'  => $faker->numberBetween(1000, 10000),
        'allowance'  => $faker->numberBetween(100, 1000),

        //
        // 'dividend'  => $faker->numberBetween(1000, 10000),
        'rent'  => $faker->numberBetween(100, 1000),
        'interest'  => $faker->numberBetween(100, 1000),
        'balancing_charge'  => $faker->numberBetween(1000, 10000),
        'royalty'  => $faker->numberBetween(1000, 10000),

        // deductions
        // ----------------------
        'gratuities'  => $faker->numberBetween(100, 1000),
        'other_deductions'  => $faker->numberBetween(100, 1000),
        'bonus'  => $faker->numberBetween(100, 1000),

        //
        'losses'  => $faker->numberBetween(100, 1000),
        'capital_allowance'  => $faker->numberBetween(100, 1000),
        'balancing_allowance'  => $faker->numberBetween(100, 1000),

        // reliefs
        // ----------------------
        'cra'  => $faker->numberBetween(100, 1000),
        'nhis'  => $faker->numberBetween(100, 1000),
        'life_assurance'  => $faker->numberBetween(100, 1000),
        // 'personal_allowance'  => $faker->numberBetween(100, 1000),
        
        // 'pra'  => $faker->numberBetween(100, 1000),
        'nhf'  => $faker->numberBetween(100, 1000),
        'nps'  => $faker->numberBetween(100, 1000),
        // 'ordinary_share'  => $faker->numberBetween(100, 1000),
    ];
});

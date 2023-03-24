<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Assessment;
use App\Models\Corporate;
use App\Models\Payment;
use Faker\Generator as Faker;

$factory->define(Payment::class, function (Faker $faker) {

    $corporateIds = Corporate::all()->pluck('id')->toArray();
    $corporateId = $faker->randomElement($corporateIds);

    $assessmentIds = Assessment::all()->pluck('id')->toArray();
    $assessmentId = $faker->randomElement($assessmentIds);

    return [
        'corporate_id' => $corporateId,
        'assessment_id' => $assessmentId,
        'amount' => $faker->numberBetween(10000, 1000000),
    ];
});

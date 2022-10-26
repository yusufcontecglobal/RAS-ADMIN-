<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\EconomicActivity;
use Faker\Generator as Faker;

$factory->define(EconomicActivity::class, function (Faker $faker) {
    return [
        'name' => $faker->words(2, true),
    ];
});

<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\IndustrySector;
use Faker\Generator as Faker;

$factory->define(IndustrySector::class, function (Faker $faker) {
    return [
        'name' => $faker->words(2, true),
    ];
});

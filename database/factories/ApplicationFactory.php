<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Application;
use Faker\Generator as Faker;

$factory->define(Application::class, function (Faker $faker) {
    $apps = [
        'Corporate PAYE', 
        'Admin Portal',
        "Individual Assessment",
    ];

    return [
        'name' => $faker->randomElement($apps),
    ];
});


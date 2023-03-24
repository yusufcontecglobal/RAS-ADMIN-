<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Faq;
use Faker\Generator as Faker;

$factory->define(Faq::class, function (Faker $faker) {
    
    $statuses = [0, 1];

    return [
        'question' => $faker->sentence,
        'answer' => $faker->sentence,
        'status' => $faker->randomElement($statuses),
    ];
});

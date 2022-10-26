<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\TaxpayerType;
use Faker\Generator as Faker;

$factory->define(TaxpayerType::class, function (Faker $faker) {
   

    return [
        'name' => $faker->randomElement(TaxpayerType::defaults()),
    ];
});

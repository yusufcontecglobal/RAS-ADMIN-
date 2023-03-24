<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Individual;
use App\Models\TaxOffice;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(Individual::class, function (Faker $faker) {

    $taxOffices = TaxOffice::all();
    $taxOffice = $faker->randomElement($taxOffices);

    return [
        'title' => $faker->title,
        'first_name' => $faker->firstName,
        'surname' => $faker->lastName,
        'email' =>  $faker->unique()->email,
        'bvn' => $faker->unique()->randomNumber(9),
        'tin' => $faker->unique()->randomNumber(9),
        'phone' => $faker->phoneNumber,
        'gender' => $faker->randomElement(['Male', 'Female']),
        'nationality' => 'Nigerian',
        'date_of_birth' =>  Carbon::now()->subMonths(rand(0, 60))->format('Y-m-d'),
        'marital_status' => $faker->randomElement(['Single', 'Married']),
        'occupation' => $faker->randomElement(['Trader', 'Professional', 'Consultant']),
        'home_address' => $faker->address,
        'taxpayer_id' => TokenGenerator::makeTaxpayerId(),
        'tax_office_id' => $taxOffice->id, 
        'created_by_app_id' => $faker->randomElement([2,3,]),
    ];
});

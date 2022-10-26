<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Corporate;
use App\Models\EconomicActivity;
use App\Models\IndustrySector;
use App\Models\TaxOffice;
use App\User;
use Faker\Generator as Faker;

$factory->define(Corporate::class, function (Faker $faker) {

    $industrySectors = IndustrySector::all();
    $industrySector = $faker->randomElement($industrySectors);

    $taxOffices = TaxOffice::all();
    $taxOffice = $faker->randomElement($taxOffices);

    $EconomicActivities = EconomicActivity::all();
    $economicActivity = $faker->randomElement($EconomicActivities);

    return [
        'cac_number' => $taxOffice->id . $faker->unique()->randomNumber(9),
        'company_name' => $faker->company,
        'tin' => $taxOffice->id . $faker->unique()->randomNumber(9),
        'taxpayer_id' => 'CMP' . $taxOffice->id . $faker->unique()->randomNumber(9),
        'phone' => $faker->phoneNumber,
        'phone_2' => $faker->phoneNumber,
        'email' => $faker->unique()->safeEmail,
        'email_2' => $faker->email,
        'contact_address' => $faker->address,
        'industry_sector_id' => $industrySector->id,
        'tax_office_id' => $taxOffice->id,
        'created_by_app_id' => $faker->randomElement([1,2]),
    ];
});

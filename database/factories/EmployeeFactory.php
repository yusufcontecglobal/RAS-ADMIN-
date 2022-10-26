<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Corporate;
use App\Models\Employee;
use App\Services\AppDateUtils;
use App\Services\TokenGenerator;
use Faker\Generator as Faker;

$factory->define(Employee::class, function (Faker $faker) {

    $corporateIds = Corporate::all()->pluck('id')->toArray();
    $corporateId = $faker->randomElement($corporateIds);
    
    return [

        'corporate_id' => $corporateId,
        'status' => 1,
        
        'tin' => $corporateId . $faker->unique()->randomNumber(9),
        'bvn' => $corporateId . $faker->unique()->randomNumber(9),
        'taxpayer_id' => 'CMP' . $corporateId . $faker->unique()->randomNumber(8),
                
        'tax_year' => '2021',
        'tax_month' => '07',
        'start_month' => '01',
        
        'designation' => $faker->word,

        'email' => $faker->safeEmail,
        'phone' => $faker->phoneNumber,
        'title' => $faker->word,
        'first_name' => $faker->firstName,
        'last_name' => $faker->lastName,
        'nationality' => 'Nigerian',

        'start_month' => $faker->randomElement(AppDateUtils::monthNames()),

        'cra' => $faker->numberBetween(100, 1000),
        'nhis' => $faker->numberBetween(100, 1000),
        'nhf' => $faker->numberBetween(100, 1000),
        'pension' => $faker->numberBetween(100, 1000),

        'gross_income' => $faker->numberBetween(100000, 1000000),
        // 'total_income' => $faker->numberBetween((100000 * 2), 10000000),
        // 'life_assurance' => $faker->numberBetween(1000, 100000),

        // 'other_income' => $faker->numberBetween(1000, 100000),  

        'zip_code' => $faker->postcode,
        
    ];
});

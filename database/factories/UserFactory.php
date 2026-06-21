<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Application;
use App\Models\Corporate;
use App\Models\TaxpayerType;
use App\Models\EconomicActivity;
use App\Models\IndustrySector;
use App\Models\Role;
use App\Models\TaxOffice;
use App\User;
use Faker\Generator as Faker;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| Model Factories
|--------------------------------------------------------------------------
|
| This directory should contain each of the model factory definitions for
| your application. Factories provide a convenient way to generate new
| model instances for testing / seeding your application's database.
|
*/


$factory->define(User::class, function (Faker $faker) {

    $applicationIds = Application::all()->pluck('id')->toArray();
    $applicationId = $faker->randomElement($applicationIds);

    $corporateIds = Corporate::all()->pluck('id')->toArray();
    $corporateId = $faker->randomElement($corporateIds);

    $roleIds = Role::all()->pluck('id')->toArray();
    $roleId = $faker->randomElement($roleIds);

    $taxPayerIds = TaxpayerType::all()->pluck('id')->toArray();
    $taxPayerId = $faker->randomElement($taxPayerIds);

    $taxOfficeIds = TaxOffice::all()->pluck('id')->toArray();
    $taxOfficeId = $faker->randomElement($taxOfficeIds);

    return [
        'active' => 1,
        'tax_office_id' => $taxOfficeId,
        'changed_default_password' => 1,
        'taxpayer_type_id' => $taxPayerId,
        'name' => $faker->name,
        'phone' => $faker->phoneNumber,
        'role_id' => $roleId,
        'corporate_id' => $corporateId,
        'email' => $faker->unique()->safeEmail,
        'application_id' => 1,
        'activation_token' => bin2hex(random_bytes(60)),
        'email_verified_at' => now(),
        'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
        'remember_token' => Str::random(10),
        'application_id' => $applicationId,
    ];
});

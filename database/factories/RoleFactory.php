<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Application;
use App\Models\Role;
use Faker\Generator as Faker;

$factory->define(Role::class, function (Faker $faker) {
    $applicationIds = Application::all()->pluck('id')->toArray();
    $applicationId = $faker->randomElement($applicationIds);

    $roles = [
        'corporate_manager', 'corporate_editor', 'corporate_viewer',
    ];

    $roleIds = [1,2,3,4,5,6,7];

    return [
        'name' => $faker->randomElement($roles),
        'reference_id' => $faker->randomElement($roleIds),
        'application_id' => $applicationId,
    ];
});

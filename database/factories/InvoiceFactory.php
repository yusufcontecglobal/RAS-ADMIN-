<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Assessment;
use App\Models\Invoice;
use App\User;
use App\Services\InvoiceUtils;
use App\Services\TokenGenerator;
use Faker\Generator as Faker;

$factory->define(Invoice::class, function (Faker $faker) {

    $assessmentIds = Invoice::all()->pluck('assessment_id')->toArray();
    $assessments = Assessment::whereNotIn('id', $assessmentIds)->get();
    $assessment = $faker->randomElement($assessments);

    if(!$assessment) {
        $assessment = factory(Assessment::class)->create();
    }

    $users = User::all()->pluck('id')->toArray();
    $userId = $faker->randomElement($users);

    return [
        'payment_status' => 0, // 0: not paid, 1: paid, 2: payment attempt failed, ???: others...
        'user_id' => $userId, // user that generated this invoice

        "amount_due" => $assessment->monthly_tax_due,
        "invoice_number" => TokenGenerator::randInt(10),
        "description" => $faker->words(3, true),
        'invoice_preview_url' => $faker->url,
        'payment_url' => $faker->url,
        "payer_id" => TokenGenerator::randInt(4),
        "customer_id" => TokenGenerator::randInt(4),

        "customer_primary_contact_id" => $faker->email,
        "recipient" => $faker->company,
        "email" => $faker->email,
        "phone_number" => $faker->phoneNumber,
        "tin" => TokenGenerator::randInt(10),
        "mda_name" => $faker->word,
        "revenue_head_name" => 'PAYE',
        "external_ref_number" => TokenGenerator::randStr(8),
        "request_reference" => TokenGenerator::randStr(9),
        "is_duplicate_request_reference" => false,

        "is_duplicate_request_reference" => false,
        "assessment_id" => $assessment->id,
        "corporate_id" => $assessment->corporate_id,
    ];
});

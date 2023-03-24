<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */

use App\Models\Application;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\Assessment;
use App\Models\AssessmentRecord;
use App\Models\ScheduleRecord;
use App\User;
use App\Services\AssessmentUtils;
use Carbon\Carbon;
use Faker\Generator as Faker;

$factory->define(AssessmentRecord::class, function (Faker $faker) {

    $assessments = Assessment::all();
    $assessment = $faker->randomElement($assessments);

    $employees = Employee::where('corporate_id', $assessment->corporate_id)->get();
    $employee = $faker->randomElement($employees);

    // record exists?
    $record = AssessmentRecord::where([
        'employee_id' => $employee->id,
        'assessment_id' => $assessment->id,
    ])->first();

    if($record) {
        return [];
    }

    $scheduleRecord = new ScheduleRecord();
    $scheduleRecord->gross_income = $employee->gross_income;
    $scheduleRecord->total_income = $employee->total_income;
    $scheduleRecord->life_assurance = $employee->life_assurance;
    $scheduleRecord->pension = $employee->pension;
    $scheduleRecord->nhf = $employee->nhf;
    $scheduleRecord->nhis = $employee->nhis;
    $scheduleRecord->cra = $employee->cra;

    // act
    $assessmentUtils = new AssessmentUtils($scheduleRecord);

    return [
        'employee_id' => $employee->id, 
        'assessment_id' => $assessment->id,

        'cra' => $faker->numberBetween(100, 1000),
        'nhis' => $faker->numberBetween(100, 1000),
        'nhf' => $faker->numberBetween(100, 1000),
        'pension' => $faker->numberBetween(100, 1000),

        'gross_income' => $faker->numberBetween(100000, 1000000),
        'total_income' => $faker->numberBetween(1000000, 10000000),
        'life_assurance' => $faker->numberBetween(10000, 100000),

        'nontaxable_income' => $assessmentUtils->getNonTaxableIncome(),
        'taxable_income' => $assessmentUtils->getTaxableIncome(),
        'monthly_tax_due' => $assessmentUtils->getMontlyTaxDue(),
    ];
});

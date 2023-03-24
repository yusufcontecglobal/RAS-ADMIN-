<?php

use Database\Seeders\MasterDataSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{

    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->call([ // NOTE: The order of seeding matter

            // ApplicationTableSeeder::class,
            // UserTableSeeder::class,  
            // CorporateTableSeeder::class,
            // EmployeeTableSeeder::class,
            // ScheduleTableSeeder::class,
            // ScheduleRecordTableSeeder::class,
            // AssessmentTableSeeder::class,
            // AssessmentRecordTableSeeder::class,

            // IndividualTableSeeder::class,
            // DirectAssessmentTableSeeder::class,

            // InvoiceTableSeeder::class,
            MasterDataSeeder::class,
        ]);
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Assessment;
use App\Models\DirectAssessment;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SetOverdueAssessment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assessment:set-overdue';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check the assessments table and update payment status to overdu for items that are overdue';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {

        // get the overdues IDs
        $assessments = DirectAssessment::where([
            'payment_status' => 0
        ])->get();
        
        $overdueIds = [];
        foreach($assessments as $assessment) {
                $tenthNextMonthFromDueDate = $assessment->due_date->addMonth()->startOfMonth()->addDays(9);
                
                if(Carbon::now()->gt($tenthNextMonthFromDueDate)) {
                    $overdueIds[] = $assessment->id;
                }
        }

        // update all in one query
        $countDirectAssessment = DirectAssessment::whereIn('id', $overdueIds)->update(['payment_status' => 2]);

        $this->info('Count: ' . $countDirectAssessment . '. '. $countDirectAssessment . ' Direct Assessment payments statuses set to overdue.');


        // Monthly assessment
        // $assessments = Assessment::where([
        //     'payment_status' => 0
        // ])->get();
        
        // $overdueIds = [];
        // foreach($assessments as $assessment) {
        //         $tenthNextMonthFromDueDate = $assessment->due_date->addMonth()->startOfMonth()->addDays(9);
                
        //         if(Carbon::now()->gt($tenthNextMonthFromDueDate)) {
        //             $overdueIds[] = $assessment->id;
        //         }
        // }

        // // update all in one query
        // $countMonthlyAssessment = Assessment::whereIn('id', $overdueIds)->update(['payment_status' => 2]);

        // $this->info('Count: ' . $countMonthlyAssessment . '. '. $countMonthlyAssessment . ' Monthly Assessment payments statuses set to overdue.');


        return 0;
    }
}

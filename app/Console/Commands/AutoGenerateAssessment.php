<?php

namespace App\Console\Commands;

use App\Services\ScheduledTaskUtils;
use App\Services\InvoiceUtils;
use App\Services\ScheduleUtils;
use Illuminate\Console\Command;


class AutoGenerateAssessment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'assessment:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically generate assessment for taxpayers.';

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
        $status = ScheduleUtils::autoGeneratePayeScheduleAndAssessment();

        ScheduledTaskUtils::saveTaskResult($this->signature, $this->description, $status);

        if($status) {
            $this->info('Auto create assessment executed succefully.');
        } else {
            $this->info('Auto create assessment failed.');
        }
        
        return $status;
    }
}

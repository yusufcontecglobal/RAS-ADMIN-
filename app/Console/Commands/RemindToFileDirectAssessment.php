<?php

namespace App\Console\Commands;

use App\Services\ReminderUtils;
use App\Services\ScheduledTaskUtils;
use Illuminate\Console\Command;

class RemindToFileDirectAssessment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'directassessment:remind';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminder to taxpayer about unpaid direct assessment.';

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
        $status = ReminderUtils::remindToFileDirectAssessment();

        ScheduledTaskUtils::saveTaskResult($this->signature, $this->description, $status);

        if($status) {
            $this->info('Remind to file direct assessment executed succefully.');
        } else {
            $this->info('Remind to file direct assessment failed.');
        }
        
        return $status;
    }
}

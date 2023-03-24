<?php

namespace App\Console\Commands;

use App\Services\ReminderUtils;
use App\Services\ScheduledTaskUtils;
use Illuminate\Console\Command;

class RemindToFilePayeAssessment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'payessessment:remind';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remind to file PAYE assessment.';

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
        $status = ReminderUtils::remindToFilePayeAssessment();

        ScheduledTaskUtils::saveTaskResult($this->signature, $this->description, $status);

        if($status) {
            $this->info('Reminder to file assessment successful.');
        } else {
            $this->info('Reminder to file assessment failed.');
        }
        
        return $status;
    }
}

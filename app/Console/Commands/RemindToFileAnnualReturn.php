<?php

namespace App\Console\Commands;

use App\Services\ReminderUtils;
use App\Services\ScheduledTaskUtils;
use Illuminate\Console\Command;

class RemindToFileAnnualReturn extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'annualreturn:remind';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remind taxpayer to file annual returns.';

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
        $status = ReminderUtils::remindToFileAnnualReturn();

        ScheduledTaskUtils::saveTaskResult($this->signature, $this->description, $status);

        if($status) {
            $this->info('Reminder to file annual return successful.');
        } else {
            $this->info('Reminder to file annual return failed.');
        }
        
        return $status;
    }
}

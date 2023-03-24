<?php

namespace App\Console\Commands;

use App\Services\ReminderUtils;
use App\Services\ScheduledTaskUtils;
use Illuminate\Console\Command;

class RemindToFileAnnualProjection extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'annualprojection:remind';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Remind taxpayer to file annual projection.';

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
        $status = ReminderUtils::remindToFileAnnualProjection();

        ScheduledTaskUtils::saveTaskResult($this->signature, $this->description, $status);

        if($status) {
            $this->info('Reminder to file annual projection successful.');
        } else {
            $this->info('Reminder to file annual projection failed.');
        }
        
        return $status;
    }
}

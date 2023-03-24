<?php

namespace App\Console\Commands;

use App\Services\ReminderUtils;
use App\Services\ScheduledTaskUtils;
use Illuminate\Console\Command;

class RemindOfUnpaidInvoice extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'unpaidinvoice:remind';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Unpaid invoice reminder';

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
        $status = ReminderUtils::remindOfUnpaidInvoice();

        ScheduledTaskUtils::saveTaskResult($this->signature, $this->description, $status);

        if($status) {
            $this->info('Unpaid invoice reminder executed succefully.');
        } else {
            $this->info('Unpaid invoice reminder failed.');
        }
        
        return $status;
    }
}

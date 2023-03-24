<?php

namespace App\Console\Commands;

use App\Services\InvoiceUtils;
use App\Services\ScheduledTaskUtils;
use Illuminate\Console\Command;

class AutoGenerateInvoice extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoice:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automaticallu generate invoice for assessments.';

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
        $status = InvoiceUtils::autoGeneratePayeAssessmentInvoice();

        ScheduledTaskUtils::saveTaskResult($this->signature, $this->description, $status); 

        if($status) {
            $this->info('Auto create invoice executed succefully.');
        } else {
            $this->info('Auto create invoice failed.');
        }

        return $status;
    }
}

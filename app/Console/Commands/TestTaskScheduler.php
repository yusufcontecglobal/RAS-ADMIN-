<?php

namespace App\Console\Commands;

use App\Services\AppHttpUtils;
use App\Services\DummyService;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class TestTaskScheduler extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'taskscheduler:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command for testing task scheduler';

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

        info('---------------Test Scheduler---------------');

        $emails = [

        ];

        foreach($emails as $email) {
            Mail::send([], [], function ($message) use ($email) {
                $message->to($email)
                  ->subject('RAS TestTaskScheduler')
                  ->setBody('<h3>Howdy!</h3><p>If you are getting this email, it means the cron job and task schedukers are working.</p><p><strong>Remove the test codes/emails to stop getting this email.</strong></p>', 'text/html'); // for HTML rich messages
              });
        }

        $responseMessage = 'TestTaskScheduler finished execution at: ' . Carbon::now()->toString();
        $res = AppHttpUtils::responseStructure($responseMessage, true, null);
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $res, 'Test TestTaskScheduler'));
        
        return 0;
    }
}
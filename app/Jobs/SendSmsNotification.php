<?php

namespace App\Jobs;

use App\Services\SmsUtils;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendSmsNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 5;

    protected $assessmentData;


    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(array $assessmentData)
    {
        $this->assessmentData = $assessmentData;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        SmsUtils::sendSms(
            $this->assessmentData['mobile_number'],
            $this->assessmentData['template_name'],
            array_merge($this->assessmentData['message_body_substitues'], [
                'url' => url(config('const.appHomeUrl')),
            ]),
        );
    }
}

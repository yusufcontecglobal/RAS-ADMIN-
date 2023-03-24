<?php

namespace App\Jobs;

use App\Services\EmailUtils;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendEmailsToNewCorporates implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 5;

    protected $corporatesAndUsersToEmail;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($corporatesAndUsersToEmail)
    {
        $this->corporatesAndUsersToEmail = $corporatesAndUsersToEmail;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        foreach($this->corporatesAndUsersToEmail as $corporateUser) {
            $sendEmail = EmailUtils::sendEmail(
                config('mail.from.address'),
                $corporateUser['user']->email,
                'account_confirmation',
                [
                    'name' => $corporateUser['corporate']->company_name,
                    'link_login' => url('api/auth/signup/activate/' . $corporateUser['user']->activation_token),
                    'link_notification_options' =>  url(config('const.appHomeUrl')),
                    'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                    'image_1' => 'images/email/logo.jpg',
                    'image_2' => 'images/email/banner.jpg',
                    'image_3' => 'images/email/login.png'
                ]
            );
        }
    }
}

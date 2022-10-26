<?php

namespace App\Jobs;

use App\Services\EmailUtils;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendEmailsToNewIndividuals implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 5;

    protected $individualsAndUsersToEmail;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($individualsAndUsersToEmail)
    {
        $this->individualsAndUsersToEmail = $individualsAndUsersToEmail;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        foreach($this->individualsAndUsersToEmail as $individualUser) {
            $sendEmail = EmailUtils::sendEmail(
                config('mail.from.address'),
                $individualUser['user']->email,
                'account_confirmation',
                [
                    'name' => $individualUser['individual']->first_name,
                    'link_login' => url('api/auth/signup/activate/' . $individualUser['user']->activation_token),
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

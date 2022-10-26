<?php

namespace App\Jobs;

use App\Models\Role;
use App\Models\DASchedule;

use App\User;
use App\Services\EmailUtils;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DASendScheduleQueueEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 5;

    protected DASchedule $dASchedule;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(DASchedule $dASchedule)
    {
        $this->dASchedule = $dASchedule;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {      
        // get user roles the schedule was forwarded to
        $users = null;
        $role = null;

        if($this->dASchedule->forwarded_to === Role::TO_EDITOR) {
            $role = Role::where('name', 'revenue_editor')->first();
        } elseif($this->dASchedule->forwarded_to === Role::TO_MANAGER) {
            $role = Role::where('name', 'revenue_manager')->first();
        }

        if($role) {
            $users = User::where([
                'tax_office_id' => $this->dASchedule->tax_office_id,
                'role_id' => $role->id,
            ])->get();
        }

        $dueDate = Carbon::parse($this->dASchedule->due_date)->format('Y');

        if($users) {
            foreach($users as $receipient) {                
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $receipient->email,
                    'schedule_forwarded',
                    [
                        'name' => $receipient->name,
                        'taxpayer_id' => $this->dASchedule->individual->taxpayer_id,
                        'due_date' => $dueDate,
                        'link_login' => config('const.appHomeUrl'),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );
            }
        }
    }
}

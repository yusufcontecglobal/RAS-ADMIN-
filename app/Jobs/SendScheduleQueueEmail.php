<?php

namespace App\Jobs;

use App\Models\Role;
use App\Models\ScheduleJobDataList;
use App\Models\ScheduleTypes;
use App\User;
use App\Services\EmailUtils;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendScheduleQueueEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 5;
    
    protected ScheduleJobDataList $scheduleJobDataList;
    protected int $scheduleType;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(ScheduleJobDataList $scheduleJobDataList, int $scheduleType)
    {
        $this->scheduleJobDataList = $scheduleJobDataList;
        $this->scheduleType = $scheduleType;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {

        foreach($this->scheduleJobDataList->getData() as $scheduleJobData) {
                
            // get user/roles the schedule was forwarded to
            $users = null;
            $role = null;

            if($scheduleJobData->getSchedule()->forwarded_to === Role::TO_EDITOR) {
                if($scheduleJobData->getUser()->actingForCorporate()) {
                    $role = Role::where('name', 'corporate_editor')->first();
                } elseif($scheduleJobData->getUser()->actingForRevenue()) {
                    $role = Role::where('name', 'revenue_editor')->first();
                }
            } elseif($scheduleJobData->getSchedule()->forwarded_to === Role::TO_MANAGER) {
                if($scheduleJobData->getUser()->actingForCorporate()) {
                    $role = Role::where('name', 'corporate_manager')->first();
                } elseif($scheduleJobData->getUser()->actingForRevenue()) {
                    $role = Role::where('name', 'revenue_manager')->first();
                }
            }

            if($role) {
                if($scheduleJobData->getUser()->actingForRevenue()) {
                    $users = User::where([
                        'tax_office_id' => $scheduleJobData->getCorporate()->tax_office_id,
                        'role_id' => $role->id
                    ])->get();
                } else {
                    $users = User::where([
                        'corporate_id' => $scheduleJobData->getCorporate()->id,
                        'role_id' => $role->id
                    ])->get();
                }
            }

            $templateName = 'schedule_forwarded';
            $dueDate = Carbon::parse($scheduleJobData->getSchedule()->due_date)->format('F Y');
            if($this->scheduleType === ScheduleTypes::ANNUALE_RETURN_SCHEDULE) {
                $templateName = 'annual_schedule_forwarded';
                $dueDate = Carbon::parse($scheduleJobData->getSchedule()->due_date)->format('Y');
            }

            if($users) {
                foreach($users as $receipient) {
                    EmailUtils::sendEmail(
                        config('mail.from.address'),
                        $receipient->email,
                        $templateName,
                        [
                            'name' => $receipient->name,
                            'taxpayer_id' => $scheduleJobData->getCorporate()->taxpayer_id,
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
}

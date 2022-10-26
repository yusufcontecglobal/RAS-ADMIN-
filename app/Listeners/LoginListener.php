<?php

namespace App\Listeners;

use App\Events\LoginSuccess;
use App\Models\Timeline;
use App\Models\UserAgent;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Jenssegers\Agent\Agent;

class LoginListener
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  LoginSuccess  $event
     * @return void
     */
    public function handle(LoginSuccess $event)
    {
        $user = $event->user;

        $agent = new Agent();
        UserAgent::create([
            'device_type' => ($agent->isMobile() ? "Mobile" : ($agent->isTablet() ? "Table" : ($agent->isDesktop() ? "Desktop" : "Other"))),
            'device_name' => $agent->device() ? $agent->device() : "Other",
            'platform' => $agent->platform() ? $agent->platform() : "Other",
            'browser' => $agent->browser() ? $agent->browser() : "Other",
            'is_robot' => $agent->isRobot(),
            'user_id' => $user->id,
        ]);

        Timeline::create([
            'title' => $user->name . ' logged in',
            'user_id' => $user->id,
            'tax_office_id' => $user->tax_office_id,
            'corporate_id' => $user->corporate_id,
            'role_id' => auth()->user()->role_id,
            'application_id' => auth()->user()->application_id,
        ]);
    }
}

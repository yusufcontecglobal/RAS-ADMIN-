<?php

namespace App\Listeners;

use App\Events\AnnualReturnScheduleEvent;
use App\Models\Timeline;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class AnnualReturnScheduleListener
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
     * @param  AnnualReturnScheduleEvent  $event
     * @return void
     */
    public function handle(AnnualReturnScheduleEvent $event)
    {

        $annualReturnSchedule = $event->annualReturnSchedule;
        $user = $event->user;

        Timeline::create([
            'title' => auth()->user()->name . ' forwarded annual returns schedule',
            'user_id' => auth()->id(),
            'corporate_id' => $annualReturnSchedule->corporate_id,
            'tax_office_id' => $user->tax_office_id,

            'role_id' => auth()->user()->role_id,
            'application_id' => auth()->user()->application_id,
        ]);

    }
}

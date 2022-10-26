<?php

namespace App\Providers;

use App\Events\AnnualReturnScheduleEvent;
use App\Events\LoginSuccess;
use App\Listeners\AnnualReturnScheduleListener;
use App\Listeners\LoginListener;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        LoginSuccess::class => [
            LoginListener::class,
        ],
        AnnualReturnScheduleEvent::class => [
            AnnualReturnScheduleListener::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        
    }
}

<?php

namespace App\Providers;

use App\Models\Corporate;
use App\Models\Employee;
use App\Models\Individual;
use App\Models\Wallet;
use App\Models\WalletLog;
use App\Observers\CorporateObserver;
use App\Observers\EmployeeObserver;
use App\Observers\IndividualObserver;
use App\Observers\UserObserver;
use App\Observers\WalletLogObserver;
use App\User;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Validator;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot() {
        //Add this custom validation rule.
        Validator::extend('alpha_spaces', function ($attribute, $value) {

            // This will only accept alpha and spaces. 
            // If you want to accept hyphens use: /^[\pL\s-]+$/u.
            return preg_match('/^[\pL\s]+$/u', $value);
        });

        // Register observers
        Corporate::observe(CorporateObserver::class);
        Individual::observe(IndividualObserver::class);
        User::observe(UserObserver::class);
        Employee::observe(EmployeeObserver::class);
        WalletLog::observe(WalletLogObserver::class);
    }

}

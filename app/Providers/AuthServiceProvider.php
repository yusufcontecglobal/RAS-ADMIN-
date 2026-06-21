<?php

namespace App\Providers;

use App\Models\AnnualReturn;
use App\Models\Assessment;
use App\Models\Business;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\Individual;
use App\Models\Land;
use App\Models\ReassessmentAppeal;
use App\Models\Wallet;
use App\Policies\AnnualReturnPolicy;
use App\Policies\AssessmentPolicy;
use App\Policies\BusinessPolicy;
use App\Policies\CorporatePolicy;
use App\Policies\EmployeePolicy;
use App\Policies\IndividualPolicy;
use App\Policies\LandPolicy;
use App\Policies\ReassessmentAppealPolicy;
use App\Policies\UserPolicy;
use App\Policies\WalletPolicy;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Laravel\Passport\Passport;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array
     */
    protected $policies = [
        User::class => UserPolicy::class,
        Employee::class => EmployeePolicy::class,
        Corporate::class => CorporatePolicy::class,
        Individual::class => IndividualPolicy::class,
        Assessment::class => AssessmentPolicy::class,
        AnnualReturn::class => AnnualReturnPolicy::class,
        ReassessmentAppeal::class => ReassessmentAppealPolicy::class,
        Business::class => BusinessPolicy::class,
        Land::class => LandPolicy::class,
        Wallet::class => WalletPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Passport::loadKeysFrom(str_replace('\\', '/', storage_path()));

        // for API auth
        Passport::routes();
        Passport::personalAccessTokensExpireIn(Carbon::now()->addMinutes(config('const.personal_token_expires_in')));
        // Passport::refreshTokensExpireIn(Carbon::now()->addWeek(config('const.refresh_token_expires_in')));

        Passport::tokensCan([
            'get-payments' => 'Get payment records',
            'get-invoices' => 'Get invoice records',
        ]);

        Passport::setDefaultScope([
            'get-payments',
        ]);
    }
}

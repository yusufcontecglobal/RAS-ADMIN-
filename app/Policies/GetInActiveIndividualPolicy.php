<?php

namespace App\Policies;

use App\Services\AuthUitls;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class GetInActiveIndividualPolicy
{
    use HandlesAuthorization;

    /**
     * Create a new policy instance.
     *
     * @return void
     */

    public function getInActive(User $user){

        $passes = ($user->actingForRevenue() && ($user->hasRole('revenue_manager') || $user->hasRole('revenue_super_admin') || $user->hasRole('revenue_editor')));

        return $passes ? true : Response::deny(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
    }
}

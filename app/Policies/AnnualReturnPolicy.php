<?php

namespace App\Policies;

use App\Models\AnnualReturn;
use App\Models\Application;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AnnualReturnPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function viewAny(User $user)
    {
        //
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\AnnualReturn  $annualReturn
     * @return mixed
     */
    public function view(User $user, AnnualReturn $annualReturn)
    {
        //
    }

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        return $user->hasRole('corporate_manager') || $user->hasRole('revenue_manager');
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\AnnualReturn  $annualReturn
     * @return mixed
     */
    public function update(User $user, AnnualReturn $annualReturn)
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\AnnualReturn  $annualReturn
     * @return mixed
     */
    public function delete(User $user, AnnualReturn $annualReturn)
    {
        //
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\AnnualReturn  $annualReturn
     * @return mixed
     */
    public function restore(User $user, AnnualReturn $annualReturn)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\AnnualReturn  $annualReturn
     * @return mixed
     */
    public function forceDelete(User $user, AnnualReturn $annualReturn)
    {
        //
    }
}

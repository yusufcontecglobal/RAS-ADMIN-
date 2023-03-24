<?php

namespace App\Policies;

use App\Models\Individual;
use App\Services\AuthUitls;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class IndividualPolicy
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
     * @param  \App\Models\Individual  $individual
     * @return mixed
     */
    public function view(User $user, Individual $individual)
    {
        $hasAccess = ($user->actingForIndividual() && $user->individual_id === $individual->id) || 
               ($user->actingForRevenue() && $user->tax_office_id === $individual->tax_office_id);

        return $hasAccess ? true : Response::deny(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
    }

    /**
     * Determine whether the user can create models.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function create(User $user)
    {
        //
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Individual  $individual
     * @return mixed
     */
    public function update(User $user, Individual $individual)
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Individual  $individual
     * @return mixed
     */
    public function delete(User $user, Individual $individual)
    {
        //
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Individual  $individual
     * @return mixed
     */
    public function restore(User $user, Individual $individual)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Individual  $individual
     * @return mixed
     */
    public function forceDelete(User $user, Individual $individual)
    {
        //
    }
}

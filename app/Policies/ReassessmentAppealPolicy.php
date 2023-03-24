<?php

namespace App\Policies;

use App\Models\ReassessmentAppeal;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReassessmentAppealPolicy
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
     * @param  \App\Models\ReassessmentAppeal  $reassessmentAppeal
     * @return mixed
     */
    public function view(User $user, ReassessmentAppeal $reassessmentAppeal)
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
        return $user->hasRole('revenue_editor') || $user->hasRole('revenue_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_manager');
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\ReassessmentAppeal  $reassessmentAppeal
     * @return mixed
     */
    public function update(User $user, ReassessmentAppeal $reassessmentAppeal)
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\ReassessmentAppeal  $reassessmentAppeal
     * @return mixed
     */
    public function delete(User $user, ReassessmentAppeal $reassessmentAppeal)
    {
        //
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\ReassessmentAppeal  $reassessmentAppeal
     * @return mixed
     */
    public function restore(User $user, ReassessmentAppeal $reassessmentAppeal)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\ReassessmentAppeal  $reassessmentAppeal
     * @return mixed
     */
    public function forceDelete(User $user, ReassessmentAppeal $reassessmentAppeal)
    {
        //
    }

}

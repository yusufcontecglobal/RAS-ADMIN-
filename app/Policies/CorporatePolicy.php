<?php

namespace App\Policies;

use App\Models\Corporate;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

use function Complex\theta;

class CorporatePolicy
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
        return $user->actingForRevenue();
    }

    /**
     * Determine whether the user can view the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Corporate  $corporate
     * @return mixed
     */
    public function view(User $user, Corporate $corporate)
    {        
        $hasAccess = false;
    
        if($user->actingForCorporate() && $user->corporate_id === $corporate->id) {
            $hasAccess = true;
        }
        elseif($user->actingForRevenue()){
            if($user->hasRole('revenue_super_admin') || $user->hasRole('executive_chairman')){
            $hasAccess=true;
            }elseif(!($user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) && $user->tax_office_id === $corporate->tax_office_id){
                $hasAccess = true;
        }
    }
    //    else($user->actingForRevenue() && $user->hasRole('super_admin'));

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
        return $user->hasRole('revenue_editor');
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Corporate  $corporate
     * @return mixed
     */
    public function update(User $user, Corporate $corporate)
    {
        $hasAccess = ($user->hasRole('corporate_editor') && $user->corporate_id === $corporate->id) || 
               ($user->hasRole('revenue_editor') && $user->tax_office_id === $corporate->tax_office_id);

        return $hasAccess ? true : Response::deny(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
    }

    /**
     * Determine whether the user can update the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Corporate  $corporate
     * @return mixed
     */
    public function createEmployee(User $user, Corporate $corporate)
    {
        $hasAccess = ($user->hasRole('corporate_editor') && $user->corporate_id === $corporate->id) || 
               ($user->hasRole('revenue_editor') && $user->tax_office_id === $corporate->tax_office_id);

        return $hasAccess ? true : Response::deny(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Corporate  $corporate
     * @return mixed
     */
    public function delete(User $user, Corporate $corporate)
    {
        $hasAccess = ($user->hasRole('corporate_editor') && $user->corporate_id === $corporate->id) || 
               ($user->hasRole('revenue_editor') && $user->tax_office_id === $corporate->tax_office_id);

        return $hasAccess ? true : Response::deny(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Corporate  $corporate
     * @return mixed
     */
    public function restore(User $user, Corporate $corporate)
    {
        $hasAccess = ($user->hasRole('corporate_editor') && $user->corporate_id === $corporate->id) || 
               ($user->hasRole('revenue_editor') && $user->tax_office_id === $corporate->tax_office_id);

        return $hasAccess ? true : Response::deny(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Corporate  $corporate
     * @return mixed
     */
    public function forceDelete(User $user, Corporate $corporate)
    {
        return false;
    }
}

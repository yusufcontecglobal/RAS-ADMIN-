<?php

namespace App\Policies;

use App\Models\AssetTaxpayer;
use App\Models\Business;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class BusinessPolicy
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
     * @param  \App\Models\Business  $business
     * @return mixed
     */
    public function view(User $user, Business $business)
    {
        $passes = false;

        if($user->actingForRevenue()) {
            $passes = true;
        } elseif($user->actingForCorporate()) {
            $passes = AssetTaxpayer::where([
                'corporate_id' => $user->corporate_id,
                'business_id' => $business->id,
            ])->exists();
        } elseif($user->actingForIndividual()) {
            $passes = AssetTaxpayer::where([
                'individual_id' => $user->individual_id,
                'business_id' => $business->id,
            ])->exists();
        }

        // if($business->link_status === AssetTaxpayer::ASSET_LINKING_STATUS_LINKED) {
        //     if($user->actingForRevenue() ) {
        //         $passes = AssetService::assetLinkIfUserCanAccessBusiness($business->id) 
        //             ? true
        //             : Response::deny(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);   
        //     }
        // }

        return $passes;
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
     * @param  \App\Models\Business  $business
     * @return mixed
     */
    public function update(User $user, Business $business)
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Business  $business
     * @return mixed
     */
    public function delete(User $user, Business $business)
    {
        //
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Business  $business
     * @return mixed
     */
    public function restore(User $user, Business $business)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Business  $business
     * @return mixed
     */
    public function forceDelete(User $user, Business $business)
    {
        //
    }
}

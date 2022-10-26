<?php

namespace App\Policies;

use App\Models\AssetTaxpayer;
use App\Models\Land;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

class LandPolicy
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
     * @param  \App\Models\Land  $land
     * @return mixed
     */
    public function view(User $user, Land $land)
    {
        $passes = false;

        if($user->actingForRevenue()) {
            $passes = true;
        } elseif($user->actingForCorporate()) {
            $passes = AssetTaxpayer::where([
                'corporate_id' => $user->corporate_id,
                'land_id' => $land->id,
            ])->exists();
        } elseif($user->actingForIndividual()) {
            $passes = AssetTaxpayer::where([
                'individual_id' => $user->individual_id,
                'land_id' => $land->id,
            ])->exists();
        }

        // if($land->link_status === AssetTaxpayer::ASSET_LINKING_STATUS_LINKED) {
        //     if($user->actingForRevenue() ) {
        //         $passes = AssetService::userAndLandBelongToSameTaxOffice($land->id) 
        //         ? true
        //         : Response::deny(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);  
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
     * @param  \App\Models\Land  $land
     * @return mixed
     */
    public function update(User $user, Land $land)
    {
        //
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Land  $land
     * @return mixed
     */
    public function delete(User $user, Land $land)
    {
        //
    }

    /**
     * Determine whether the user can restore the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Land  $land
     * @return mixed
     */
    public function restore(User $user, Land $land)
    {
        //
    }

    /**
     * Determine whether the user can permanently delete the model.
     *
     * @param  \App\User  $user
     * @param  \App\Models\Land  $land
     * @return mixed
     */
    public function forceDelete(User $user, Land $land)
    {
        //
    }
}

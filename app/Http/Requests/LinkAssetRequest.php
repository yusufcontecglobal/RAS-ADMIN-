<?php

namespace App\Http\Requests;

use App\User;
use Illuminate\Foundation\Http\FormRequest;

class LinkAssetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $user = User::find(auth()->id());

        return $user->hasRole('revenue_editor') || 
               $user->hasRole('revenue_manager') ||
               $user->hasRole('corporate_manager') || 
               $user->hasRole('corporate_editor') || 
               $user->hasRole('individual_user');
    }

     /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        $user = User::find(auth()->id());

        if ($user->actingForCorporate()) {
            $this->merge([
                'corporate_id' => $user->corporate_id,
            ]);
        } elseif ($user->actingForIndividual()) {
            $this->merge([
                'individual_id' => $user->individual_id,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {

        $user = User::find(auth()->id());

        $rules = [
            'business_id' => 'required_without_all:land_id,vehicle_id,building_id|integer|exists:businesses,id',
            'land_id' => 'required_without_all:business_id,vehicle_id,building_id|integer|exists:lands,id',
            'vehicle_id' => 'required_without_all:business_id,land_id,building_id|integer|exists:vehicles,id',
            'building_id' => 'required_without_all:business_id,land_id,vehicle_id|integer|exists:buildings,id',
            'taxpayer_role_id' => 'required|integer|exists:taxpayer_roles,id',
        ];

        if($user->actingForCorporate()) {
            $rules = array_merge($rules, [
                'corporate_id' => 'required|integer|exists:corporates,id',
            ]);
        } elseif($user->actingForIndividual()) {
            $rules = array_merge($rules, [
                'individual_id' => 'required|integer|exists:individuals,id',
            ]);
        } else {
            $rules = array_merge($rules, [
                'individual_id' => 'nullable|required_without:corporate_id|integer|exists:individuals,id',
                'corporate_id' => 'nullable|required_without:individual_id|integer|exists:corporates,id',
            ]);
        }

        return $rules;
    }
}

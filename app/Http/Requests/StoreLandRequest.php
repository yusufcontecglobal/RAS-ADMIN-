<?php

namespace App\Http\Requests;

use App\Models\Corporate;
use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLandRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $passes = true;

        $user = User::find(auth()->id());
        if($this->corporate_id) {
            $corporate = Corporate::find($this->corporate_id);
            $passes = $user->tax_office_id === $corporate->tax_office_id;
        }

        $passes = $user->hasRole('revenue_manager') || 
               $user->hasRole('revenue_editor') || 
               $user->hasRole('corporate_manager') || 
               $user->hasRole('corporate_editor') || 
               $user->hasRole('individual_user');

        return $passes;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        // asset relationship with taxpayer
        $user = User::find(auth()->id());

        if($user->actingForCorporate()) {
            $this->merge([
                'corporate_id' => $user->corporate_id,
            ]);
        } elseif($user->actingForIndividual()) {
            $this->merge([
                'individual_id' => $user->individual_id,
            ]);
        } elseif($user->actingForRevenue()) {
            
        }
    }


    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'taxpayer_role_id' => 'required|integer|exists:taxpayer_roles,id',

            'land_name' => 'required|string',
            'house_number' => 'required|string',
            'street_name' => 'required|string',
            'off_street_name' => 'required|string',

            // 'taxpayer_role_id'        => ['required', 'integer', 'exists:taxpayer_roles,id'],
            'asset_type_id'        => ['required', 'integer', 'exists:asset_types,id'],
            'lga_id'                   => ['required', 'integer', 'exists:lgas,id'],
            'town_id'                   => ['required', 'integer', 'exists:towns,id'],
            // 'location_id'                   => ['required', 'integer', 'exists:locations,id'],

            'ward_id' => 'required|integer|exists:wards,id',

            'land_ownership_id' => 'required|integer|exists:land_ownerships,id',
            'land_purpose_id' => 'required|integer|exists:land_purposes,id',
            'land_occupancy_type_id' => 'required|integer|exists:land_occupancies,id',
            'land_allocation_type_id' => 'required|integer|exists:land_allocation_types,id',
            'zone_code_id' => 'required|integer|exists:asset_zones,id',

            'land_measurement' => 'required|numeric|min:1',
            // 'zone' => 'required|numeric|min:0',
            'co_ref_number' => 'nullable|string|min:0',
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',

            'corporate_id'                   => ['nullable', 'integer', 'exists:corporates,id'],
            'individual_id'                   => ['nullable', 'integer', 'exists:individuals,id'],

            // asset relationship with taxpayer
            'taxpayer_role_id' => [
                Rule::requiredIf($this->corporate_id || $this->individual_id),
                'integer', 
                'exists:taxpayer_roles,id'
            ]
        ];
    }
}

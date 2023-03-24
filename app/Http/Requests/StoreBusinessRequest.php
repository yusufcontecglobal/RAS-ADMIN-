<?php

namespace App\Http\Requests;

use App\Models\BusinessMobility;
use App\Models\BusinessSize;
use App\Models\BusinessStatus;
use App\Models\BusinessType;
use App\Models\Corporate;
use App\Models\Individual;
use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBusinessRequest extends FormRequest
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
        } elseif($this->individual_id) {
            $individual = Individual::find($this->individual_id);
            $passes = $user->tax_office_id === $individual->tax_office_id;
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
            'business_size'             => ['nullable', 'string', Rule::in(BusinessSize::ALL)],
            'business_operation'        => ['nullable', 'string'],
            'business_name'             => ['required', 'string'],
            'contact_name'              => ['required', 'string'],
            
            'phone_number'              => ['required', 'string'],
            'business_address'          => ['required', 'string'],
            'business_status'           => ['required', 'string', Rule::in(BusinessStatus::ALL)],
            'business_type'             => ['required', 'integer', 'exists:business_types,id' ],
            // 'business_type'             => ['required', 'string', Rule::in(BusinessType::ALL)],
            // 'business_mobility'         => ['required', 'string', Rule::in(BusinessMobility::ALL)],
            'business_mobility'         => ['required', 'integer', 'exists:business_mobilities,id'],

            'asset_type_id'        => ['required', 'integer', 'exists:asset_types,id'],
            'industry_sector_id'        => ['required', 'integer', 'exists:industry_sectors,id'],
            'industry_subsector_id'    => ['required', 'integer', 'exists:industry_subsectors,id'],
            'town_id'                   => ['required', 'integer', 'exists:towns,id'],
            'lga_id'                   => ['required', 'integer', 'exists:lgas,id'],
            // 'location_id'                   => ['required', 'integer', 'exists:locations,id'],
            'ward_id'                   => ['integer', 'exists:wards,id'],
            'corporate_id'                   => ['nullable', 'integer', 'exists:corporates,id'],
            'individual_id'              => ['nullable', 'integer', 'exists:individuals,id'],
            'business_premise' => ['required','string',Rule::in(self::premises())],

            // asset relationship with taxpayer
            'taxpayer_role_id' => [
                Rule::requiredIf($this->corporate_id || $this->individual_id),
                'integer', 
                'exists:taxpayer_roles,id'
            ]
        ];
    }

    public static function premises()
    {
        return ['Urban','Rural'];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Corporate;
use App\Models\Individual;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBuildingRequest extends FormRequest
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
        if($this->corporate_id){
            $corporate = Corporate::find($this->corporate_id);
            if($corporate){
                $passes = $user->tax_office_id === $corporate->tax_office_id;
            }

        }

        if($this->individual_id){
            $individual = Individual::find($this->individual_id);
            $passes = $user->tax_office_id === $individual->tax_office_id;
            return $passes;
        }


        $passes = $user->hasRole('revenue_manager') || 
                    $user->hasRole('revenue_editor') || 
                    $user->hasRole('corporate_manager') || 
                    $user->hasRole('corporate_editor') || 
                    $user->hasRole('individual_user');

        return $passes;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'building_name'=>['nullable','string','max:225'],
            'house_number'=> ['required','string','max:225'],
            'off_street_name'=> ['nullable','string','max:225'],
            'street_name'=> ['nullable','string','max:225'],
            'latitude'=>['required','max:50'],
            'longitude'=>['required','max:50'],
            'town_id'=>['required','integer','exists:towns,id'],
            'lga_id'=>['required','integer','exists:lgas,id'],
            'ward_id'=>['required','integer','exists:wards,id'],
            'building_completion_id'=>['required','integer','exists:building_completions,id'],
            'building_occupancy_id'=>['required','integer','exists:building_occupancies,id'],
            'building_purpose_id'=>['required','integer','exists:building_purposes,id'],
            'building_ownership_id'=>['required','integer','exists:building_ownerships,id'],
            'building_type_id'=>['required','integer','exists:building_types,id'],
            'created_by_app_id'=>['nullable','integer','exists:applications,id'],
            'asset_type'  => ['nullable','string'],
            'corporate_id' => ['nullable','integer','exists:corporates,id'],
            'individual_id' => ['nullable','integer','exists:individuals,id'],
            'building_status'=>['required',Rule::in(self::buildingStatus())],
            'taxpayer_role_id' => [
                Rule::requiredIf($this->corporate_id || $this->individual_id),
                'integer', 
                'exists:taxpayer_roles,id'
            ],
            
        ];
    }
    public static function buildingStatus(){
        return[
            'active','inactive'
        ];
    }
}

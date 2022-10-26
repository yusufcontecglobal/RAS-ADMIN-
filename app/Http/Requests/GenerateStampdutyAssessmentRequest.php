<?php

namespace App\Http\Requests;

use App\Models\Corporate;
use App\Models\StampDutyAssessment;
use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateStampdutyAssessmentRequest extends FormRequest
{
    protected $stopOnFirstFailure = true;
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
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'assessment_array'=>['required','array','min:1'],
            "assessment_array.*.instrument_id"=>[ "required","integer"],
            "assessment_array.*.amount"=>[ "required","numeric"],
            "assessment_array.*.extra_copies"=>[ "nullable","numeric"],
            'created_by_app_id'=>['nullable','integer'],
            'generated_from'=>['nullable','string'],
            'tax_base_amount'=>['nullable','numeric'],
            'extra_copies'=>['nullable','array'],
            "extra_copies.*"=>['required','numeric']
        ];
    }

    public function messages()
    {
        return[
            'assessment_array.*.amount.numeric' => "The amount assessed  must be number" ,
            'assessment_array.*.instrument_id.required' => "The instrument_id field must be provided" ,
            'assessment_array.*.extra_copies.numeric' => "The extra copies must be number" ,
        ];
    }
}

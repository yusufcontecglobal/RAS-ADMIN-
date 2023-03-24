<?php

namespace App\Http\Requests;

use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

class GenerateLandUseChargeAssessmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $user = User::find(auth()->id());
        $authorize =false;
        if(
            $user->hasRole('revenue_editor') || $user->hasRole('revenue_manager')
            || $user->hasRole('corporate_manager') || $user->hasRole('corporate_editor')
            || $user->hasRole('individual_user')
            )
        {
            $authorize = true;
        }
        return $authorize;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'taxpayer_id' => ['required','string'],
            'land_id' => ['required','integer','exists:lands,id'],
            'assessment_array'=>['required','array','min:1'],
            "assessment_array.*.assessment_type_id"=>[ "required","integer"],
            "assessment_array.*.amount"=>[ "nullable","numeric",'min:10'],
            'created_by_app_id'=>['nullable','integer'],
            'generated_from'=>['nullable','string'],
            'year' => ['required','date_format:Y','after:2017',"before:" .( Carbon::now()->format('Y') + 1) ]
        ];
    }

    public function messages()
    {
        return[
            'assessment_array.*.amount.min' => "The amount assessed must not be less than ₦10" ,
            'assessment_array.*.amount.numeric' => "The amount assessed must be a number" ,
        ];
    }
}

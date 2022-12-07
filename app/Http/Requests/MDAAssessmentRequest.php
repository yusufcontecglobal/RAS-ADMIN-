<?php

namespace App\Http\Requests;

use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class MDAAssessmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
        $pass = false;
        $user = User::find(auth()->id());
        if($user->hasRole('revenue_editor') || $user->hasRole('revenue_manager') || $user->hasRole('individual_user') || $user->hasRole('corporate_editor')|| $user->hasRole('corporate_manager')){
            $pass = true;
        }
        return $pass;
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
            "assessment_array.*.revenue_item_id"=>[ "required","integer",'exists:m_d_a_item_mappings,id'],
            "assessment_array.*.tax_base_amount"=>[ "required","numeric"],
            'created_by_app_id'=>['nullable','integer'],
            'amount'=>['nullable','numeric','min:10'],
            'mda_id'=>['required','integer','exists:m_d_a_types,id'],
            'year'=> ['required','date_format:Y','after:2017',"before:" .( Carbon::now()->format('Y') + 1)],
            'month'=> ['required','date_format:m'],
            'business_id'=> ['required','integer','exists:asset_taxpayer'],
        ];
    }

    public function messages()
    {
        return[
            'assessment_array.*.tax_base_amount.numeric' => "The Tax Base Amount assessed  must be number",
            'assessment_array.*.amount.min' => "tax base amount for variable item type must be equal or greater than  ₦10",
            'assessment_array.*.mda_item_id.required' => "The mda_item_id field must be provided",
        ];
    }
}

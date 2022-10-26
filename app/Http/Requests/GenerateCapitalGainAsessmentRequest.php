<?php

namespace App\Http\Requests;

use App\Models\Corporate;
use App\Models\StampDutyAssessment;
use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;


class GenerateCapitalGainAsessmentRequest extends FormRequest
{
    protected $stopOnFirstFailure =true;
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $passes = false;

        $user = User::find(auth()->id());

        if($user->hasRole('revenue_manager') || 
               $user->hasRole('revenue_editor') || 
               $user->hasRole('corporate_manager') || 
               $user->hasRole('corporate_editor') || 
               $user->hasRole('individual_user')){
               $passes=true;
               }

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
        'tax_base_amount'=>['required','numeric','min:10'],
        'taxpayer_type' => [Rule::requiredIf(self::isUserForAdmin()), Rule::in(self::taxpayerType())],
        'taxpayer_id' => [Rule::requiredIf(self::isUserForAdmin()), 'string'],
        ];
    }

    public static function isUserForAdmin()
    {
        $user = User::find(auth()->id());
        if($user->actingForRevenue()){
            return true;
        }else return false;
    }

    public static function taxpayerType()
    {
        return [
            StampDutyAssessment::INDIVIDUALTAXPAYER,
            StampDutyAssessment::CORPORATETAXPAYER
        ];
    }

    public function messages()
    {
        return[
         'tax_base_amount.min'=> "The tax base amount must be at least ₦10"
        ];
    }

}

<?php

namespace App\Http\Requests;

use App\Rules\ExistInIndOrCmp;
use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\RequiredIf;

class LandUseChargeObjectionRequest extends FormRequest
{
    protected $stopOnFirstFailure =true;
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $authorize =false;
        $user = User::find(auth()->id());
        if($user->hasRole('corporate_manager') ||$user->hasRole('corporate_editor')|| $user->hasRole('revenue_editor') || $user->hasRole('individual_user')){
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
            "land_use_charge_assessment_id" => 'required|integer|exists:land_use_charge_assessments,id',
            'taxpayer_id' => ['nullable', 'string', new ExistInIndOrCmp, new RequiredIf(self::isUserAdmin())], //Individuals/corporates.
            'message_title' => 'required|string|max:255',
            'message' => 'required|string',
            'submitted' => 'nullable|boolean',
            'file_url' => 'nullable|array',
            'file_url.*' => 'url|max:255'
        ];
    }

    public static function isUserAdmin(){
        $user = User::find(auth()->id());
        if($user->actingForRevenue()){
            return true;
        }else{
            return false;
        }
    }
}

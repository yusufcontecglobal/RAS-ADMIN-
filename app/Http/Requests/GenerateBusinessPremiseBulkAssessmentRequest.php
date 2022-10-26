<?php

namespace App\Http\Requests;

use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class GenerateBusinessPremiseBulkAssessmentRequest extends FormRequest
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
           
                'year' => ['required','date_format:Y','after:2013',"before:" .( Carbon::now()->format('Y') + 1) ],
        ];
    }
}

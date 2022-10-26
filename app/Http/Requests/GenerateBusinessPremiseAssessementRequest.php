<?php

namespace App\Http\Requests;

use App\Services\BusinessPremisesService;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\RequiredIf;

class GenerateBusinessPremiseAssessementRequest extends FormRequest
{
    protected $stopOnFirstFailure = true;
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
           
                'business_id'=>['required','integer','exists:businesses,id'],
                'transaction_type'=> ['required','string',Rule::in(BusinessPremisesService::transactionType())],
                'business_premise_assessment_type_id'=>['nullable','integer','exists:business_premise_data,id'],
                'year' => ['required','date_format:Y','after:2017',"before:" .( Carbon::now()->format('Y') + 1) ],
        ];
    }
 
}

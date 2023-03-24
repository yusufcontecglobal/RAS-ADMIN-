<?php

namespace App\Http\Requests;

use App\Models\Corporate;
use App\User;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class WhtAddAssessmentRequest extends FormRequest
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
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            // 'collector_id' => 'required|string',
            'contributor_id' => 'required|string',
            // 'collector_business_id' => 'nullable|integer|exists:businesses,id',
            'contributor_business_id' => 'nullable|integer|exists:businesses,id',
            'wht_payment_type_id' => 'required|integer|exists:wht_payment_types,id',
            'payment_date' => 'required|date_format:Y-m-d|after:2017-12-31|before:'.(Carbon::now()->addYears(2)->format("Y-m-d")),
            'computation_type' => 'in:disclosed,non-disclosed',
            'transaction_amount' => 'nullable|required_if:computation_type,disclosed|numeric|min:10',
            'wht_amount_due' => 'nullable|required_if:computation_type,non-disclosed'
        ];
    }

    public function messages()
    {
        return [
            'transaction_amount.min'=> "The minimun transaction amount is ₦10",
            'payment_date.before' => "Payment Date must be a year before ".Carbon::now()->addYears(2)->format("Y")
        ];
    }
}

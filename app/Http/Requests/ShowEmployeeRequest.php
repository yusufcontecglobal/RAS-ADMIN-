<?php

namespace App\Http\Requests;

use App\User;
use Illuminate\Foundation\Http\FormRequest;

class ShowEmployeeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation()
    {
        $user = User::find(auth()->id());

        if ($user->actingForCorporate()) {
            $this->merge([
                'corporate_id' => $user->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        }
    
        if ($user->actingForRevenue()) {
            $this->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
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
            'corporate_id' => 'required|integer|exists:corporates,id',
            'tax_office_id' => 'required|integer|exists:tax_offices,id',
        ];
    }
}

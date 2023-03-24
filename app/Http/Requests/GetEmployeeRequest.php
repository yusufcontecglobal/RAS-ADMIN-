<?php

namespace App\Http\Requests;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class GetEmployeeRequest extends FormRequest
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
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'tin' => 'nullable|numeric|digits:10',
            'bvn' => 'nullable|numeric|digits:11',
            'email' => 'nullable|email',

            'nhis' => 'nullable|numeric',
            'nhf' => 'nullable|numeric',

            'title' => 'nullable|string|max:255',
            'first_name' => 'nullable|string|max:255',
            'last_name' => 'nullable|string|max:255',
            'nationality' => 'nullable|string|max:255',
            'home_address' => 'nullable|string|max:255',

            'gross_income' => 'nullable|numeric',
            'total_income' => 'nullable|numeric',
            'life_assurance' => 'nullable|numeric',

            'zip_code' => 'nullable|string',

            'pension' => 'nullable|numeric',

            'cra' => 'nullable|numeric',
            'other_income' => 'nullable|numeric',
            'phone' => ['nullable', new PhoneNumber],
            'start_month' => 'nullable|numeric|between:1,12',
            'status' => 'nullable|boolean',
        ];
    }

}

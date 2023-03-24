<?php

namespace App\Http\Requests;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class EmployeeImportRequest extends FormRequest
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
    public static function EmployeesImportRules($employee_id=null)
    {
        return[
            'create_rules'=> [
            'title' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'designation' => 'required|string|max:255',
            'other_name' => 'nullable|string|max:255',
            'email' => 'required|email',
            'phone' => ['required', new PhoneNumber],
            'taxpayer_id' => 'nullable|required_without_all:nin,bvn,tin|string|exists:employees,taxpayer_id|exists:individuals,taxpayer_id',
            'tin' => 'nullable|required_without_all:nin,bvn,taxpayer_id|numeric|digits:10',
            'bvn' => 'nullable|required_without_all:tin,nin,taxpayer_id|numeric|digits:11',
            'nin' => 'nullable|required_without_all:tin,bvn,taxpayer_id|numeric|digits:11',
            'total_income' => 'required|numeric|min:0',
            'life_assurance' => 'required|numeric|min:0',
            'basic' => 'required|numeric|min:10',
            'transport' => 'nullable|numeric|min:0',
            'rent' => 'nullable|numeric|min:0',
            'pension' => 'nullable|numeric|min:0',
            'nhf' => 'required|numeric|min:0',
            'nhis' => 'required|numeric|min:0',
            'other_income' => 'nullable|numeric|min:0',
            'start_month' => ['required', 'numeric'],
            'nationality' => 'required|string|max:255',
            'zip_code' => 'required|string|exists:postalcodes,city',
            // 'zip_code' => 'required|numeric|exists:postalcodes,id',
            'home_address' => 'required|string|max:255', // home address
            'lga_code' => 'required|string|exists:states,lga_code',
            'business_id' =>['required','integer','exists:businesses,id']
         ],

       'update_rules' =>[
            'taxpayer_id' => 'nullable|string|exists:employees,taxpayer_id|exists:individuals,taxpayer_id',
            'tin' => 'nullable|numeric|digits:10',
            'nin' => 'nullable|numeric|digits:11',
            // 'nin' => 'nullable|numeric|digits:11|unique:employees,nin,' . $employee_id . ',id,deleted_at,NULL',
            'email' => 'required|email',
            // 'email' => 'required|email|unique:employees,email,' . $employee_id . ',id,deleted_at,NULL',
            // 'bvn' => 'nullable|numeric|digits:11|unique:employees,bvn,' . $employee_id . ',id,deleted_at,NULL',
            'bvn' => 'nullable|numeric|digits:11',
            'phone' => 'nullable|numeric|digits:11'
            // 'phone' => 'nullable|numeric|digits:11|unique:employees,phone,' . $employee_id . ',id,deleted_at,NULL'
       ],
       'rules_for_mandatory_fields' => [
        'employees' => 'required|mimetypes:xlsx,xls,csv,txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|max:1024',
        'corporate_id' => 'required|integer|exists:corporates,id',
        'business_id'=>['required','integer','exists:businesses,id'],
        ],
       ];
    }

    public static function employeeImportValidationMessages()
    {
         return[
            'messages_for_mandatory_fields' => [
                'required' => 'The :attribute field must be supplied.',
                'mimetypes' => 'The :attribute file must be a valid Microsoft Excel, csv, or txt file.',
            ],
            'messages_for_create_or_update_rules'=>[
                'taxpayer_id.exists' => 'This taxpayer ID doesn’t exist on the RAS platform.',
                'required_without_all' => 'Please provide either BVN or JTB-TIN or NIN OR EXISTING TAXPAYER ID',
                // 'tin.required_without_all' => 'Please provide either BVN or JTB-TIN or NIN.',
                // 'bvn.required_without_all' => 'Please provide either BVN or JTB-TIN or NIN.',
                // 'tin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
                // 'nin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
                // 'bvn.unique' => "The " . strtoupper(':attribute') . " has already been taken",
                'start_month.required' => "Provided :attribute is not a valid month.",
                'zip_code.required' => "Provided :attribute is not a valid zip code.",
                'business_id'=>['required','integer','exists:businesses,id'],
                'phone.unique' => 'The phone number has already been taken.',
                'basic.required'=> "Basic salary column is required",
                'basic.min' => "The basic salary must not be less than ₦10"
            ]
            ];
    }
}

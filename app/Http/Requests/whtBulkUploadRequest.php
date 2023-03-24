<?php

namespace App\Http\Requests;

use App\Models\Corporate;
use App\Rules\ExistInIndOrCmp;
use App\Rules\PhoneNumber;
use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class whtBulkUploadRequest extends FormRequest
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
            'contributor_business_id'=> ['nullable','integer','exists:businesses,id'],
            'collector_business_id'=> ['nullable','integer','exists:businesses,id'],
            'tax_office_id'=> ['nullable','integer','exists:tax_offices,id'],
            'wht_file'=> 'required|mimetypes:xlsx,xls,csv,txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|max:1024',
        ];
    }

    public function messages()
    {
        return [
            'wht_file.mimetypes'=> "The bulk upload file must be of the following extensions .xlsx, .xls, .csv, or .application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
        ];
    }

        

    public static function otherRules(){
      return [
         'wht_payment_type_id'=> ['required','integer','exists:wht_payment_types,id'],
         'payment_date'=> ['required'],
         'transaction_amount'=> ['required'],
         'contributor_taxpayer_id' => ['nullable','required_without_all:phone','string'],
         'phone' => ['nullable','required_without_all:tin,bvn,contributor_taxpayer_id',new PhoneNumber],
         'bvn' => 'nullable|required_without_all:tin,phone,contributor_taxpayer_id|numeric|digits:11',
         'tin' => 'nullable|required_without_all:bvn,phone,contributor_taxpayer_id|numeric|digits:10',
         'wht_status'=> ['required', Rule::in(self::wht_status())],
         'serial_number' =>['required','numeric'],
      ] ;  
    }

    public static function wht_status(){
        return ['paid','pending'];
    }
}

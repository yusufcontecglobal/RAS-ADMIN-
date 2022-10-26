<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTccApplicationTaxRecordRequest extends FormRequest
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
            'tax_record_details.*.business_id' => ['required', 'string', 'exists:businesses,business_id'],
            'tax_record_details.*.total_income' => ['required', 'numeric', 'min:1'],
            'tax_record_details.*.total_tax_due' => ['required', 'numeric', 'min:1'],
            'tax_record_details.*.total_tax_paid' => ['required', 'numeric', 'min:1'],

            'tcc_application_tax_record_id' => ['nullable', 'integer', 'exists:tcc_application_tax_records,id'],

            'taxpayer_id' => ['required_if:tcc_application_tax_record_id,null', 'nullable', 'exists:individuals'],
            'tax_year' => ['required_if:tcc_application_tax_record_id,null', 'nullable', 'date_format:Y'],
        ];
    }
}

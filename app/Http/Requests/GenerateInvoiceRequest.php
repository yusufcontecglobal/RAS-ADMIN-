<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateInvoiceRequest extends FormRequest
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
            'assessment_id' => 'nullable|integer|exists:monthly_assessments,id',
            'reassessment_id' => 'nullable|integer|exists:reassessments,id',
            'direct_assessment_id' => 'nullable|integer|exists:direct_assessments,id',
            'wht_assessment_id' => 'nullable|integer|exists:wht_assessments,id',
            'stamp_duty_assessment_id' => 'nullable|integer|exists:stamp_duty_assessments,id',
            'capital_gain_assessment_id' => 'nullable|integer|exists:capital_gain_assessments,id',
            'land_use_charge_assessment_id' => 'nullable|integer|exists:land_use_charge_assessments,id',
            'business_premise_assessment_id' => 'nullable|integer|exists:business_premiss_assessments,id',
            'mda_assessment_id' => 'nullable|integer|exists:m_d_a_assessments,id',
        ];
    }
}

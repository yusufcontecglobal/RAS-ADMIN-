<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class WHTAssessmentApealRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            //
        ];
    }

    public static function customRule()
    {
        $rules = [
            'collector_id' => [
                'required', 'integer',  function ($attribute, $value, $fail) {
                    if (!DB::table('corporates')->where('id', $value)->exists() || !DB::table('individual')->where('id', $value)->exists()) {
                        return $fail("The provided $attribute is not valid.");
                    }
                }
            ],
            'contributor_id' => [
                'required', 'integer',  function ($attribute, $value, $fail) {
                    if (!DB::table('corporates')->where('id', $value)->exists() || !DB::table('individual')->where('id', $value)->exists()) {
                        return $fail("The provided $attribute is not valid.");
                    }
                }
            ],
        ];
    }
}

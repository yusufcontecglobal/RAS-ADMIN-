<?php

namespace App\Http\Requests;

use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApproveLandUseChargeObjectionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        $authorise  = false;
        $user = User::find(auth()->id());
        if($user->hasRole("revenue_manager")){
            $authorise = true;
        }
        return $authorise;

    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'admin_message' => 'nullable|string',
            "id" => 'required|integer|exists:land_use_charge_assessments,id',
            "taxpayer_id" => 'required|string',
            'approved' => 'required|boolean',
            "assessment_array.*.amount"=>[ "nullable","numeric",'min:10'],
        ];
    }
}

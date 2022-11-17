<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndividualTINGenerationRequest extends FormRequest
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
           
                "bvn"=> ['required','integer','max:11','min:11'],
                "nin" => ['nullable','integer'],
                "title" => ['required',"string"],
                "firstName" => ['required',"string"],
                "middleName" => ['nullable',"string"],
                "lastName" => ['required',"string"],
                "gender" => ['required',"string"],
                "stateOfOrigin" => ['required',"string"],
                "occupation" => ['required',"string"],
                "nationality" => ['required',"string"],
                "email" => ['required',"string"],
                "photo" => "required|image|mimes:jpeg,png,jpg",
                "phone2" => ['nullable',"string"],
                "phone1" => ['required',"string"],
                "houseNo" => ['required',"string"],
                "city" => ['nullable',"string"],
                "streetName" => ['required',"string"],
                "lga" => ['required',"string"],
                "state" => ['required',"string"],
                "country" => ['required',"string"],
                "dob" => ['required',"date_format:d-m-y"],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class NonIndividualTINGenerationRequest extends FormRequest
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
        return 
        [
            "OrganizationType"=> ['required','string'],
            "RegNumber"=> ['required','string'],
            "CACRegistrationName"=> ['required','string'],
            "PhoneNo1"=> ['required',new PhoneNumber],
            "PhoneNo2"=> ['nullable',new PhoneNumber],
            "Email" => ['required','email'],
            "LineOfBusinessName" => ['required','string'],
            "LineOfBusinessCode" => ['required','integer'],
            "RegistrationDate" =>  ['required',"date_format:d-m-y"],
            "CommencementDate" =>  ['required',"date_format:d-m-y"],
            "IncorporationDate" =>  ['required',"date_format:d-m-y"],
            "OfficeNumber" => ['required','string',],
            "city" => ['nullable','string',],
            "StreetName" => ['required','string',],
            "lga" => ['required','string'],
            "state" => ['required','string'],
            "FinancialYearBegin" => ['required','string'],
            "FinancialYearEnd" => ['required','string'],
            "DirectorName" => ['required','string'],
            "DirectorEmail" => ['required',"email"],
            "DirectorPhone" => ['required',new PhoneNumber],
                
        ];
    }
}

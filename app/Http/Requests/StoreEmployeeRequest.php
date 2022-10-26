<?php

namespace App\Http\Requests;

use App\Rules\PhoneNumber;
use App\User;
use Illuminate\Foundation\Http\FormRequest;

class StoreEmployeeRequest extends FormRequest
{

    private User $user;
    protected $stopOnFirstFailure = true;
    public function __construct()
    {
        $this->user = User::find(auth()->id());
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
    
        return ($this->user->hasRole('corporate_editor') || $this->user->hasRole('revenue_editor'));
    }

    public function prepareForValidation()
    {

        if ($this->user->actingForCorporate()) {
            request()->merge([
                'corporate_id' => $this->user->corporate_id,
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
            'business_id'=>['required','integer','exists:businesses,id', 'exists:asset_taxpayer,business_id'],
            'taxpayer_id' => 'nullable|required_without_all:nin,bvn,tin|string|size:11|exists:employees,taxpayer_id',
            'tin' => 'nullable|required_without_all:nin,bvn,taxpayer_id|string|min:10|max:13', 
            'bvn' => 'nullable|required_without_all:tin,nin,taxpayer_id|numeric|digits:11',
            'nin' => 'nullable|required_without_all:tin,bvn,taxpayer_id|numeric|digits:11',
            // 'gross_income' => 'required|numeric|min:0',
            'total_income' => 'required|numeric|min:0',
            'life_assurance' => 'required|numeric|min:0',
            // 'cra' => 'nullable|numeric|min:0',
            'pension' => 'nullable|numeric|min:0',
            'nhis' => 'nullable|numeric|min:0',
            'nhf' => 'nullable|numeric|min:0',
            'transport' => 'nullable|numeric|min:0',
            'rent' => 'nullable|numeric|min:0',
            'basic' => 'required|numeric|min:10',
            'other_income' => 'nullable|numeric|min:0',
            'designation' => 'required|string',
            'title' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'other_name' => 'nullable|string|max:255',
            'nationality' => 'required|string|max:255',
            'home_address' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'zip_code' => 'required|string|exists:postalcodes,city',
           'corporate_id' => 'required|integer|exists:corporates,id',
            'phone' => ['required', new PhoneNumber],
            'start_month' => 'required|numeric|between:1,12',
            'lga_code' => 'required|string|exists:states,lga_code',
        ];
    }

    /**
     * 
     */
    public function messages()
    {
        return [
            'taxpayer_id.exists' => 'This taxpayer ID doesn’t exist on the RAS platform.',
            'nin.required_without_all' => 'Please provide either BVN or JTB-TIN or NIN.',
            'tin.required_without_all' => 'Please provide either BVN or JTB-TIN or NIN.',
            'bvn.required_without_all' => 'Please provide either BVN or JTB-TIN or NIN.',
            'tin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
            'nin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
            'bvn.unique' => "The " . strtoupper(':attribute') . " has already been taken",
            'phone.unique' => "The phone number has already been taken.",
            'basic.required'=> "Basic salary column is required",
            'basic.min' => "The basic salary must not be less than ₦10"
        ];
    }
}

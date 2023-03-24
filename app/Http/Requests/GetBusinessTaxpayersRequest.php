<?php

namespace App\Http\Requests;

use App\Services\AssetService;
use App\Services\AuthUitls;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

class GetBusinessTaxpayersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // NOTE: validation rule must ensure that id is passed!!!
        if($this->id) {
            if(!AssetService::assetLinkFoundForBusiness($this->id)) {
                throw new AuthorizationException(AuthUitls::NO_DATA_FOUND_TO_TAXPAYER_DATA);
            }
            if(!AssetService::assetLinkIfUserCanAccessBusiness($this->id)) {
                throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
            }
        }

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
            // id must be required. See $this->authorize() method
            'id' => 'required|integer|exists:businesses,id',
        ];
    }
}

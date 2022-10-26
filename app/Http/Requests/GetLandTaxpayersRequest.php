<?php

namespace App\Http\Requests;

use App\Services\AssetService;
use App\Services\AuthUitls;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

class GetLandTaxpayersRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        // if($this->id) {
        //     if(!AssetService::assetLinkFoundForLand($this->id)) {
        //         throw new AuthorizationException(AuthUitls::NO_DATA_FOUND_TO_TAXPAYER_DATA);
        //     }
        //     if(!AssetService::assetLinkIfUserCanAccessLand($this->id)) {
        //         throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
        //     }
        // }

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
            'id' => 'required|integer|exists:lands,id',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\UnauthorizedException;

class LinkBuildingRequest extends FormRequest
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
        $user = User::find(auth()->id());
        $rules= [
            'building_id'=>['required',"exists:buildings,building_id",'string'],
            'taxpayer_role_id'=>['required','exists:taxpayer_roles,id']
        ];
        if($user->actingForCorporate()){
            array_merge($rules,['corporate_id'=>['required','integer','exists:corporates,id']]);
        }elseif($user->actingForIndividual()){
         array_merge($rules,['individual_id'=>['required','integer','exists:individuals,id']]);
        }elseif($user->actingForRevenue()){
          array_merge($rules,[
               'corporate_id'=>['required_without:individual_id','integer','exists:corporates,id'],
               'individual_id'=>['required_without:corporate_id','integer','exists:individual,id']
               ]);
        }else{
            throw new UnauthorizedException();
        }
        return $rules;
    }
}

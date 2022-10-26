<?php

namespace App\Http\Requests;

use App\Models\Employee;
use App\Rules\PhoneNumber;
use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;

class StoreAnnualProjectionRequest extends FormRequest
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
               'projection' => 'required|mimetypes:xlsx,xls,csv,txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|max:1024',
                'business_id'  => ['required','integer','exists:asset_taxpayer,business_id']
            ];
        }
        
   public static function otherRules(){
            return [
            's/n'           => 'required|integer',
            'surname'       => 'required|string',
            'first_name'    => 'required|string',
            'middle_name'   => 'nullable|string',
            'projection_year' => 'required|digits:4|integer|min:1900|max:' . (date('Y')),
            'phone_number'  => ['required', new PhoneNumber],
            'designation'   => 'required|string',
            'nationality'   => 'required|string',
            'email'         => 'required_without_all:tin,taxpayer_id,nin,bvn|string|email',
            'basic'         => 'required|numeric|min:10',
            'rent'          => 'nullable|numeric|min:0',
            'transport'     => 'nullable|numeric|min:0',
            'nhis'          => 'nullable|numeric|min:0',
            'nhf'           => 'nullable|numeric|min:0',
            'other_income'  => 'nullable|numeric|min:0',
            'transport'     => 'nullable|numeric|min:0',
            'pension'       => 'nullable|numeric|min:0',
            'life_assurance'=> 'nullable|numeric|min:0',
            'months'        => 'required|numeric|between:1,12',
            'bvn' => 'nullable|required_without_all:tin,taxpayer_id,nin,email|numeric|digits:11',
            'tin' => 'nullable|required_without_all:nin,taxpayer_id,bvn,email|numeric|digits:10',
            'nin' => 'nullable|required_without_all:tin,taxpayer_id,bvn,email|numeric|digits:11',
            'taxpayer_id' => 'nullable|required_without_all:tin,nin,bvn,email|string',
        ];
    }

    public static function getProjectionDataFromRequest(Request $request, $row,$user){
       
        return  [
            'projection_year' => $request->projection_year,
            'business_id'=> $request->business_id,
            'corporate_id'=> $request->corporate_id,
            's/n'           => $row[0],
            'title'         => $row[1],
            'first_name'    => $row[2],
            'surname'       => $row[3],
            'other_name'    => $row[4],
            'phone_number'  => $row[5],
            'email'         => $row[6],
            'taxpayer_id'   => $row[7],
            'tin'           => $row[8],
            'nin'           => $row[9],
            'bvn'           => $row[10],
            'nationality'   => $row[11],
            'home_address'  => $row[12],
            'zip_code'      => $row[13],
            'lga_code'      => $row[14],
            'designation'   => $row[15],
            'start_month'   => $row[16],
            'basic'         => isset($row[17])?$row[17]:0 ,
            'rent'          => isset($row[18])?$row[18]:0 ,
            'transport'     => isset($row[19])?$row[19]:0 ,
            'other_income'  => isset($row[20])?$row[20]:0 ,
            'pension'       => isset($row[21])?$row[21]:0 ,
            'nhf'           => isset($row[22])?$row[22]:0 ,
            'nhis'           => isset($row[23])?$row[23]:0 ,
            'life_assurance' => isset($row[24])?$row[24]:0,
            'months'        => isset($row[25])?$row[25]:0,
        ];
    }
}

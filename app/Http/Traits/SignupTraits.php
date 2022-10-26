<?php
 namespace App\Http\Traits;

use App\Models\Corporate;
use App\Models\RegistrationProcess;
use App\Models\Role;
use App\Rules\PhoneNumber;
use App\Services\AccountService;
use Illuminate\Http\Request;

trait SignupTraits {

    /**
     * This method will elp check for and validate the cac, tin and phone number dynamically
 * @params $responseMessage
 * @params $responseData
 * @params $cacError
 * @return $cacError, $responseData,$responseMessage
 *
 */

public static function checkUserType(Request $request,int $stage){

    $identification_type = $request->identification_type;
    $responseData=[];
    $cacError=false;
    $responseMessage='';
    if ($request->identification_type == Corporate::IDENTIFICATION_TYPE_CAC) {//if cac was selected
        if($stage==1){
        $cacCountInRegProcess = RegistrationProcess::where([  ['cac_number', '=', $request->cac_number],
            ])->count();
            if( $cacCountInRegProcess >0 ){
                $responseMessage = 'CAC number already taken.';   $cacError = true;
                $responseData['cac_number_exists'] = true;
            }
        }
            $res =  self::validateInputs($request,  'cac_number');
            $cacError= $res['input_error']; $responseData= $res['responseData'];
            $responseMessage=$res['responseMessage'];
        }

        if ($identification_type == Corporate::IDENTIFICATION_TYPE_JTB_TIN) {//tin validation
            $res=  self::validateInputs($request,  'tin');
            $cacError= $res['input_error']; $responseData= $res['responseData'];
            $responseMessage= $res['responseMessage'];
        }

        if ($identification_type == Corporate::IDENTIFICATION_TYPE_PHONE) {//phone validation
           $res=  self::validateInputs($request,  'phone');
            $cacError= $res['input_error']; $responseData= $res['responseData'];
            $responseMessage = $res['responseMessage'];
        }

        return [
            'cac_error'=>$cacError,
            'responseMessage'=>$responseMessage,
            'responseData'=> $responseData
        ];
    }

    /**
 * Return the validation logic for the CAC, Tin or Phone number base on the user selection when registry
     */
 private static function validateInputs(Request $request,string $input){
    $responseData =[];
    $responseMessage='';
    $error=false;
    $responseData[$input."_number_exists"] = false;
    if ($request->has($input)) {
        $inputData=$request->$input;
        if (!is_string($inputData)) {
        $responseMessage = "$inputData number must be a string";
        $error = true;
        } else {
        // search for the input from the corporate table
            $cacCountInCorporate = Corporate::where([[$input, '=', $inputData],])->count();

        if ($cacCountInCorporate > 0) {
            $responseMessage = "$input number already taken.";
            $error = true;
            $responseData[$input.'_number_exists'] = true;
            }
        }
    }
    return[
       'input_error'=>$error,
       'responseData'=>$responseData,
       'responseMessage'=>$responseMessage
    ];
 }

/**
 * @return bolean
 */
    public static function saveValidatedData(Request $request,$validatedData){
        $identification_type=$request->identification_type;
        $existingRecord=null;
        if ($identification_type == Corporate::IDENTIFICATION_TYPE_CAC) {
            if ($request->has('cac_number')) {
                $existingRecord = RegistrationProcess::where('cac_number', $request->cac_number)->first();
            }
        }
        elseif ($identification_type == Corporate::IDENTIFICATION_TYPE_JTB_TIN) {
            if ($request->has('tin')) {
                $existingRecord = RegistrationProcess::where('tin', $request->tin)->first();
            }
        }
        elseif ($identification_type == Corporate::IDENTIFICATION_TYPE_PHONE) {
            if ($request->has('phone')) {
                $existingRecord = RegistrationProcess::where('phone', $request->phone)->first();
            }
        }

        if ($existingRecord !==null) { //update if exists
            $existingRecord->taxpayer_type_id = $request->taxpayer_type_id;
            $existingRecord->save();
            $responseData = $existingRecord->fresh();
        } else { // create
            $responseData = RegistrationProcess::create($validatedData);
        }
        if($responseData)return true;
        
        else return false;
    }
    /**
     * this method will create or update the validated data for the signup step 2
     */

     public static function saveStepTwoValidatedData(Request $request){
         $identification_type= $request->identification_type;
         $existingRecord=null;
         $role = null;
         $responseData = null;
         $error = null;
         $status = false;
         $responseMessage = '';
         // check that previous step of signup is done
         // use... cac_number for corporate, bvn? for individuals
        if ($identification_type == Corporate::IDENTIFICATION_TYPE_CAC) {
            $existingRecord = RegistrationProcess::where('cac_number', $request->cac_number)->first();
        }else if($identification_type==Corporate::IDENTIFICATION_TYPE_JTB_TIN){
            $existingRecord = RegistrationProcess::where('tin', $request->tin)->first();
        }
        else if($identification_type==Corporate::IDENTIFICATION_TYPE_PHONE){
            $existingRecord = RegistrationProcess::where('phone', $request->phone)->first();
        }
        // determin the role to assign
        if (!$existingRecord) {
            $responseMessage = 'Record not found. Please ensure that you completed the preceeding sign up step.';
        }else if ($existingRecord) {
            $roleName = strtolower($existingRecord->taxpayerType->name) === 'corporate' ? 'corporate_manager' : 'corporate_viewer';
            $role = Role::where('name', $roleName)->first();
        }

        if (!$role) {
            $responseMessage = 'User role to assign not found.';
        }else {

            $signUpUtils = new AccountService();
            $res = $signUpUtils->createUserAndCorporate($request, $role->id);

            if ($res['failure']) {
                $responseMessage = $res['message'];
                $error = $res['error'];
            } else {
                if ($res['mailFailure']) {
                    $responseMessage = 'Account created. ' . $res['message'];
                } else {
                    $responseMessage = 'Account created.';
                }
                $status = true;
                $responseData = $res['data'];
            }
        }
       return array(
           'responseMessage'=>$responseMessage,
           'responseData'=>$responseData,
           'error'=>$error,
           'status'=>$status
       );
     }

     public static function initialValidation()
     {
          // validate input
        $validatedInput = [
            'taxpayer_type_id' => 'required|integer|max:255|exists:taxpayer_types,id',
            'identification_type' => 'required|integer',
            'cac_number' => 'nullable|required_if:identification_type,==,1|string',
            'tin' => 'nullable|required_if:identification_type,==,2|string',
            'phone' => ['nullable','required_if:identification_type,==,3', new PhoneNumber]
        ];

        $messages = [
            'cac_number.required_if' => 'The :attribute field is required.',
            'tin.required_if' => 'The JTB-TIN field is required.',
            'phone.required_if' => 'The :attribute' . ' field is required.',
        ];

        return [
            'message'=>$messages,
            'validatedInput'=>$validatedInput
        ];
     }
}

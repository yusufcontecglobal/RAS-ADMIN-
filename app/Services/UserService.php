<?php

namespace App\Services;

use App\Models\Corporate;
use App\Models\Individual;
use App\Models\Role;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Throwable;

class UserService {

    public function sendSignUpEmail(User $user) {

        $responseMessage = '';
        $status = false;
        $error = null;

        $corporate =  $user->corporate;
        $individual =  $user->individual;
        $name = "";
        if(!$corporate && !$individual) {
            
            $responseMessage = 'No taxpayer account found for user: ' . $user->email;
        }
        if(!$user) {
            
            $responseMessage = 'No user found for taxpayer: ' . $corporate->taxpayer_id;
        } else {
            
            if($corporate && $corporate->has_valid_email) {
                $name = $corporate->company_name;
            } elseif($individual && $individual->has_valid_email) {
                $name = $individual->first_name;
            }
            // else{
            //     $name = $user->name;
            // }

            $result = EmailUtils::sendEmail(
                config('mail.from.address'),
                $user->email,
                'account_confirmation',
                [
                    'name' => $name,
                    'link_login' => url('api/auth/signup/activate/' . $user->activation_token),
                    'link_notification_options' =>  url(config('const.appHomeUrl')),
                    'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                    'image_1' => 'images/email/logo.jpg',
                    'image_2' => 'images/email/banner.jpg',
                    'image_3' => 'images/email/login.png'
                ]
            );
            
            if (!$result || !$result['status']) {
                $responseMessage = 'Failed to send account confirmation email.';
                $error = isset($sendEmail['message']) ? $sendEmail['message'] : "Something went wrong.";
            } else {
                $status = 'Sign up email sent.';
            }
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, null);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'UserService#sendSignUpEmail'));
    }

    public static function userInformationForSelfportalUse(Request $request)
    {
        $taxpayer = null;
        $error=null;
        $status=false;
        $responseMessage ='';
        $responseData =null;
        $taxpayerRecord = [];
        $user = User::find(auth()->id());

        if($user->actingForIndividual()){
        $taxpayer = Individual::find($user->individual_id);
        if($taxpayer){
            $taxpayerRecord = [
                'id' => $taxpayer->id,
                'name' => $taxpayer->surname . " " . $taxpayer->first_name,
                'email' => $taxpayer->email,
                'phone' => $taxpayer->phone,
                'taxpayer_id' => $taxpayer->taxpayer_id,
                'tin' => $taxpayer->tin,
                'address' => $taxpayer->home_address
             ];
            }
        }
        if($user->actingForCorporate()){
            $taxpayer = Corporate::find($user->corporate_id);
            if($taxpayer){
                $taxpayerRecord = [
                    'id' => $taxpayer->id,
                    'name'=>$taxpayer->company_name,
                    'email' => $taxpayer->email,
                    'phone' => $taxpayer->phone,
                    'taxpayer_id' => $taxpayer->taxpayer_id,
                    'tin' => $taxpayer->tin,
                    'address' => $taxpayer->contact_address
                ];
            }
        }
        try{
          if($taxpayer){
              $responseMessage = "Taxpayer found";
          }else {
              $responseMessage = "No Taxpayer found";
          }
          $status =true;
          $responseData = $taxpayerRecord;
        }catch(Throwable $ex){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Collector  taxpayer ID'));
        return $res;
    }
}
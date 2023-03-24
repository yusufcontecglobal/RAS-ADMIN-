<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Traits\SignupTraits;
use App\Models\Application;
use App\Models\Corporate;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\AuthUitls;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Throwable;
use Illuminate\Support\Facades\Validator;



/**
 *
 * Handles user sign-up related actions
 */
class SignUpController extends Controller{
    use SignupTraits;
    public function registrationStepOne(Request $request){
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $cacError='';
        $initialValidation = SignupTraits::initialValidation();
        $validatedInput= $initialValidation['validatedInput'];
        $messages= $initialValidation['message'];

        $validatedData = Validator::make($request->all(), $validatedInput, $messages)->validate();
        try {

            $responses = $this->checkUserType($request,1);
            $cacError = $responses['cac_error'];
            $responseData= $responses['responseData'];
            $responseMessage = $responses['responseMessage'];
            if ($cacError && $cacError !='') {
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Corporate'));

                return response()->json($res);
            } else {
                $validatedData['cac_number'] = $request->cac_number ?? "";
                $validatedData['tin'] = $request->tin ?? "";
                $validatedData['phone'] = $request->phone ?? "";
            }

            $saveDataResponse = $this->saveValidatedData($request,$validatedData);
            if($saveDataResponse == true){
                $status = true;
                $responseMessage = 'sign up step saved';
            }else $error = "Something went wrong. Please retyr";

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured 2.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Sign Up'));
        return response()->json($res);
    }

    /**
     * Create user account
     *
     * @param  [string] name
     * @param  [string] email
     * @param  [string] password
     * @param  [string] password_confirmation
     * @return [string] message
     */
    public function signup(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $cacError='';
        $request->validate([
            'identification_type' => 'required|integer'
        ]);

        $responses = $this->checkUserType($request, 2);
        $cacError = $responses['cac_error'];
        $responseData= $responses['responseData'];
        $responseMessage = $responses['responseMessage'];

        if ($cacError && $cacError !='') {
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Corporate'));

            return response()->json($res);
        }

        //
        $application = Application::where('unique_name', Application::UNIQUE_NAME_CORPORATE)->first();
        $request->merge([
            'application_id' => $application->id,
        ]);

        $responseFromSaveData = SignupTraits::saveStepTwoValidatedData($request);
        $responseMessage = $responseFromSaveData['responseMessage'];
        $error = $responseFromSaveData['error'];
        $status = $responseFromSaveData['status'];
        $responseData= $responseFromSaveData['responseData'];

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Sign Up'));

        return response()->json($res);
    }

    /**
     *
     * sends welcome message to user
     */
    public function resendSignUpEmail(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'email' => 'required|string|exists:users',
        ]);

        try {
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                $responseMessage = 'Could not find user with that email.';
            } elseif ($user->email_verified_at) {
                $responseMessage = 'Account already verified.';
            } elseif ($user->changed_default_password) {
                $responseMessage = 'Default password already changed.';
            } else {

                // create default password
                $password = TokenGenerator::randStr(6);
                $user->password = bcrypt($password);
                $user->activation_token = bin2hex(random_bytes(60));
                $user->save();

                $name = '';
                $corporate = Corporate::where('email', $user->email)->first();
                if ($corporate) {
                    $name = $corporate->company_name;
                }

                // email the password
                $sendEmail = EmailUtils::sendEmail(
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

                // var_dump($sendEmail);

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage = 'Failed to send email here first';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage = 'Welcome email sent.';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured here 3.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Send welcome email'));

        return response()->json($res);
    }

    /**
     *
     * generate and send default password if
     * user has not changed default password
     */
    public function resendDefaultPassword(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'email' => 'required|string|exists:users',
        ]);

        try {
            $user = User::where('email', $request->email)->first();

            if (!$user) {
                $responseMessage = 'Could not find user with that email.';
            } elseif (!$user->email_verified_at) {
                $responseMessage = 'Account not active or not yet confirmed.';
            } elseif ($user->changed_default_password) {
                $responseMessage = 'Default password already changed.';
            } else {

                // create default password
                $password = TokenGenerator::randStr(6);
                $user->password = bcrypt($password);
                $user->activation_token = bin2hex(random_bytes(60));
                $user->save();

                $name = '';
                $taxpayerId = '';
                $corporate = Corporate::where('email', $user->email)->first();
                $individual = Corporate::where('email', $user->email)->first();
                if ($corporate) {
                    $name = $corporate->company_name;
                    $taxpayerId = $corporate->taxpayer_id;
                } else {
                    $name = $individual->first_name;
                    $taxpayerId = $individual->taxpayer_id;
                }

                if($user->role->reference_id == 5) { // corporate manager
                    // email the password
                    $sendEmail = EmailUtils::sendEmail(
                        config('mail.from.address'),
                        $user->email,
                        'signup',
                        [
                            'name' => $name,
                            'password' => $password,
                            'taxpayer_id' => $taxpayerId,
                            'link_login' =>  url(config('const.appHomeUrl')),
                            'link_notification_options' =>  url(config('const.appHomeUrl')),
                            'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                            'image_1' => 'images/email/logo.jpg',
                            'image_2' => 'images/email/banner.jpg',
                            'image_3' => 'images/email/visit-portal.png'
                        ]
                    );
                } else { // other roles

                    // get redirect URL
                    if ($user->role_id <= 4) { // admin roles
                        $redirectUrl = url(config('const.adminAppHomeUrl'));
                    } else {
                        $redirectUrl = url(config('const.appHomeUrl'));
                    }

                    $sendEmail = EmailUtils::sendEmail(
                        config('mail.from.address'),
                        $user->email,
                        'welcome_user',
                        [
                            'name' => $user->name,
                            'password' => $password,
                            'role_name' => str_replace("_", " ", $user->role->display_name),
                            'link_login' =>  $redirectUrl,
                            'image_1' => 'images/email/logo.jpg',
                            'image_2' => 'images/email/banner.jpg',
                            'image_3' => 'images/email/visit-portal.png'
                        ]
                    );
                }

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage = 'Failed to send email 2';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage = 'Default password sent to email';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured 4.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'send default password'));

        return response()->json($res);
    }

    /**
     * confirm account
     */
    public function confirmAccount($token)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $loginURL = url(config('const.appHomeUrl'));
        try {
            $user = User::where('activation_token', $token)->first();

            if (!$user) {
                $responseMessage = 'Invalid token';
            } elseif ($user->email_verified_at) {
                $responseMessage = 'Email already verified, account active.';
            } else {

                $user->active = true;
                $user->activation_token = '';
                $user->email_verified_at = now();

                // create default password
                $password = TokenGenerator::randStr(6);
                $user->password = bcrypt($password);
                $user->activation_token = bin2hex(random_bytes(60));

                // save user!
                $user->save();

                // email welcome message

                $name = '';
                $taxpayerId = '';
                if ($user->corporate) {
                    $name = $user->corporate->company_name;
                    $taxpayerId = $user->corporate->taxpayer_id;
                } else if($user->individual) {
                    $name = $user->individual->first_name;
                    $taxpayerId = $user->individual->taxpayer_id;
                }else{
                    $loginURL = url(config('const.adminAppHomeUrl'));
                    $name = $user->name;
                }


                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $user->email,
                    'welcome_user',
                    [
                        'name' => $name,
                        'password' => $password,
                        'role_name' => str_replace("_", " ", $user->role->display_name),
                        'taxpayer_id' => $taxpayerId,
                        'link_login' =>  $loginURL,
                        // 'link_login' =>  url(config('const.appHomeUrl')),
                        'link_notification_options' =>  url(config('const.appHomeUrl')),
                        'link_unsubscribe' => url(config('const.appHomeUrl')),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                $responseMessage = 'Account confirmed.';

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send welcome email';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Welcome email sent.';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'confirm account'));

        // return response()->json($res);
        if ($status) {
            //return redirect()->to(config('const.email_verification_success_link'));
            echo "<script> alert('" . $responseMessage . "'); window.location.href = '" . $loginURL . "'; </script>";
            // echo "<script> alert('" . $responseMessage . "'); window.location.href = '" . config('const.email_verification_success_link') . "'; </script>";
        } else {
            echo "<script> alert('" . $responseMessage . "'); window.location.href = '" . $loginURL . "'; </script>";
            // echo "<script> alert('" . $responseMessage . "'); window.location.href = '" . config('const.email_verification_failure_link') . "'; </script>";
        }
    }

    /**
     * reset password on first login
     */
    public function resetPassword(Request $request)
    {
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'email' => 'required|string|exists:users',
            'default_password' => 'required|string',
            'password' => 'required|string|confirmed'
        ]);

        try {
            // extract items from request object
            $credentials = [
                'email' => $request->email,
                'password' => $request->default_password,
            ];

            $userRecord = User::where('email', $request->email)->first();

            // authentication attempt
            if (!Auth::attempt($credentials)) {
                $response = "failure";
                $responseMessage  = "Invalid Credentials";
            } else if ($userRecord->changed_default_password == User::DEFAULT_PW_CHANGED) {
                $response = "failure";
                $responseMessage  = "Default password already changed";
            } else {
                $user = $request->user();
                $user->password = bcrypt($request->password);
                $user->changed_default_password = 1;
                $user->save();
                $status   = true;
                $response = "success";
                $responseMessage  = "Default Password Reset Successfully. You may login to your account";
            }
        } catch (Throwable $e) {
            $response = "failure";
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'reset password'));

        return response()->json($res);
    }

    /**
     * change password
     */
    public function changePassword(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string',
            'confirm_password' => 'required|string|same:new_password'
        ]);

        try {
            if(!Hash::check($request->current_password, auth()->user()->password)) {
                $status   = false;
                $response = "failure";
                $responseMessage  = "Invalid Credentials";
            }
            else {
                User::where(['email' => $request->email])->update(['password' => bcrypt($request->new_password)]);

                $status   = true;
                $response = "success";
                $responseMessage  = "Password changed successfully.";
            }
        } catch (Throwable $e) {
            $status   = false;
            $response = "failure";
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'reset password'));

        return response()->json($res);
    }

    /**
     * reset password on first login
     */
    public function forgotPassword(Request $request)
    {
        $error = null;
        $status = false;
        $responseMessage = '';
        $response = "failure";

        $request->validate([
            'email' => 'required|string|exists:users',
            'new_password' => 'required|string',
            'confirm_password' => 'required|string|same:new_password',
            'otp' => 'required|integer'
        ]);

        try {

            $userRecord = User::where('email', $request->email)->first();

            // Check OTP
            if (!AuthUitls::isValidOtp($request->otp, $request->email)) {
                $responseMessage = 'Invalid OTP';
            } else {
                $userRecord->password = bcrypt($request->new_password);
                $userRecord->save();
                $status   = true;
                $response = "success";
                $responseMessage  = "Password changed successfully. You may now login to your account";
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'Forgot Password'));

        return response()->json($res);
    }
}

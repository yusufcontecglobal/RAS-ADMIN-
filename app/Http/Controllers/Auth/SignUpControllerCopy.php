<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\Welcome;
use App\Models\Application;
use App\Models\Corporate;
use App\Models\RegistrationProcess;
use App\Models\Role;
use App\Rules\PhoneNumber;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\AuthUitls;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use App\Services\AccountService;
use App\Services\TokenGenerator;
use App\Services\ValidationUtils;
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
class SignUpControllerCopy extends Controller
{
    public function registrationStepOne(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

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

        $validatedData = Validator::make($request->all(), $validatedInput, $messages)->validate();
        try {

            if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_CAC) {
            // validate cac number. just to return error message with the cac is in uppercase!
            $responseData['cac_number_exists'] = false;
            if ($request->has('cac_number')) {
                $cacError = false;

                if (!is_string($request->cac_number)) {
                    $responseMessage = 'CAC number must be a string';
                    $cacError = true;
                } else {

                    // search the cac number
                    $cacCountInCorporate = Corporate::where([
                        ['cac_number', '=', $request->cac_number],
                    ])->count();

                    $cacCountInRegProcess = RegistrationProcess::where([
                        ['cac_number', '=', $request->cac_number],
                    ])->count();

                    if ($cacCountInRegProcess > 0 || $cacCountInCorporate > 0) {
                        $responseMessage = 'CAC number already taken.';
                        $cacError = true;
                        $responseData['cac_number_exists'] = true;
                    }
                }
            } else {
                $responseMessage = 'CAC number is required.';
                $cacError = true;
            }
            }
            // validate tin number. just to return error message with the TIN is in uppercase!
            
            if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_JTB_TIN) {
                $responseData['tin_number_exists'] = false;
                if ($request->has('tin')) {
                    $cacError = false;
                    if (!is_string($request->tin)) {

                        $responseMessage = 'JTB-TIN number must be a string';
                        $cacError = true;
                    } else {
                        // search the cac number
                        $cacCountInCorporate = Corporate::where([
                                    ['tin', '=', $request->tin],
                                ])->count();

                        if ($cacCountInCorporate > 0) {
                            $responseMessage = 'JTB-TIN number already taken.';
                            $cacError = true;
                            $responseData['tin_number_exists'] = true;
                        }
                    }
                } else {
                    $responseMessage = 'JTB-TIN number is required.';
                    $cacError = true;
                }
            }
            // validate phone number. just to return error message with the phone number!
            
            if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_PHONE) {
                $responseData['phone_number_exists'] = false;
                if ($request->has('phone')) {
                    $cacError = false;
                    if (!is_string($request->phone)) {

                        $responseMessage = 'Phone number must be a string';
                        $cacError = true;
                    } else {
                        // search the cac number
                        $cacCountInCorporate = Corporate::where([
                                    ['phone', '=', $request->phone],
                                ])->count();

                        if ($cacCountInCorporate > 0) {
                            $responseMessage = 'Phone number already taken.';
                            $cacError = true;
                            $responseData['phone_number_exists'] = true;
                        }
                    }
                } else {
                    $responseMessage = 'Phone number is required.';
                    $cacError = true;
                }
            }

            if ($cacError) {
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Corporate'));

                return response()->json($res);
            } else {
                $validatedData['cac_number'] = $request->cac_number ?? "";
                $validatedData['tin'] = $request->tin ?? "";
                $validatedData['phone'] = $request->phone ?? "";
            }

            if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_CAC) {
                if ($request->has('cac_number')) {

                    $existingRecord = RegistrationProcess::where('cac_number', $request->cac_number)->first();

                    if ($existingRecord) { //update if exists
                        $existingRecord->taxpayer_type_id = $request->taxpayer_type_id;
                        $existingRecord->save();

                        $responseData = $existingRecord->fresh();
                    } else { // create
                        $responseData = RegistrationProcess::create($validatedData);
                    }
                }
            }

            if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_JTB_TIN) {
                if ($request->has('tin')) {
                    $existingRecord = RegistrationProcess::where('tin', $request->tin)->first();
                    if ($existingRecord) { //update if exists
                        $existingRecord->taxpayer_type_id = $request->taxpayer_type_id;
                        $existingRecord->save();

                        $responseData = $existingRecord->fresh();
                    } else { // create
                        $responseData = RegistrationProcess::create($validatedData);
                    }
                }
            }

            if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_PHONE) {
                if ($request->has('phone')) {
                    $existingRecord = RegistrationProcess::where('phone', $request->phone)->first();
                    if ($existingRecord) { //update if exists
                        $existingRecord->taxpayer_type_id = $request->taxpayer_type_id;
                        $existingRecord->save();

                        $responseData = $existingRecord->fresh();
                    } else { // create
                        $responseData = RegistrationProcess::create($validatedData);
                    }
                }
            }
            
            $status = true;
            $responseMessage = 'sign up step saved';
            // }
        } catch (Throwable $e) {

            $responseMessage = 'Error has occured.';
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
        
        $request->validate([
            'identification_type' => 'required|integer'
        ]);
        
        // validate cac number. just to return error message with the cac is in uppercase!
        $cacError = false;

        if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_CAC) {
            if ($request->has('cac_number')) {

                if (!is_string($request->cac_number)) {
                    $responseMessage = 'CAC number must be a string.';
                    $cacError = true;
                } else {
                    // search the cac number
                    $cacNumberCount = Corporate::where([
                                ['cac_number', '=', $request->cac_number],
                            ])->count();

                    if ($cacNumberCount > 0) {
                        $responseMessage = 'CAC number already taken.';
                        $cacError = true;
                    }
                }
            } else {
                $responseMessage = 'CAC number is required.';
                $cacError = true;
            }
        }
        
        if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_JTB_TIN) {
            if ($request->has('tin')) {

                if (!is_string($request->tin)) {
                    $responseMessage = 'JTB-TIN number must be a string.';
                    $cacError = true;
                } else {
                    // search the cac number
                    $tinNumberCount = Corporate::where([
                                ['tin', '=', $request->tin],
                            ])->count();

                    if ($tinNumberCount > 0) {
                        $responseMessage = 'JTB-TIN number already taken.';
                        $cacError = true;
                    }
                }
            } else {
                $responseMessage = 'JTB-TIN number is required.';
                $cacError = true;
            }
        }
        
        if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_PHONE) {
            if ($request->has('phone')) {
                if (!is_string($request->phone)) {
                    $responseMessage = 'Phone number must be a string.';
                    $cacError = true;
                } else {
                    // search the cac number
                    $phoneNumberCount = Corporate::where([
                                ['phone', '=', $request->phone],
                            ])->count();

                    if ($phoneNumberCount > 0) {
                        $responseMessage = 'Phone number already taken.';
                        $cacError = true;
                    }
                }
            } else {
                $responseMessage = 'Phone number is required.';
                $cacError = true;
            }
        }
        
        if ($cacError) {
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Corporate'));

            return response()->json($res);
        }

        // 
        $application = Application::where('unique_name', Application::UNIQUE_NAME_CORPORATE)->first();
        $request->merge([
            'application_id' => $application->id,
        ]);
        if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_CAC) {
            // check that previous step of signup is done
            // use... cac_number for corporate, bvn? for individuals
            $existingRecord = RegistrationProcess::where('cac_number', $request->cac_number)->first();

            // determin the role to assign
            $role = null;
            if ($existingRecord) {
                $roleName = strtolower($existingRecord->taxpayerType->name) === 'corporate' ? 'corporate_manager' : 'corporate_viewer';
                $role = Role::where('name', $roleName)->first();
            }

            if (!$existingRecord) {
                $responseMessage = 'Record not found. Please ensure that you completed the preceeding sign up step.';
            } elseif (!$role) {
                $responseMessage = 'User role to assign not found.';
            } else {

                $signUpUtils = new AccountService();
                $res = $signUpUtils->createUserAndCorporate($request, $role->id);

                if ($res['failure']) {
                    $responseMessage = $res['message'];
                    $error = $res['error'];
                    $status = false;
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
        }
                
        if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_JTB_TIN) {
            // check that previous step of signup is done
            // use... tin for corporate, bvn? for individuals
            $existingRecord = RegistrationProcess::where('tin', $request->tin)->first();

            // determin the role to assign
            $role = null;
            if ($existingRecord) {
                $roleName = strtolower($existingRecord->taxpayerType->name) === 'corporate' ? 'corporate_manager' : 'corporate_viewer';
                $role = Role::where('name', $roleName)->first();
            }

            if (!$existingRecord) {
                $responseMessage = 'Record not found. Please ensure that you completed the preceeding sign up step.';
            } elseif (!$role) {
                $responseMessage = 'User role to assign not found.';
            } else {

                $signUpUtils = new AccountService();
                $res = $signUpUtils->createUserAndCorporate($request, $role->id);

                if ($res['failure']) {
                    $responseMessage = $res['message'];
                    $error = $res['error'];
                    $status = false;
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
        }
        
        if ($request->has('identification_type') && $request->identification_type == Corporate::IDENTIFICATION_TYPE_PHONE) {
            // check that previous step of signup is done
            // use... tin for corporate, bvn? for individuals
            $existingRecord = RegistrationProcess::where('phone', $request->phone)->first();

            // determin the role to assign
            $role = null;
            if ($existingRecord) {
                $roleName = strtolower($existingRecord->taxpayerType->name) === 'corporate' ? 'corporate_manager' : 'corporate_viewer';
                $role = Role::where('name', $roleName)->first();
            }

            if (!$existingRecord) {
                $responseMessage = 'Record not found. Please ensure that you completed the preceeding sign up step.';
            } elseif (!$role) {
                $responseMessage = 'User role to assign not found.';
            } else {

                $signUpUtils = new AccountService();
                $res = $signUpUtils->createUserAndCorporate($request, $role->id);

                if ($res['failure']) {
                    $responseMessage = $res['message'];
                    $error = $res['error'];
                    $status = false;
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
        }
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

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage = 'Failed to send email';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage = 'Welcome email sent.';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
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
                    $responseMessage = 'Failed to send email';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage = 'Default password sent to email';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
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
                } else {
                    $name = $user->individual->first_name;
                    $taxpayerId = $user->individual->taxpayer_id;
                }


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
            echo "<script> alert('" . $responseMessage . "'); window.location.href = '" . config('const.email_verification_success_link') . "'; </script>";
        } else {
            echo "<script> alert('" . $responseMessage . "'); window.location.href = '" . config('const.email_verification_failure_link') . "'; </script>";
        }
    }

    /**
     * reset password on first login
     */
    public function resetPassword(Request $request)
    {

        $responseData = null;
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
                $status   = false;
                $response = "failure";
                $responseMessage  = "Invalid Credentials";
            } else if ($userRecord->changed_default_password == User::DEFAULT_PW_CHANGED) {
                $status   = false;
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
            $status = false;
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

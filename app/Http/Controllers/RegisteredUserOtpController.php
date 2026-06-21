<?php

namespace App\Http\Controllers;

use App\Models\RegisteredUserOtp;
use App\Services\LogUtils;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Models\Otp;
use App\Services\SmsUtils;
use App\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Throwable;

/**
 * Handler for OTPs for registered user
 */
class RegisteredUserOtpController extends Controller
{
    public function __construct()
    {
        $this->logfile = 'log';
    }

    /**
     * sends an OTP to registered user email address
     */
    public function sendOtpToRegisteredUser(Request $request)
    {
        // input validation
        $validatedData = $request->validate([
            'email' => 'required|email|exists:users,email'
        ]);

        $recipientName = '';
        $recipientPhone = '';

        // user must exist, based on the validation rule above
        $user = User::where('email', $request->email)->first();
        if ($user->corporate) $recipientName = $user->corporate->company_name;
        else  $recipientName = $user->name;

        $recipientPhone = $user->phone;

        $error = '';
        $response["status"]   = false;
        $response["response"] = ["status" => 'failure'];

        try {
            $otp = rand(1000, 9999);
            $expiredTime = Carbon::now()->addMinutes(10);
            $serviceName = 'Send OTP';

            $otpdata['email'] = $request->email;
            $otpdata['phone'] = $recipientPhone;
            $otpdata['expired_at'] = $expiredTime;
            $otpdata['otp'] = $otp;

            $previousRecord = RegisteredUserOtp::where('email', $request->email)->latest('id')->first();

            if (RegisteredUserOtp::create($otpdata)) {
                if ($previousRecord && $previousRecord->used == 0) {
                    $previousRecord->used = 1;
                    $previousRecord->save();
                }

                $sendEmail = null;
                $sendSMS = null;

                try {
                    $sendEmail = EmailUtils::sendEmail(
                        config('mail.from.address'),
                        $request->email,
                        'otp',
                        [
                            'otp' => $otp,
                            'name' => $recipientName,
                            'link_notification_options' =>  url(config('const.appHomeUrl')),
                            'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                            'image_1' => 'images/email/logo.jpg',
                            'image_2' => 'images/email/banner.jpg',
                        ]
                    );
                } catch (Throwable $e) {
                    $error = trim($error . ' ' . $e->getMessage());
                }

                // Send SMS
                try {
                    $sendSMS = SmsUtils::sendSms($recipientPhone, 'login_otp_notification', [
                        'otp' => $otp,
                        'url' => url(config('const.appHomeUrl')),
                    ]);
                } catch (Throwable $e) {
                    $error = trim($error . ' ' . $e->getMessage());
                }

                // OTP is saved in DB — treat as success regardless of email/SMS delivery
                $response["status"]   = true;
                $response["message"]  = 'OTP generated successfully.';

                if (env('IS_OTP_DISPLAY', false)) {
                    // Return the OTP in the response for development/testing environments
                    $response["response"] = ["status" => 'OK', "otp" => $otp];
                } else {
                    $response["response"] = ["status" => 'OK'];
                }

                if (!$sendEmail || !$sendEmail['status']) {
                    $response["message"] .= ' Failed to send email.';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $response["message"] .= ' OTP sent to your email.';
                }

                //SMS status
                if (!$sendSMS || !$sendSMS['status']) {
                    $response["message"] .= ' Failed to send SMS.';
                    if (isset($sendSMS['message'])) {
                        $error .= ' ' . $sendSMS['message'];
                    }
                } else {
                    $response["message"] .= ' OTP sent to your phone.';
                }
            } else {
                $response["message"] = "Email not found";
            }
        } catch (Throwable $e) {
            $response["message"]  = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($response['message'], $response["status"]);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, $serviceName));

        return response()->json($response);
    }
    /**
     * verify OTP of registered user
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function verifyRegisteredUserOtp(Request $request)
    {
        // input validation
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|integer',
        ]);

        $error = '';

        try {
            $serviceName = 'Verify OTP';

            $existingOtp = RegisteredUserOtp::where('otp', $request->otp)->where('email', $request->email)->first();

            $now = Carbon::now();

            // Check if OTP does not exist in the DB
            if (!$existingOtp) {
                $response["status"]   = false;
                $response["response"] = "failure";
                $response["message"]  = "Wrong email or OTP";
            } else if ($existingOtp) {

                $created_at = $existingOtp->created_at;
                $differenceInMinutes = $created_at->diffInMinutes($now);
                $used = $existingOtp->used;

                // check if time difference is less than 10 minutes and otp is not yet used
                if ($differenceInMinutes <= 10 && $used == 0) {
                    $existingOtp->used = true;
                    $existingOtp->save();
                    $response["status"]   = true;
                    $response["response"] = ["status" => 'success']; // 'success'
                    $response["message"]  = "OTP Verified";
                } else {
                    $response["status"]   = false;
                    $response["response"] = "failure";
                    $response["message"]  = "OTP used or expired";
                }
            }
        } catch (Throwable $e) {
            $response["status"]   = false;
            $response["response"] = "failure";
            $response["message"]  = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($response['message'], $response['status']);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, $serviceName));

        return response()->json($response);
    }
}

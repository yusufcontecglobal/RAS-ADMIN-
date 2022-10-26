<?php

namespace App\Http\Controllers;

use App\EmailTemplate;
use App\Services\LogUtils;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Models\Otp;
use Exception;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Carbon\Carbon;
use Throwable;

class OtpController extends Controller
{
    public function __construct()
    {
        $this->logfile = 'log';
    }


    /**
     * sendOtp
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function sendOtp(Request $request)
    {
        $otp = rand(1000, 9999);
        // input validation
        $validatedData = $request->validate([
            'email' => 'required|email',
        ]);

        $error = '';

        try {
            // $data = json_decode( file_get_contents('php://input'), true ); // this returning null
            $data = $validatedData;

            $expiredTime = Carbon::now()->addMinutes(10);
            $fromEmail = env('MAIL_USERNAME');

            $serviceName = 'Send OTP';
            $requestEmail = $request->email;

            $otpdata['email'] = $data['email'];
            $otpdata['expired_at'] = $expiredTime;
            $otpdata['otp'] = $otp;

            // create record in the database

            $previousRecord = Otp::where('email', $requestEmail)->latest('id')->first();

            if (Otp::create($otpdata)) {
                if ($previousRecord && $previousRecord->used == 0) {
                    $previousRecord->used = 1;
                    $previousRecord->save();
                }
                $response["status"]   = true;
                $response["response"] = ["status" => 'success',];
                $response["message"]  = 'OTP sent, please check your email';

                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $requestEmail,
                    'otp',
                    [
                        'otp' => $otp,
                        'name' => $requestEmail,
                        'link_notification_options' =>  url(config('const.appHomeUrl')),
                        'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                //Send SMS not implemented for guess user.

                if (!$sendEmail || !$sendEmail['status']) {
                    $response["status"]   = false;
                    $response["response"] = ["status" => 'failure'];
                    $response["message"] = 'OTP generated. Failed to send email.';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $response["status"]   = true;
                    $response["response"] = ["status" => 'success'];
                    $response["message"]  = 'OTP sent, please check your email';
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
    /**
     * verifyOtp
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function verifyOtp(Request $request)
    {

        // input validation
        $validatedData = $request->validate([
            'email' => 'required|email',
            'otp' => 'required|integer',
        ]);

        $error = '';

        try {
            $data = $validatedData;
            $serviceName = 'Verify OTP';

            $existingOtp = Otp::where('otp', $request->otp)->where('email', $request->email)->first();

            $requestEmail = $request->email;

            $now = Carbon::now();

            // update used to true if OTP already exist in DB
            if (!$existingOtp) {

                $response["status"]   = false;
                $response["response"] = "failure";
                $response["message"]  = "Wrong email or OTP";
            } else if ($existingOtp) {

                $created_at = $existingOtp->created_at;
                $differenceInMinutes = $created_at->diffInMinutes($now);
                $used = $existingOtp->used;
                $email = $existingOtp->email;
                if ($differenceInMinutes <= 10 && $used == 0) {
                    # code...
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
        die;
    }
}

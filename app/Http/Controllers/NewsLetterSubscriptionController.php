<?php

namespace App\Http\Controllers;

use App\Models\NewsLetterSubscription;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class NewsLetterSubscriptionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function subscribeToNewsLetter(Request $request)
    {
        $error = null;
        $status = false;
        $responseMessage = '';
        $response = "failure";
        $responseData = null;

        try {

            $validatedData = $request->validate([
                'email' => 'required|email',
            ]);

            $subscribedEmail = NewsLetterSubscription::where('email', $request->email)->first();
            if ($subscribedEmail) {
                NewsLetterSubscription::where('email', $request->email)->update(['status' => true]);
            } else {
                NewsLetterSubscription::create($validatedData);
            }

            $sendEmail = EmailUtils::sendEmail(
                config('mail.from.address'),
                $request->email,
                'newsletter-subscribe',
                [
                    'email' => $request->email,
                    'link_notification_options' =>  url(config('const.appHomeUrl')),
                    'link_unsubscribe' => url('/api/newsletter/unsubscribe/?email=' . $request->email),
                    'image_1' => 'images/email/logo.jpg',
                    'image_2' => 'images/email/banner.jpg'
                ]
            );

            if (!$sendEmail || !$sendEmail['status']) {
                $responseMessage = 'Failed to send email';
                if(isset($sendEmail['message'])) {
                    $error = $sendEmail['message'];
                }
            } else {
                $response = "success";
                $status = true;
                $responseMessage = "Subscribed to newsletter";
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData ? $responseData : $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Newsletter'));

        return response()->json($res);
    }

    public function unsubscribeToNewsLetter(Request $request)
    {
        $error = null;
        $status = false;
        $responseMessage = '';
        $response = "failure";
        $responseData = null;

        try {

            $request->validate([
                'email' => 'required|email',
            ]);

            $record = NewsLetterSubscription::where(['email' => $request->email, 'status' => true])->first();

            if ($record) {
                # code...
                $record->status = false;
                $record->save();

                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $request->email,
                    'newsletter-unsubscribe',
                    [
                        'email' => $request->email,
                        'link_notification_options' =>  url(config('const.appHomeUrl')),
                        'link_subscribe' =>  url(config('const.appHomeUrl')),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg'
                    ]
                );

                if (!$sendEmail || !$sendEmail['status']) {
                    if(isset($sendEmail['message'])) {
                        $responseMessage = $sendEmail['message'];
                        $error = $sendEmail['message'];
                    }
                } else {
                    $response = "success";
                    $status = true;
                    $responseMessage = "Unsubscribed to newsletter";
                }
            } else {
                $responseMessage = "Not in subscription list";
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData ? $responseData : $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Newsletter'));

        return response()->json($res);
    }

    public function sendNewsLetter(Request $request)
    {
        $error = null;
        $status = false;
        $responseMessage = '';
        $response = "failure";
        $responseData = null;

        try {

            $request->validate([
                'news_body' => 'required|string',
            ]);

            $subscribers = NewsLetterSubscription::where('status', true)->pluck('email');

            if ($subscribers) {

                foreach ($subscribers as $subscriberEmail) {

                    $sendEmail = EmailUtils::sendEmail(
                        config('mail.from.address'),
                        $subscriberEmail,
                        'send-newsletter',
                        [
                            'email' => $subscriberEmail,
                            'link_notification_options' =>  url(config('const.appHomeUrl')),
                            'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                            'image_1' => 'images/email/logo.png',
                            'news_body' => $request->news_body
                        ]
                    );
                }

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage = $subscribers;
                    if(isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $response = "success";
                    $status = true;
                    $responseMessage = "Newsletter sent";
                }
            } else {
                $responseMessage = "No subscriber found";
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData ? $responseData : $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Send Newsletter'));

        return response()->json($res);
    }
}

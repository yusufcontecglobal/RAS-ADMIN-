<?php

namespace App\Http\Controllers;

use App\Models\ContactUs;
use App\Services\LogUtils;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use Exception;
use Illuminate\Http\Request;
use Throwable;

class ContactUsController extends Controller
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
    public function store(Request $request)
    {
        // input validation
        $validatedData = $request->validate([
            'company_name' => 'required|string',
            'email' => 'required|email',
            'message' => 'required|string'
        ]);

        $error = null;
        $responseData = null;
        $responseMessage = null;
        $response = null;
        $status = null;

        try {

            $serviceName = 'Contact Us';

            $contactUs = new ContactUs($validatedData);

            // send message and save the message if the email was sent successfully

            $sendEmail = $this->notifyAdminOfContactMsg($contactUs);

            if($sendEmail['status'] === true) {

                $contactUs->save();

                $status   = true;
                $response = "success";
                $responseMessage = "Message sent successfully.";
            } else {
                $responseMessage = "Failed to send message.";
            }
        } catch (Throwable $e) {
            $status   = false;
            $response = "failure";
            $responseMessage  = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, $serviceName));

        return response()->json($res);
    }

    private function notifyAdminOfContactMsg(ContactUs $contactUs): array {
        return EmailUtils::sendEmail(
            config('mail.from.address'),
            config('mail.contact-us'),
            'contact_us',
            [
                'taxpayer_name' => $contactUs->company_name,
                'taxpayer_email' => $contactUs->email,
                'message' => $contactUs->message,
                'image_1' => 'images/email/logo.jpg',
                'image_2' => 'images/email/banner.jpg',
            ],
            null, 
            null, 
            $contactUs->email
        );
    }
}

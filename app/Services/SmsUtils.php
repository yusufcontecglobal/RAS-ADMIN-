<?php

use FontLib\Table\Type\name;

namespace App\Services;

use App\Models\Invoice;
use App\Models\SmsTemplate;
use App\Services\TokenGenerator;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;
use Throwable;
use Exception;

class SmsUtils
{

    public static function dispatch(array $smsData)
    {
        dispatch((new \App\Jobs\SendSmsNotification($smsData))->delay(now()->addSeconds(5)));
    }


    /**
     *
     * send one of the pre-configured SMS to the mobile number
     *
     * @param {string} $mobileNumber the receipient mobileNumber
     * @param {string} $templateName the name of the SMS template to use
     * @param {array} $messageBodySubstitues substitutes for the replaceables in the message body
     *
     */
    public static function sendSms(string $mobileNumber, string $templateName, array $messageBodySubstitues): array
    {

        $status = false;
        $responseMessage = '';
        $responseData = null;
        $error = null;

        if(config('const.isMobileSmsActive') == 0){
            $response = [
                'status' => true,
                'message' => 'OTP Sent',
                'data' => "Mobile OTP Bypass",
                'error' => $error,
            ];

            return $response;
        }

        // create request object to utilize the validation features
        $request = new Request([
            'mobileNumber' => $mobileNumber,
            'template_name' => $templateName,
            'message_body_substitues' => $messageBodySubstitues,
        ]);

        // do the input validation
        $request->validate([
            'mobileNumber' => 'required',
            'template_name' => 'required|string|exists:sms_templates,name',
            'message_body_substitues' => 'nullable|array',
        ]);

        $username = config('const.vanso_username');
        $password = config('const.vanso_password');
        $url = config('const.vanso_url');
        $source = config('const.vanso_scource');

        // get a predefined sms template
        $template = SmsTemplate::where('name', $request->template_name)->first();

        $data = [];
        $substitues = $request->message_body_substitues;
        foreach ($substitues as $key => $part) {
            $data[$key] = $request->message_body_substitues[$key];
        }

        $msg = Self::sms_text_content($data, $template);

        // @TODO hardcode +234 pending when proper validation for standard phone number is approved/used
        if (strlen($mobileNumber) > 10) {
            $mobileNumber = '+234' . substr($mobileNumber, -10);
        } else {
            $mobileNumber = '+234' . $mobileNumber;
        }

        // START NEW
        $logData['url'] = $url;
        $logData['method'] = 'POST';

        $req = '<?xml version="1.0"?>';
        $req .= '<operation type="submit">';
        $req .= '<account username="';
        $req .= $username;
        $req .= '" password="';
        $req .= $password . '"/><submitRequest><deliveryReport>true</deliveryReport><sourceAddress type="alphanumeric">';
        $req .= $source . '</sourceAddress><destinationAddress type="international">';
        $req .= $mobileNumber . '</destinationAddress><text encoding="ISO-8859-1">';
        $req .= bin2hex($msg);
        //$req .= ($msg);
        $req .= '</text></submitRequest></operation>';

        $logData['Request'] = array('time' => date('Y-m-d H:i:s'), 'data' => $req);

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_VERBOSE, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, FALSE);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: text/xml'));
        curl_setopt($ch, CURLOPT_POSTFIELDS, $req);
        $res = curl_exec($ch);

        // if (curl_errno($ch)) {
        //     $result =  curl_error($ch);
        //     $logData['Response'] = array('time' => date('Y-m-d H:i:s'), 'data' => $result);
        //     $responseMessage = 'Failed to send SMS.';
        //     $responseData = $result;
        //     // return false;
        // } 
        
        if($res === false)
        {
            $result =  curl_error($ch);
            $logData['Response'] = array('time' => date('Y-m-d H:i:s'), 'data' => $result);
            $responseMessage = 'Failed to send SMS.';
            $responseData = $result;
        }else {
            //getting response from server
            //$res = curl_exec($ch);
            curl_close($ch);
            $responseMessage = 'SMS sent successfully.';
            $status = true;
            $responseData = $res;

            // echo "<pre>";
            // print_r($res);
            // die('okkkk');
        }
        //END NEW

        $request['curlRequest'] = $logData;


        // $response = Http::withBasicAuth($username, $password)->post($url, [
        //     "sms" => [
        //         "dest" => $mobileNumber,
        //         "src" => $source,
        //         "text" => $msg,
        //         "unicode" => false
        //     ]
        // ]);

        // $res = self::handleSmsResponse($response);

        $response = [
            'status' => $status,
            'message' => $responseMessage,
            'data' => $responseData,
            'error' => $error,
        ];

        write_log(LogUtils::getLogData($request, $res, 'Send SMS'));
        return $response;
    }


    // public static function sendSmsOLD(string $mobileNumber, string $templateName, array $messageBodySubstitues): array
    // {

    //     // create request object to utilize the validation features
    //     $request = new Request([
    //         'mobileNumber' => $mobileNumber,
    //         'template_name' => $templateName,
    //         'message_body_substitues' => $messageBodySubstitues,
    //     ]);

    //     // do the input validation
    //     $request->validate([
    //         'mobileNumber' => 'required',
    //         'template_name' => 'required|string|exists:sms_templates,name',
    //         'message_body_substitues' => 'nullable|array',
    //     ]);

    //     $username = config('const.vanso_username');
    //     $password = config('const.vanso_password');
    //     $url = config('const.vanso_url');
    //     $source = config('const.vanso_scource');

    //     // get a predefined sms template
    //     $template = SmsTemplate::where('name', $request->template_name)->first();

    //     $data = [];
    //     $substitues = $request->message_body_substitues;
    //     foreach ($substitues as $key => $part) {
    //         $data[$key] = $request->message_body_substitues[$key];
    //     }

    //     $msg = Self::sms_text_content($data, $template);

    //     // @TODO hardcode +234 pending when proper validation for standard phone number is approved/used
    //     if (strlen($mobileNumber) > 10) {
    //         $mobileNumber = '+234' . substr($mobileNumber, -10);
    //     } else {
    //         $mobileNumber = '+234' . $mobileNumber;
    //     }

    //     $response = Http::withBasicAuth($username, $password)->post($url, [
    //         "sms" => [
    //             "dest" => $mobileNumber,
    //             "src" => $source,
    //             "text" => $msg,
    //             "unicode" => false
    //         ]
    //     ]);

    //     $res = self::handleSmsResponse($response);
    //     write_log(LogUtils::getLogData($request, $res, 'Send SMS'));

    //     return $res;
    // }

    private static function sms_text_content($data, $template)
    {
        $content_text = preg_replace_callback('/{{(.*?)}}/', function ($matches) use ($data, $template) {
            list($shortCode, $index) = $matches;
            if (isset($data[$index])) {
                return $data[$index];
            } else {
                throw new Exception("invalid or no data for shortcode {$shortCode}");
            }
        }, $template->content);

        return $content_text;
    }


    /**
     *
     * send one of the pre-configured SMS to the mobile number
     *
     * @param {string} $mobileNumber mobile phone number
     * @param {string} $option one of the SMS options SmsUtils@SMS_OPTIONS
     *
     */
    // public function sendSms(string $mobileNumber, string $option): array
    // {

    //     if (!$this->isValidSmsOption($option)) {
    //         return $option . ' is not a valid SMS option';
    //     }

    //     $username = config('const.vanso_username');
    //     $password = config('const.vanso_password');
    //     $url = config('const.vanso_url');

    //     $msg = $this->getSmsContent($option);
    //     $source = config('const.vanso_scource');

    //     // @TODO hardcode +234 pending when proper validation for standard phone number is approved/used
    //     if (strlen($mobileNumber) > 10) {
    //         $mobileNumber = '+234' . substr($mobileNumber, -10);
    //     } else {
    //         $mobileNumber = '+234' . $mobileNumber;
    //     }

    //     $response = Http::withBasicAuth($username, $password)->post($url, [
    //         "sms" => [
    //             "dest" => $mobileNumber,
    //             "src" => $source,
    //             "text" => $msg,
    //             "unicode" => false
    //         ]
    //     ]);

    //     return $this->handleSmsResponse($response);
    // }

    /**
     *
     * Handle response for SMS submission
     *
     * @param {Illuminate\Http\Client\Response} $response
     *
     * @return array
     */
    private static function handleSmsResponse(Response $response): array
    {

        $status = false;
        $responseMessage = '';
        $responseData = null;
        $error = null;
        $statusCode = null;

        // handle response
        if (!$response->successful()) {

            $responseMessage = 'Failed to send SMS.';

            if ($response->clientError()) {
                $responseMessage .= ' Client error.';
            } elseif ($response->serverError()) {
                $responseMessage .= ' External server error.';
            }
        } else {

            $resBody = json_decode($response->body(), true);
            $responseData = $resBody;

            if (strtoupper($resBody['status']) === 'ACCEPTED') {
                $responseMessage = ' SMS sent successfully.';
                $status = true;
            } else {
                // $responseMessage = $resBody['errorMessage'] ? $resBody['errorMessage'] : ' Failed to submit SMS';
                $responseMessage = ' Failed to send SMS';
            }

            $statusCode = $response->status();
        }

        return [
            'status' => $status,
            'message' => $responseMessage,
            'data' => $responseData,
            'error' => $error,
            'status_code' => $statusCode,
        ];
    }

    /*
        SMS options
    -------------------------------------------------------------------- */
    public const SMS_OPTION_LOGIN_OTP = 'SMS_OPTION_LOGIN_OTP';
    public const SMS_OPTION_PAYMENT_OTP = 'SMS_OPTION_PAYMENT_OTP';
    public const SMS_OPTIONS = [
        SmsUtils::SMS_OPTION_LOGIN_OTP,
        SmsUtils::SMS_OPTION_PAYMENT_OTP,
    ];

    /**
     * check if the SMS option is one of the configured options
     *
     * @param {string} option
     */
    private function isValidSmsOption(string $option)
    {

        foreach (SmsUtils::SMS_OPTIONS as $validOption) {
            if ($option === $validOption) return true;
        }

        return false;
    }

    /**
     * get content of SMS depending on the selected option
     *
     * @param {string} option
     */
    public function getSmsContent($option)
    {
        switch ($option) {
            case SmsUtils::SMS_OPTION_LOGIN_OTP:
                return $this->loginOtpSmsContent();
            case SmsUtils::SMS_OPTION_PAYMENT_OTP:
                return $this->paymentSmsContent();
            default:
                return null;
        }
    }

    private function loginOtpSmsContent()
    {
        return 'Dear taxpayer, the OTP for your login confirmation is ' . TokenGenerator::randInt(6) . '. Thank you from ' . config('app.name');
    }

    private function paymentSmsContent()
    {
        return 'Dear taxpayer, payment for invoice no. TEST1234 was successful. Thank you from ' . config('app.name');
    }

    public static function sendMailAndSMS($assessment,$taxpayerName,$taxpayer,string $stream_id,string $stream_name)
    {
                        // Get invoice data if any
        $invoice = Invoice::where($stream_id, $assessment->id)->first();
        // Send Mail to Taxpayer
        EmailUtils::sendEmail(
            config('mail.from.address'),
            $taxpayer->email,
            'monthly_assessment',
            [
                'name' => $taxpayerName,
                'due_date' => $assessment->date_generated,
                'link_login' => config('const.appHomeUrl'),
                'image_1' => 'images/email/logo.jpg',
                'image_2' => 'images/email/banner.jpg',
                'image_3' => 'images/email/visit-portal.png'
            ],null, $stream_name
        );
        
        $assessmentSmsData = array(
            'mobile_number' => $taxpayer->phone,
            'template_name' => 'assessment_notification',
            'message_body_substitues' =>  [
                'taxpayer_name' => $taxpayerName,
                'taxpayer_id' => $taxpayer->taxpayer_id,
                'income_stream_name' => $stream_name,
                'amount_due' => $assessment->amount_to_pay_as_tax,
                'assessment_month_year' => $assessment->date_generated,
                'invoice_no' => $invoice ? $invoice->invoice_number : "",
                'due_date' => $assessment->date_generated,
            ],
        );
        SmsUtils::dispatch($assessmentSmsData);
    }
}

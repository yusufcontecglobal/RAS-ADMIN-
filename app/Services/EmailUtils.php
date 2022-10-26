<?php

namespace App\Services;

use App\Models\EmailTemplate;
use App\Models\ListOfAttachmentFromHtml;
use App\Models\Reminder;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Throwable;
use Carbon\Carbon;
use App\User;
use App\Models\Individual;
use App\Models\Corporate;
use Illuminate\Support\Facades\DB;

final class EmailUtils
{

    /**
     * 
     * @param $fromEmail the sender email
     * @param $toEmail the receipient email
     * @param $templateName the name of the email template to use
     * @param $messageBodySubstitues substitutes for the replaceables in the message body
     * 
     */
    public static function sendEmail($fromEmail, $toEmail, $templateName, array $messageBodySubstitues, ListOfAttachmentFromHtml $listOfAttachmentsFromHtml = null, $emailSubject = null, $replyTo = null)
    {

        $status = false;
        $responseMsg = '';
        
        $no_of_times_sent = 0;
        $delivery_status = "0";

        // create request object to utilize the validation features
        $request = new Request([
            'from_email' => $fromEmail,
            'to_email' => $toEmail,
            'template_name' => $templateName,
            'message_body_substitues' => $messageBodySubstitues,
        ]);

        // do the input validation
        $request->validate([
            'from_email' => 'required|email',
            'to_email' => 'required|email',
            'message_body_substitues' => 'nullable|array',
        ]);

        try {
            
            // get a predefined email template
            $template = EmailTemplate::where('name', $request->template_name)->first();
            
            if (!$template) {
                $responseMsg = $request->template_name . " template not found";
            } else {

                $data = [];
                $substitues = $request->message_body_substitues;
                foreach ($substitues as $key => $part) {
                    $data[$key] = $request->message_body_substitues[$key];
                }

                $from = $request->from_email;
                $to = $request->to_email;
                $templatecontentHtml = null;
                $templatecontentHtml = EmailUtils::email_html_content($data, $from, $to, $template, $listOfAttachmentsFromHtml, $emailSubject);

                Mail::send([], [], function ($message) use ($from, $to, $template, $data, $listOfAttachmentsFromHtml, $emailSubject, $replyTo) {

                    $body = null;

                    $body = preg_replace_callback('/{{(.*?)}}/', function ($matches) use ($data, $message) {
                        list($shortCode, $index) = $matches;

                        if (isset($data[$index])) {

                            $shortCodes[] = $shortCode;

                            $exploded = explode("_", trim(trim($shortCode, "{{"), "}}"));

                            // NB: image shortcodes should start with image_
                            if (is_array($exploded) && count($exploded) > 0 && $exploded[0] === 'image') {

                                if (!File::exists(public_path($data[$index]))) {
                                    throw new Exception("File not found for shortcode {$shortCode}");
                                }

                                return $message->embed(public_path($data[$index]));
                            }

                            return $data[$index];
                        } else {
                            throw new Exception("invalid or no data for shortcode {$shortCode}");
                        }
                    }, $template->content);

                    // Attachments
                    if($listOfAttachmentsFromHtml) {
                        foreach($listOfAttachmentsFromHtml->getAttachments() as $attachmentFromHtml) {

                            $f = App::make('dompdf.wrapper');
                            $f->loadHtml($attachmentFromHtml->getHtml());
                            $message->attachData($f->stream(), $attachmentFromHtml->getFileName(), [
                                'mime' => $attachmentFromHtml->getFileMime(),
                            ]);
                        }
                    }

                    if($replyTo) {
                        $message->replyTo($replyTo);
                    }

                    $message->from($from, config('const.default_email_sender_name'))
                        ->to($to)
                        ->subject($emailSubject ? $emailSubject : $template->subject)
                        ->setBody($body, 'text/html');

                });
                
                $reminder_insertdata = array();
                $reciepient_user_detail = User::where('email', $to)->first();
                if ($reciepient_user_detail && $reciepient_user_detail->application_id && $reciepient_user_detail->application_id ===3) {
                    $individual = Individual::where('id', $reciepient_user_detail->individual_id)->first();
                    $taxpayer_id = $individual->taxpayer_id;
                } elseif ($reciepient_user_detail && $reciepient_user_detail->application_id && $reciepient_user_detail->application_id ===1) {
                    $corporate = Corporate::where('id', $reciepient_user_detail->corporate_id)->first();
                    $taxpayer_id = $corporate->taxpayer_id;
                }
                $reminder_insertdata = array(
                    'taxpayer_name' => $reciepient_user_detail->name ?? null,
                    'taxpayer_id' => $taxpayer_id ?? null,
                    'corporate_id' => $reciepient_user_detail->corporate_id ?? null,
                    'role_id' => $reciepient_user_detail->role_id ?? null,
                    'user_id' => $reciepient_user_detail->id ?? null,
                    'tax_office_id' => $reciepient_user_detail->tax_office_id ?? null,
                    'reminder_type' => $emailSubject ? $emailSubject : $template->subject,
                    'date_sent' => date('Y-m-d'),
                    'reciepient_email' => $to ?? "",
                    'application_id' => $reciepient_user_detail->application_id ?? "",
                    'no_of_times_sent' => $no_of_times_sent,
                    'delivery_status' => $delivery_status,
                    'email_template' => $templatecontentHtml,
                );
                if (count(Mail::failures()) > 0) {
                    Reminder::create($reminder_insertdata);
//                    $responseMsg = "There was one or more failures. Email not sent";
                } else {
                    $no_of_times_sent = "1";
                    $delivery_status = "1";
                    $reminder_insertdata['no_of_times_sent'] = $no_of_times_sent;
                    $reminder_insertdata['delivery_status'] = $delivery_status;
                    Reminder::create($reminder_insertdata);
                }
                $responseMsg = 'Email sent.';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMsg = $e->getMessage();
        }

        return ['status' => $status, 'message' => $responseMsg];
    }
    
    /**
     * 
     * @param type $fromEmail
     * @param type $toEmail
     * @param type $templateName
     * @param type $reminder_id
     * @param type $body_content
     * @return type
     */
    public static function resendEmail($fromEmail, $toEmail, $templateName, $reminder_id, $body_content) {
        $status = false;
        $responseMsg = '';
        try {

            Mail::send(array(), array(), function($message) use ($fromEmail, $toEmail, $templateName, $reminder_id, $body_content) {

                $message->from($fromEmail, config('const.default_email_sender_name'))
                        ->to($toEmail)
                        ->subject($templateName)
                        ->setBody($body_content, 'text/html');
            });
            $reminder_updatedata = array(
                'date_sent' => date('Y-m-d'),
                'no_of_times_sent' => DB::raw('no_of_times_sent + 1'),
                'delivery_status' => "1",
            );
            if (count(Mail::failures()) > 0) {
                $responseMsg = "There was one or more failures. Email not sent";
            } else {
                Reminder::where('id', $reminder_id)->update($reminder_updatedata);
            }
            $responseMsg = 'Email Re-Sent.';
            $status = true;
        } catch (Throwable $e) {
            $responseMsg = $e->getMessage();
        }

        return ['status' => $status, 'message' => $responseMsg];
    }

    private static function email_html_content($data, $from, $to, $template, $listOfAttachmentsFromHtml, $emailSubject) {
        $content_html = preg_replace_callback('/{{(.*?)}}/', function ($matches) use ($data, $from, $to, $template, $listOfAttachmentsFromHtml, $emailSubject) {
            list($shortCode, $index) = $matches;
            if (isset($data[$index])) {

                $shortCodes[] = $shortCode;

                $exploded = explode("_", trim(trim($shortCode, "{{"), "}}"));

                // NB: image shortcodes should start with image_
                if (is_array($exploded) && count($exploded) > 0 && $exploded[0] === 'image') {

                    if (!File::exists(public_path($data[$index]))) {
                        throw new Exception("File not found for shortcode {$shortCode}");
                    }
                    $data[$index]=env("FILE_URL")."/".$data[$index];
                }
                return $data[$index];
            } else {
                throw new Exception("invalid or no data for shortcode {$shortCode}");
            }
        }, $template->content);
        
        return $content_html;
    }
}

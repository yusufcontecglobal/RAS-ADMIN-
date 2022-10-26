<?php

namespace App\Http\Controllers;

use App\Models\EmailTemplate;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Throwable;

/**
 * 
 * Handles CRUD operations for Email templates related actions
 */
class DefaultEmailController extends Controller
{
    public function makeEmailTemplates(Request $request) {

        $responseData = null;
        $error = null;
        $status = true;
        $responseMessage = '';
        
        // validate input
        $request->validate([
            'name' => 'required|string',
            'subject' => 'required|string',
            'content' => 'required|string',
        ]);
        
        try {
            // create or update email tamplate and save in the database
            $emailTemplate = EmailTemplate::where('name', $request->name)->first();
            
            // update if template already created
            if($emailTemplate) {
                $emailTemplate->subject = $request->subject;
                $emailTemplate->content = $request->content;
                $emailTemplate->save();
            }
            // else, create template
            else {
                $emailTemplate = EmailTemplate::create([
                    'name' => $request->name,
                    'subject' => $request->subject,
                    'content' => $request->content,
                ]);
            }

            $responseData = $emailTemplate;
            $responseMessage = 'templated updated';
            
        }  catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'create email template'));

        return response()->json($res);
    }
}

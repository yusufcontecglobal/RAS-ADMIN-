<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\Services\EmailUtils;
use App\Models\Reminder;
use Throwable;
use Illuminate\Support\Facades\Validator;
use App\User;
use Illuminate\Support\Facades\DB;

/**
 * Handles CRUD operations for reminders
 */
class ReminderController extends Controller
{
    /**
     * get reminders collection
     * 
     * @param Request $request
     * @return type
     */
    public function index(Request $request) {
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        
        if(!$user->hasRole('revenue_super_admin')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        try {

            // for query filter
            $query = array();
            if($request->tax_office_id) {
                $query[] = ['reminders.tax_office_id', '=', $request->tax_office_id];
            }

            $reminderList = DB::table('reminders') 
                    ->leftJoin('users', 'users.id', '=', 'reminders.user_id')
                    ->where($query)
                    ->select(
                        'reminders.*'
                    )
                    ->orderBy('id','DESC');

            $reminderList_Total_Count = $reminderList->get()->count();
            
            if ($request->per_page && $request->page_no) {
                $reminderList = $reminderList->offset(($request->page_no - 1)*$request->per_page)->limit($request->per_page)->get();;
                $responseData['data'] = $reminderList->toArray();
                $responseData['total_record_count'] = $reminderList_Total_Count;
            }
            else {
                $reminderList = $reminderList->get();
                $responseData = [];
                $responseData['data'] = $reminderList;
                $responseData['total_record_count'] = $reminderList_Total_Count;
            }

            if ($reminderList && $reminderList->count() > 0) {
                $responseMessage = 'Reminder List found';
            } else {
                $responseMessage = 'Reminder List Not found';
            }

            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Reminders'));

        return response()->json($res);
    }
    /**
     * get single reminder
     * 
     * @param Request $request
     * @param type $id
     * @return type
     */
    public function show(Request $request, $id) {
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $reminderList = Reminder::find($id);
            if($reminderList) {
                $responseData = $reminderList;

                $responseMessage = 'Query ok';
                $status = true;

            } else {
                $responseMessage = 'There is no reminder with that id.';
            }

        }  catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Single Reminder By Id'));

        return response()->json($res);
    }
    
    /**
     * Resend the email for failed delivery status reminders
     * 
     * @param Request $request
     * @return type
     */
    public function resendReminderEmail(Request $request, $reminder_id) {
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $reminderList = Reminder::find($reminder_id);
            if($reminderList) {

                $sendEmail = EmailUtils::resendEmail(
                    config('mail.from.address'),
                    $reminderList->reciepient_email,
                    $reminderList->reminder_type,
                    $reminderList->id,
                    $reminderList->email_template,
                );
                 if (!$sendEmail || !$sendEmail['status']) {
                        $responseMessage .= ' Failed to resend reminder email.';
                        if(isset($sendEmail['message'])) {
                            $error = $sendEmail['message'];
                        }
                    } else {
                        $responseMessage .= ' Email resent succesfully.';
                    } 
                    $responseData = $sendEmail;
                    $status = true;
            } else {
                $responseMessage = 'There is no reminder with that id.';
            }
        }  catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Resend Email By Reminder Id'));

        return response()->json($res);
    }
}
<?php


namespace App\Services;

use App\Models\AnnualReturn;
use App\Models\Assessment;
use App\Models\DirectAssessment;
use App\Models\AttachmentFromHtml;
use App\Models\Corporate;
use App\Models\FileProjection;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\ListOfAttachmentFromHtml;
use App\Models\Role;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ReminderUtils {
    
    public static function remindOfUnpaidInvoice() {

        try {

            $role = Role::where('name', 'system')->first();
            if(!$role) {
                
                $responseMessage = 'remindOfUnpaidInvoice: err - No such role system';
                $res = AppHttpUtils::responseStructure($responseMessage, true, null);
                write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $res, 'Test TestTaskScheduler'));
                return false;
            }
            
            $user = User::where('role_id', $role->id)->first();
            if(!$user) {
                
                 $responseMessage = 'remindOfUnpaidInvoice: err - No such user with system role id';
                 $res = AppHttpUtils::responseStructure($responseMessage, true, null);
                 write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $res, 'Test TestTaskScheduler'));
                 
                 return false;
            }
            
            $responseData = null;
            $error = null;
            $status = false;
            $responseMessage = '';
            

       

            // if up to 30 days since created
            $today = Carbon::now();
            
            $pastThirtyDays = Carbon::now()->startOfDay()->subDays(30);
            $pastThirtyDaysPlus7 = Carbon::now()->startOfDay()->subDays(30 + 7);
            $pastThirtyDaysPlus14 = Carbon::now()->startOfDay()->subDays(30 + 14);
            $pastThirtyDaysPlus21 = Carbon::now()->startOfDay()->subDays(30 + 21);
            $pastThirtyDaysPlus42 = Carbon::now()->startOfDay()->subDays(30 + 42);
            
            
            $invoices = Invoice::where([
                ['created_at', '<=', $pastThirtyDays], // 1ST REMINDER CONDITION - up to 3o days ago.
                ['reminder_count', '<', 5],
                ['payment_status', '!=', 1],
            ])
                ->orderBy('reminder_sent_at', 'asc')
                ->get();

            
            if($invoices->count() < 1) {
                $responseMessage = $invoices->count() . ' Invoice IDs supplied.';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Payment Reminder'));
            
                return true;
            }
            

            //////////////////////////////////////////////////////////////
            
            
            $invoiceCount = 0;
            $responseData = [];
        
            foreach ($invoices as $invoice) {
        
                if($invoice->reminder_count >= 4 && Carbon::parse($invoice->reminder_sent_at)->lt($pastThirtyDaysPlus42)) {
                    // @TODO Move to enforcament bucket
                   
                }
        
                if($invoice->reminder_count >= 4 ||  // Max 4 reminders
                    ($invoice->reminder_count > 0 &&
                        // 2ND REMINDER CONDITION
                        (
                            $invoice->reminder_count == 1 && // sent only 1st reminder
                            Carbon::parse($invoice->reminder_sent_at)->gt($pastThirtyDaysPlus7) // less than 7 days after 1st reminder
                        ) || 
                        // 3RD REMINDER CONDITION
                        (
                            $invoice->reminder_count  == 2 && // sent 2nd reminder
                            Carbon::parse($invoice->reminder_sent_at)->gt($pastThirtyDaysPlus14) // less than 7 days after 2nd reminder
                        ) || 
                        // 4TH REMINDER CONDITION
                        (
                            $invoice->reminder_count  == 3 && // sent 3rd reminder
                            Carbon::parse($invoice->reminder_sent_at)->gt($pastThirtyDaysPlus21) // less than 7 days after 3rd reminder
                        )
                    )
                ) {

                    continue;
                }

                        
                $corporate = $invoice->corporate;
                $individual = $invoice->individual;
                $taxpayer = $individual ? $individual : $corporate;

                if(!$taxpayer) {
                    continue;
                }

                // days left...
                // 42 days max; hence:
                // 42 - days elapsed:
                // 42 - (today - invoice date):
                $daysLeft = $pastThirtyDaysPlus42->diffInDays($today);




                $invoice->reminder_count = $invoice->reminder_count + 1;
                
                // notify of assessment via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $taxpayer->email,
                    'reminder_pending_payment',
                    [
                        'name' => $individual ? $individual->first_name : $corporate->company_name,
                        'taxpayer_id' => $taxpayer->taxpayer_id,
                        'invoice_number' => $invoice->invoice_number,
                        'invoice_created_at' => Carbon::parse($invoice->created_at)->format('F Y'),
                        'days_remaining' => $daysLeft,
                        // 'payment_url' => $invoice->payment_url,

                        'due_date' => Carbon::parse($invoice->due_date)->format('F Y'),
                        'link_login' => config('const.appHomeUrl'),

                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ],
                    null,
                    'Reminder ' . $invoice->reminder_count .' - RAS Payment'
                );
    
                if($sendEmail['status']) { // true/success
                    $invoice->reminder_sent_at = now();
                    $invoice->save();
                }
            }
        
            $responseMessage = $invoiceCount . ' Reminders sent for ' . $invoiceCount . ' Direct Assessment Invoices';
            $status = true;
        
        } catch (Throwable $e) {
            
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Send Payment Reminder'));
        
        return $status;
    }

    public static function remindToFileAnnualReturn() {

        $role = Role::where('name', 'system')->first();
        if(!$role) return false;

        $user = User::where('role_id', $role->id)->first();
        if(!$user) return false;
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $startOfTheYear = Carbon::now()->startOfYear();
        $endOfTheYear = Carbon::now()->endOfYear();
        $jan27th = Carbon::now()->startOfYear()->addDays(26);
        $jan31st = Carbon::now()->startOfYear()->addDays(30);
        $today = Carbon::now();

        if($today->lt($jan27th)) {
            $responseMessage = 'Date not up to the jan 27th.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Annual Returns Reminder'));

            return true;
        }

        if($today->gt($jan31st)) {
            $responseMessage = 'Date greater than the jan 31st.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Annual Returns Reminder'));

            return true;
        }

        // get days before dealine
        $daysLeft = $jan31st->diffInDays($today);

        // get ids of assessments already generated for this month
        $ids = AnnualReturn::where([
            ['due_date', '>=', $startOfTheYear],
            ['due_date', '<=', $endOfTheYear]
        ])->pluck('id')->toArray();

        // get corporates that have not generated assessment
        $corporates = Corporate::whereIntegerNotInRaw('id', $ids)->where(function($query) use ($startOfTheYear) {
            $query->where('reminder_annual_projection_sent_at', '<', $startOfTheYear);
            $query->orWhere('reminder_annual_projection_sent_at', '=', null);
        })->get();
        
        if($corporates->count() < 1) {
            $responseMessage = $corporates->count() . ' Corporate IDs supplied.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Annual Returns Reminder'));

            return true;
        }

        //////////////////////////////////////////////////////////////

        try {

            $notifCount = 0;
            $responseData = [];

            // send reminder to corporates
            foreach($corporates as $corporate) {

                // @TODO check that email should be sent to this corporate 

                // notify of assessment via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $corporate->email,
                    'reminder_annual_return',
                    [
                        'name' => $corporate->company_name,
                        'taxpayer_id' => $corporate->taxpayer_id,
                        'due_date' => Carbon::parse($jan27th)->format('F Y'),
                        'link_login' => config('const.appHomeUrl'),
                        'days_remaining' => $daysLeft,

                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ],
                );

                if($sendEmail['status']) { // true/success
                    $corporate->reminder_annual_return_sent_at = now();
                    $corporate->save();
                    $notifCount++;
                }
            }
    
            $responseMessage = $notifCount . ' Reminders sent.';
            $status = true;

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Send Annual Returns Reminder'));

        return $status;
    }

    public static function remindToFileAnnualProjection() {

        $role = Role::where('name', 'system')->first();
        if(!$role) return false;

        $user = User::where('role_id', $role->id)->first();
        if(!$user) return false;
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $startOfTheYear = Carbon::now()->startOfYear();
        $endOfTheYear = Carbon::now()->endOfYear();
        $march27th = Carbon::now()->startOfYear()->addDays(26);
        $march31st = Carbon::now()->startOfYear()->addDays(30);
        $today = Carbon::now();

        if($today->lt($march27th)) {
            $responseMessage = 'Date not up to the March 27th.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Annual Projection Reminder'));

            return true;
        }

        if($today->gt($march31st)) {
            $responseMessage = 'Date greater than the March 31st.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Annual Projection Reminder'));

            return true;
        }

        // get days before dealine
        $daysLeft = $march31st->diffInDays($today);

        // get ids of assessments already generated for this month
        $ids = FileProjection::where([
            ['due_date', '>=', $startOfTheYear],
            ['due_date', '<=', $endOfTheYear]
        ])->pluck('id')->toArray();

        // get corporates that have not generated assessment
        $corporates = Corporate::whereIntegerNotInRaw('id', $ids)->where(function($query) use ($startOfTheYear) {
            $query->where('reminder_annual_projection_sent_at', '<', $startOfTheYear);
            $query->orWhere('reminder_annual_projection_sent_at', '=', null);
        })->get();
        
        if($corporates->count() < 1) {
            $responseMessage = $corporates->count() . ' Corporate IDs supplied.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Annual Projection Reminder'));

            return true;
        }

        //////////////////////////////////////////////////////////////

        try {

            $notifCount = 0;
            $responseData = [];

            // send reminder to corporates
            foreach($corporates as $corporate) {

                // @TODO check that email should be sent to this corporate 

                // notify of assessment via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $corporate->email,
                    'reminder_annual_projection',
                    [
                        'name' => $corporate->company_name,
                        'taxpayer_id' => $corporate->taxpayer_id,
                        'due_date' => Carbon::parse($march27th)->format('F Y'),
                        'link_login' => config('const.appHomeUrl'),
                        'days_remaining' => $daysLeft,

                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ],
                );

                if($sendEmail['status']) { // true/success
                    $corporate->reminder_annual_projection_sent_at = now();
                    $corporate->save();
                    $notifCount++;
                }
            }

            $responseMessage = $notifCount . ' Reminders sent.';
            $status = true;

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Send Annual Projection Reminder'));

        return $status;
    }

    public static function remindToFilePayeAssessment() {

        $role = Role::where('name', 'system')->first();
        if(!$role) return false;

        $user = User::where('role_id', $role->id)->first();
        if(!$user) return false;
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $today = Carbon::now();
        $startOfTheMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();
        $sixthDayOfTheMonth = Carbon::now()->startOfMonth()->addDays(5);
        $tenthDayOfTheMonth = Carbon::now()->startOfMonth()->addDays(9);

        if($today->lt($sixthDayOfTheMonth)) {
            $responseMessage = 'Date not up to the 6th day of the month.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Paye Assessment Reminder'));

            return true;
        }

        if($today->gt($sixthDayOfTheMonth)) {
            $responseMessage = 'Date greater than the 10th day of the month.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Paye Assessment Reminder'));

            return true;
        }

        // get days before dealine
        $daysLeft = $tenthDayOfTheMonth->diffInDays($today);

        // get ids of assessments already generated for this month
        $ids = Assessment::where([
            ['due_date', '>=', $startOfTheMonth],
            ['due_date', '<=', $endOfMonth]
        ])->pluck('id')->toArray();

        // get corporates that have not generated assessment
        $corporates = Corporate::whereIntegerNotInRaw('id', $ids)->where(function($query) use ($startOfTheMonth) {
            $query->where('reminder_sent_at', '<', $startOfTheMonth);
            $query->orWhere('reminder_sent_at', '=', null);
        })->get();

        
        if($corporates->count() < 1) {
            $responseMessage = $corporates->count() . ' Corporate IDs supplied.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Paye Assessment Reminder'));

            return true;
        }

        //////////////////////////////////////////////////////////////

        try {

            $notifCount = 0;
            $responseData = [];

            // send reminder to corporates
            foreach($corporates as $corporate) {

                // @TODO check that email should be sent to this corporate

                // notify of assessment via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $corporate->email,
                    'reminder_paye_assessment',
                    [
                        'name' => $corporate->company_name,
                        'taxpayer_id' => $corporate->taxpayer_id,
                        'due_date' => Carbon::parse($sixthDayOfTheMonth)->format('F Y'),
                        'link_login' => config('const.appHomeUrl'),
                        'days_remaining' => $daysLeft,

                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ],
                );

                if($sendEmail['status']) { // true/success
                    $corporate->reminder_sent_at = now();
                    $corporate->save();
                    $notifCount++;
                }
            }
    
            $responseMessage = $notifCount . ' Reminders sent.';
            $status = true;

        } catch (Throwable $e) {
            
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Send Paye Assessment Reminder'));

        return $status;
    }

    public static function remindToFileDirectAssessment() {

        $role = Role::where('name', 'system')->first();
        if(!$role) return false;
        
        $user = User::where('role_id', $role->id)->first();
        if(!$user) return false;
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        
        $startOfTheYear = Carbon::now()->startOfYear();
        $endOfTheYear = Carbon::now()->endOfYear();
        $jan27th = Carbon::now()->startOfYear()->addDays(26);
        $jan31st = Carbon::now()->startOfYear()->addDays(30);
        $today = Carbon::now();
       
        if($today->lt($jan27th)) {
            $responseMessage = 'Date not up to the jan 27th.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Annual Returns Reminder'));
        
            return true;
        }
        
        if($today->gt($jan31st)) {
            $responseMessage = 'Date greater than the jan 31st.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Annual Returns Reminder'));
        
            return true;
        }
        
        // get days before dealine
        $daysLeft = $jan31st->diffInDays($today);
        
        // get ids of assessments already generated for this month
        $ids = DirectAssessment::where([
            ['due_date', '>=', $startOfTheYear],
            ['due_date', '<=', $endOfTheYear]
        ])->pluck('id')->toArray();
        
        // get individuals that have not generated assessment
        $individuals = Individual::whereIntegerNotInRaw('id', $ids)->where(function($query) use ($startOfTheYear) {
            $query->where('reminder_sent_at', '<', $startOfTheYear);
            $query->orWhere('reminder_sent_at', '=', null);
        })->get();

        if($individuals->count() < 1) {
            $responseMessage = $individuals->count() . ' Individual IDs supplied.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Annual Returns Reminder'));
        
            return true;
        }
        
        //////////////////////////////////////////////////////////////
        
        try {
        
            $notifCount = 0;
            $responseData = [];
                
            // send reminder to individuals
            foreach($individuals as $individual) {

                // @TODO check that email should be sent to this individual
        
                // notify of assessment via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $individual->email,
                    'reminder_direct_assessment',
                    [
                        'name' => $individual->first_name,
                        'taxpayer_id' => $individual->taxpayer_id,
                        'due_date' => Carbon::parse($jan27th)->format('F Y'),
                        'link_login' => config('const.appHomeUrl'),
                        'days_remaining' => $daysLeft,
        
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ],
                );
        
                if($sendEmail['status']) { // true/success
                    $individual->reminder_sent_at = now();
                    $individual->save();
                    $notifCount++;
                }
            }
        
            $responseMessage = $notifCount . ' Reminders sent.';
            $status = true;
        
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Send Annual Returns Reminder'));
        
        return $status;
    }
        
    public static function remindToPayForDirectAssessment() {

        $role = Role::where('name', 'system')->first();
        if(!$role) return false;

        $user = User::where('role_id', $role->id)->first();
        if(!$user) return false;
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // if up to 30 days since created
        $pastThirtyDays = Carbon::now()->startOfDay()->subDays(30);
        $pastThirtyDaysPlus7 = Carbon::now()->startOfDay()->subDays(30 + 7);
        $pastThirtyDaysPlus14 = Carbon::now()->startOfDay()->subDays(30 + 14);
        $pastThirtyDaysPlus21 = Carbon::now()->startOfDay()->subDays(30 + 21);
        $pastThirtyDaysPlus42 = Carbon::now()->startOfDay()->subDays(30 + 42);

        $assessments = DirectAssessment::where([
            ['created_at', '<=', $pastThirtyDays], // 1ST REMINDER CONDITION - up to 3o days ago.
            ['payment_status', '!=', 1],
        ])
            ->orderBy('reminder_sent_at', 'asc')
            ->get();
        
        if($assessments->count() < 1) {
            $responseMessage = $assessments->count() . ' DirectAssessment IDs supplied.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Send Paye Assessment Reminder'));

            return true;
        }

        //////////////////////////////////////////////////////////////

        try {
            $assessmentCount = 0;
            $responseData = [];

            foreach ($assessments as $assessment) {

                if($assessment->reminder_count >= 4 && Carbon::parse($assessment->reminder_sent_at)->lt($pastThirtyDaysPlus42)) {
                    // @TODO Move to enforcament bucket
                   
                }

                if($assessment->reminder_count >= 4 ||  // Max 4 reminders
                    ($assessment->reminder_count > 0 &&
                        // 2ND REMINDER CONDITION
                        (
                            $assessment->reminder_count  == 1 && // sent only 1st reminder
                            Carbon::parse($assessment->reminder_sent_at)->gt($pastThirtyDaysPlus7) // less than 7 days after 1st reminder
                        ) || 
                        // 3RD REMINDER CONDITION
                        (
                            $assessment->reminder_count  == 2 && // sent 2nd reminder
                            Carbon::parse($assessment->reminder_sent_at)->gt($pastThirtyDaysPlus14) // less than 7 days after 2nd reminder
                        ) || 
                        // 4TH REMINDER CONDITION
                        (
                            $assessment->reminder_count  == 3 && // sent 3rd reminder
                            Carbon::parse($assessment->reminder_sent_at)->gt($pastThirtyDaysPlus21) // less than 7 days after 3rd reminder
                        )
                    )
                ) {
                    continue;
                }

                $invoice = Invoice::where('direct_assessment_id', $assessment->id)->first();
                
                $listOfAttachmentFromHtml = new ListOfAttachmentFromHtml();

                $html = AssessmentUtils::getDirectAssessmentEmailAttachHtml($assessment);

                if($html) {

                    $listOfAttachmentFromHtml->appendAttachment(new AttachmentFromHtml(
                        $html,
                        'direct_assessment_reminder_' . Carbon::parse($assessment->due_date)->format('F Y') .'.pdf',
                        'application/pdf'
                    ));

                    // notify of assessment via email
                    $sendEmail = EmailUtils::sendEmail(
                        config('mail.from.address'),
                        $assessment->individual->email,
                        'reminder_direct_assessment',
                        [
                            'name' => $assessment->individual->first_name,
                            'due_date' => Carbon::parse($assessment->due_date)->format('F Y'),
                            'payment_url' => $invoice ? $invoice->payment_url : config('const.appHomeUrl'),
                            'created_at' => Carbon::parse($assessment->created_at)->format('d F Y'),
                            'link_login' => config('const.appHomeUrl'),
                            'image_1' => 'images/email/logo.jpg',
                            'image_2' => 'images/email/banner.jpg',
                            'image_3' => 'images/email/visit-portal.png'
                        ],

                        $listOfAttachmentFromHtml
                    );

                    if($sendEmail['status']) { // true/success
                        $assessment->reminder_sent_at = now();
                        $assessment->reminder_count = $assessment->reminder_count + 1;
                        $assessment->save();
                    }
                }
            }

            $responseMessage = $assessmentCount . ' Reminders sent for ' . $assessmentCount . ' Direct Assessments';
            $status = true;

        } catch (Throwable $e) {
            
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Direct Assessment Reminders'));

        return $status;
    }
}
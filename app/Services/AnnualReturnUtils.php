<?php

namespace App\Services;

use App\Models\AnnualReturn;
use App\Models\AnnualReturnSchedule;
use App\Models\AnnualReturnScheduleRecord;
use App\Models\AnnualReturnUpload;
use App\Models\Assessment;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\ReassessItem;
use App\Models\Reassessment;
use App\Models\ReassessmentComment;
use App\Models\Role;
use App\Models\Timeline;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

final class AnnualReturnUtils {

    private $monthlyIncome;
    private $annualGrossIncome;
    private $annualTaxPaid;
    private $months;

    public function __construct(AnnualReturnScheduleRecord $annualReturnScheduleRecord)
    {
        $this->monthlyIncome = $annualReturnScheduleRecord->monthlyIncome;  
        $this->annualGrossIncome = $annualReturnScheduleRecord->annualGrossIncome; 
        $this->annualTaxPaid = $annualReturnScheduleRecord->annualTaxPaid; 
        $this->months = $annualReturnScheduleRecord->months; 
    }

    public static function updateAnnualReturnRecord(AnnualReturnUpload $annualReturnUpload) {

        try {

            $schedule = null;

            $scheduleRecord = AnnualReturnScheduleRecord::where([
                'taxpayer_id', $annualReturnUpload->taxpayer_id,
                'business_id' => $annualReturnUpload->business_id
                ])
                ->first();

            if($scheduleRecord) {
                $schedule = AnnualReturnSchedule::where([
                    'id' => $scheduleRecord->annual_return_schedule_id, 
                    'corporate_id' => $annualReturnUpload->corporate_id,
                    'annual_return_assessment_status' => 0,
                ])->first();
            } else {

                $schedule = AnnualReturnSchedule::where([
                    'corporate_id' => $annualReturnUpload->corporate_id,
                    'annual_return_assessment_status' => 0,
                ])->first();
            }

            if($schedule) {

                $data = [
                    'monthly_income' => $annualReturnUpload->monthly_income,
                    'annual_gross_income' => $annualReturnUpload->annual_gross_income,
                    'annual_tax_paid' => $annualReturnUpload->annual_tax_paid,
                    'months' => $annualReturnUpload->months,

                    'surname' => $annualReturnUpload->surname,
                    'first_name' => $annualReturnUpload->first_name,
                    'middle_name' => $annualReturnUpload->middle_name,
                    'designation' => $annualReturnUpload->designation,
                    'nationality' => $annualReturnUpload->nationality,
                ];
                
                if($scheduleRecord) {
                    $scheduleRecord->update($data);

                    return true;
                } else {

                    $employee = Employee::where('taxpayer_id', $annualReturnUpload->taxpayer_id)->first();

                    if($employee) {
                        

                        $data['employee_id'] = $employee->id;
                        $data['taxpayer_id'] = $annualReturnUpload->taxpayer_id;
                        $data['annual_return_schedule_id'] = $schedule->id;

                        $scheduleRecord = AnnualReturnScheduleRecord::create($data);

                        return true;
                    }
                }
            }

            return false;

        } catch(Throwable $e) {
            
            return false;
        }
    }

    public static function autoGenerateReassessment(int $annualReturnId, string $message = null) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // eliminate too many if-else
        $shouldReturn = false;

        $user = AuthUitls::getUserByRole('system');
        if(!$user) {
            $shouldReturn = true;
            $responseMessage = 'User with system role not found.';
        }
        
        // get annualReturns that has no verdict yet
        $annualReturn = AnnualReturn::where([
            ['id', '=', $annualReturnId],
        ])->first();

        if(!$annualReturn) {
            $shouldReturn = true;
            $responseMessage = 'No such annual return';
        }

        if($annualReturn->revenue_board_approval_status !== 0) {
            $shouldReturn = true;
            $responseMessage = 'Verdict already passed for the selected annual return.';
        }

        if($annualReturn) {
            $existingReassessment = Reassessment::where('annual_return_assessment_id', $annualReturn->id)->first();
            if($existingReassessment) {
                $shouldReturn = true;
                $responseMessage = 'Reassessment already exist for the selected annual return.';
            }
        }

        if($shouldReturn) {
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto generate reasssessment'));
        
            return [
                'status' => $status,
                'message' => $responseMessage,
                'data' => $responseData,
                'error' => $error,
            ];
        }

        

        //////////////////////////////////////////////////////////////

        $startOfThatYear = $annualReturn->due_date->startOfYear();
        $endOfThatYear = $annualReturn->due_date->endOfYear();
        $endOfLastYear = now()->subYear()->endOfYear();
     
        $corporate = Corporate::find($annualReturn->corporate_id);

        // get total amount due for monthly assessments for the year
        $montlyAssessmentAmountDue = DB::table('monthly_assessments')
                            ->where('monthly_assessments.corporate_id', $corporate->id)
                            ->whereDate('due_date', '>=', $startOfThatYear)
                            ->whereDate('due_date', '<=', $endOfThatYear)
                            // ->whereDate('due_date', '<=', $endOfLastYear)
                            ->sum('monthly_assessments.monthly_tax_due');
        
        // get total PAYE payments for the year
        $assessmentIds = Assessment::where([
            ['corporate_id', '=', $corporate->id],
            ['due_date', '>=', $startOfThatYear],
            ['due_date', '<=', $endOfThatYear]
        ])
        ->pluck('id')
        ->toArray();
        $totalPayment = DB::table('invoices')
                            ->leftJoin('monthly_assessments', 'monthly_assessments.id', 'invoices.assessment_id')
                            ->where('invoices.corporate_id', $corporate->id)
                            ->whereIn('invoices.assessment_id', $assessmentIds)
                            ->whereNotNull('invoices.assessment_id')
                            ->sum('invoices.amount_paid');

        // compare PAYE assessments to PAYE payments
        if($totalPayment >= $montlyAssessmentAmountDue) {
            $responseMessage = 'Total amount paid NOT less than total amount due.';
             return [
                'status' => $status,
                'message' => $responseMessage,
                'data' => $responseData,
                'error' => $error,
            ];
        }

        // issue reassessment if any outstandings
        $issueReassessment = AnnualReturnUtils::issueReassessment(
            $annualReturn,
            [
                [
                    'item_description' => 'Incomplete payment for the tax year.',
                    'amount' => $montlyAssessmentAmountDue - $totalPayment,
                ],
            ],
            ($message && strlen(trim($message)) > 0) ? $message : 'Reassessment issued'
        );

        $reassessment = $issueReassessment['data'];
    
        $responseData = $reassessment;
        $error = $issueReassessment['error'];

        $status = $issueReassessment['status']; // ***

        $responseMessage = $issueReassessment['message'];

        if($issueReassessment['status']) {
            $sendEmail = EmailUtils::sendEmail(
                config('mail.from.address'),
                $corporate->email,
                'reassessment',
                [
                    'name' => $corporate->company_name,
                    'due_date' => Carbon::parse($annualReturn->due_date)->format('Y'),
                    'link_login' => config('const.appHomeUrl'),
                    'image_1' => 'images/email/logo.jpg',
                    'image_2' => 'images/email/banner.jpg',
                    'image_3' => 'images/email/visit-portal.png'
                ]
            );

            if($sendEmail['status']) {
                $responseMessage .= ' Email notification sent.';
            } else {
                $responseMessage = ' Failed to send email notification';
            }
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Auto generate reasssessment'));

        return [
            'status' => $status,
            'message' => $responseMessage,
            'data' => $responseData,
            'error' => $error,
        ];
    }

    public static function issueReassessment(AnnualReturn $annualReturn, array $reassessedItems, string $msg): array {

        $status = false;
        $responseMessage = '';
        $error = null;
        $responseData = null;

        $user = AuthUitls::getUserByRole('system');
        if(!$user) {
            $responseMessage = 'User with system role not found.';
            return [
                'status' => $status,
                'message' => $responseMessage,
                'data' => $responseData,
                'error' => $error,
            ];
        }

        // get the corporate
        $corporate = Corporate::find($annualReturn->corporate_id);
        if(!$corporate) {
            $responseMessage = 'Corporate with id ' . $annualReturn->corporate_id . ' not found.';

            return [
                'status' => $status,
                'message' => $responseMessage,
                'data' => $responseData,
                'error' => $error,
            ];
        }

        try {

            // create reassessment
            $reassessment = Reassessment::create( [
                'corporate_id' => $annualReturn->corporate_id,
                'message' => $msg,
                'annual_return_assessment_id' => $annualReturn->id,
                'user_id' => $user->id,
                'issued' => true,
                "business_id" => $annualReturn->business_id,
                
            ]);

            // save reassessed items
            $reassessedItemsAmount = 0;
            foreach ($reassessedItems as $item) {
                $amount = $item['amount'];
                ReassessItem::create([
                    'item_description' => $item['item_description'],
                    'amount' => $amount,
                    'reassessment_id' => $reassessment->id,
                ]);

                $reassessedItemsAmount += $amount;
            }

            // $reassessedItemsAmount = ReassessItem::where('reassessment_id', $reassessment->id)->sum('amount');

            // update reassessment amount due
            $reassessment->amount = $reassessedItemsAmount;
            $reassessment->save();
                    
            $annualReturn->revenue_board_approval_status = 2;
            $annualReturn->save();

            $responseMessage = 'Reassessment issued.';
            $status = true;
            $responseData = $reassessment;

            // save this action to timeline
            Timeline::create([
                'title' => $user->name . ' issued reassessment',
                'user_id' => $user->id,
                'corporate_id' => $corporate->id,
                'tax_office_id' => $user->tax_office_id,

                'role_id' => auth()->user()->role_id,
                'application_id' => auth()->user()->application_id,
            ]);
        } catch(Throwable $e) {
            $error = $e->getMessage();
            throw $e;
        }

        return [
            'status' => $status,
            'message' => $responseMessage,
            'data' => $responseData,
            'error' => $error,
        ];
    }

    public static function createOrUpdateAnnualRecords($annualReturnUpload){
        $scheduleRecord = null;
        $scheduleRecord = AnnualReturnScheduleRecord::where('taxpayer_id', $annualReturnUpload->taxpayer_id)->first();
        $employee = Employee::where('taxpayer_id', $annualReturnUpload->taxpayer_id)->first();

        $data = [
            'monthly_income' => $annualReturnUpload->monthly_income,
            'annual_gross_income' => $annualReturnUpload->annual_gross_income,
            'annual_tax_paid' => $annualReturnUpload->annual_tax_paid,
            'months' => $annualReturnUpload->months,

            'surname' => $annualReturnUpload->surname,
            'first_name' => $annualReturnUpload->first_name,
            'middle_name' => $annualReturnUpload->middle_name,
            'designation' => $annualReturnUpload->designation,
            'nationality' => $annualReturnUpload->nationality,
            'employee_id' => $employee->id,
            'taxpayer_id' => $annualReturnUpload->taxpayer_id,
            // 'annual_return_schedule_id' => 1
        ];
                    
        if($scheduleRecord) {
            $scheduleRecord->update($data);
        } else {

            $scheduleRecord = AnnualReturnScheduleRecord::create($data);
        }
    }
}
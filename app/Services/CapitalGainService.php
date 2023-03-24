<?php

namespace App\Services;

use App\Http\Requests\GenerateCapitalGainAsessmentRequest;
use App\Models\CapitalGainAssessment;
use App\Models\CapitalGainAssessmentAppeal;
use App\Models\CapitalGainAssessmentAppealComment;
use App\Models\CapitalGainAssessmentUpdate;
use App\Models\CapitalGainTaxCalculation;
use App\Models\Corporate;
use App\Models\FileUploadAppeal;
use App\Models\Individual;
use App\Models\InviteAppeal;
use App\Models\Invoice;
use App\Models\TaxpayerType;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class CapitalGainService{
    public function getCapitalGainDependencies(Request $request)
    {
        $responseData = null;
        $responseMessage='';
        $error=null;
        $status=false;
        try{
         $taxpayerType = TaxpayerType::all(['id','name']);
         $taxPercentage = CapitalGainTaxCalculation::first();
         if($taxpayerType) {
            $responseMessage = "Taxpayer Type found";
            $taxpayerType->tax_percentage = $taxPercentage;
            $status= true;
         }else{
             $responseMessage= "No taxpayer type was found";
         }
         $responseData = ["taxpayer_type"=>$taxpayerType,"tax_percentage"=>$taxPercentage];
        }catch(Throwable $ex){
            DB::rollback();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }


        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'CapitalGainAssessmentCOntroller#getCapitalGainDepencies'));
        return $res;
    }
    public function generateCapitalGainAssessment(GenerateCapitalGainAsessmentRequest $request)
    {
        // I am using stampduty service object here because this module is almost similar that module and it will not make sense to start redifining those helper methods that were used there
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;
        $assessment = null;
        $generatedFrom = null;
        $createdByAppID = null;
        $taxpayer = null;
        $taxpayerType = null;
        $taxPercentage = CapitalGainTaxCalculation::first();
        $user = User::find(auth()->id());
        $createdByAppID = $user->application_id;
        if ($user->actingForCorporate()) {
            $request->merge(['taxpayer_type' => CapitalGainAssessment::CORPORATETAXPAYER]);
            $request->merge(['taxpayer_id' => $user->corporate_id]);
            $generatedFrom = CapitalGainAssessment::SELFPORTAL;
            $taxpayer = Corporate::find($request->taxpayer_id);
        } elseif ($user->actingForIndividual()) {
            $request->merge(['taxpayer_type'=>CapitalGainAssessment::INDIVIDUALTAXPAYER]);
            $request->merge(['taxpayer_id' => $user->individual_id]);
            $generatedFrom = CapitalGainAssessment::SELFPORTAL;
            $taxpayer = Individual::find($request->taxpayer_id);
            
        } elseif($user->actingForRevenue()) {
            $generatedFrom = CapitalGainAssessment::ADMINPORTAL;
            $taxpayer = StampdutyService::getTaxpayerInformation($request->taxpayer_type, $request->taxpayer_id);
        }
        try {

            $taxpayerType = $request->taxpayer_type;
            if ($taxpayerType != CapitalGainAssessment::INDIVIDUALTAXPAYER && $taxpayerType != CapitalGainAssessment::CORPORATETAXPAYER) {
                $responseMessage = "The supplied taxpayer type is not valid. It must either be CORPORATE or INDIVIDUAL";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'StampdutyAssessmentController#generateAssessment'));
                return $res;
            }
            //    check if a taxpayer was found before proceeding to avoid null error

            if (!$taxpayer) {
                $responseMessage = "This taxpayer id $request->taxpayer_id was not found in our system ";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'StampdutyAssessmentController#generateAssessment'));
                return $res;
            }
            // If we get here, it means all validation check have passed

            // Now check for the taxpayer type to ascertain the taxpayer id to insert in the taxpayer_id column
            if ($taxpayerType == CapitalGainAssessment::CORPORATETAXPAYER) {
                $taxpayerType = TaxpayerType::where(['name' => CapitalGainAssessment::CORPORATETAXPAYER])->first();
                $request->merge(['taxpayer_type_id' => $taxpayerType->id]);
            } elseif ($taxpayerType == CapitalGainAssessment::INDIVIDUALTAXPAYER) {
                $taxpayerType = TaxpayerType::where(['name' => CapitalGainAssessment::INDIVIDUALTAXPAYER])->first();
                $request->merge(['taxpayer_type_id' => $taxpayerType->id]);
            }
            DB::beginTransaction();

            if($taxpayer){
             $capital_gain_id = TokenGenerator::makeCapitalGain();
             $taxBaseAmount = $request->tax_base_amount;
             $taxAmount = $taxBaseAmount*( $taxPercentage->tax_percentage /CapitalGainAssessment::DIVISOR); //taking 10% of the total transaction amount
             $amountPaid =0;
             $balance =  $taxAmount - $amountPaid;
             $data =
             [
                 'created_by_app_id'=>$createdByAppID,
                 'generated_from'=> $generatedFrom,
                 'transaction_amount' => $taxBaseAmount,
                 'amount_to_pay_as_tax' => $taxAmount,
                 'amount_paid' => $amountPaid,
                 'balance' => $balance,
                 'capital_gain_assessment_id' => $capital_gain_id,
                 'taxpayer_type_id' => $taxpayerType->id,
                 'taxpayer_primary_id' =>$taxpayer->id,
                 'taxpayer_id' => $taxpayer->taxpayer_id,
                 "tax_office_id" => $user->tax_office_id,
                 'date_generated' => now()->format('Y-m-d')
             ];
             $assessment = CapitalGainAssessment::create($data);
             if($assessment){
                 DB::commit();
                 $responseMessage = "Capital Gain Assessment Generated Successfully";
                 $status= true;
                 $responseData = $assessment;
                 $taxpayerIdPrefix = substr($taxpayer->taxpayer_id, 0, 3);
                $indCorpTaxPayer = null;
                if ($taxpayerIdPrefix == "IND") {
                    $indCorpTaxPayer = User::where('individual_id', $taxpayer->id)->first();
                } else {
                    $indCorpTaxPayer = User::where('corporate_id', $taxpayer->id)->first();
                }
                $invoice = Invoice::where('capital_gain_assessment_id', $assessment->id)->first();
                $assessmentSmsData = array(

                    'mobile_number' => $indCorpTaxPayer->phone,
                    'template_name' => 'assessment_notification',
                    'message_body_substitues' =>  [
                        'taxpayer_name' => $indCorpTaxPayer->name,
                        'taxpayer_id' => $taxpayer->taxpayer_id,
                        'income_stream_name' => 'Stamp duty Assessment',
                        'amount_due' => $assessment->amount_to_pay_as_tax,
                        'assessment_month_year' => $assessment->date_generated,
                        'invoice_no' => $invoice ? $invoice->invoice_number : "",
                        'due_date' => $assessment->date_generated,
                    ],
                );
                SmsUtils::dispatch($assessmentSmsData);
             }else{
                 $responseMessage = "Could not generate Assessment, please retry";
                 DB::rollBack();
             }
            }
        }catch(Throwable $ex){
            DB::rollback();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'CapitalGainAssessmentCOntroller#generateAssessment'));
        return $res;
        }

        public function getCapitalGainAssessmentLists(Request $request)
        {
            $responseData = null;
            $error = null;
            $status = false;
            $responseMessage = '';
            $stampduties = null;
            $individualQuerySurname = [];
            $individualQueryLastName = [];
            $corporateQuery = [];
            $query=[];
            $user = User::find(auth()->id());
            if ($user->actingForRevenue() && (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman'))) {
                $query[] = [['capital_gain_assessments.tax_office_id' => $user->tax_office_id]];
            } elseif ($user->actingForCorporate()) {
                $taxpayer = Corporate::find($user->corporate_id);
                $query[] = [['capital_gain_assessments.taxpayer_id' => $taxpayer->taxpayer_id]];
            } elseif ($user->actingForIndividual()) {
                $taxpayer = Individual::find($user->individual_id);
                $query[] = [['capital_gain_assessments.taxpayer_id' => $taxpayer->taxpayer_id]];
            }
            $assessmentColEqualsData = $request->validate([
                'taxpayer_id' => 'nullable|string',
                'created_by_app_id' => 'nullable|integer',
                'date_generated' => 'nullable|date|date_format:Y-m-d',
                'status' => 'nullable|integer',
                'payment_status' => "nullable|integer",
                'amount_to_pay_as_tax' => "nullable|numeric",
                'transaction_amount' => "nullable|numeric",
                'taxpayer_id' => 'nullable|string',
            ]);
    
            $taxpayerColLikeData = $request->validate([
                'taxpayer_name' => 'nullable|string', //company_name, first_name, surname
            ]);
    
            foreach ($assessmentColEqualsData as $safeTableCol => $userInput) {
                if ($userInput === null) continue;
                $query = array_merge($query, [
                    ['capital_gain_assessments.' . $safeTableCol, '=', $userInput]
                ]);
            }
    
            foreach ($taxpayerColLikeData as $safeTableCol => $userInput) {
    
                if ($userInput === null) continue;
    
                $individualQuerySurname = array_merge($individualQuerySurname, [
                    ['individuals.surname', 'LIKE', '%' . $userInput . '%',]
                ]);
                $individualQueryLastName = array_merge($individualQueryLastName, [
                    ['individuals.first_name', 'LIKE', '%' . $userInput . '%',]
                ]);
    
                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.company_name', 'LIKE', '%' . $userInput . '%',]
                ]);
            }
           
                try{
                $stampduties = DB::table('capital_gain_assessments')
                ->leftJoin('invoices', 'invoices.capital_gain_assessment_id', '=', 'capital_gain_assessments.id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'capital_gain_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'capital_gain_assessments.taxpayer_id')
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'capital_gain_assessments.id',
                    'capital_gain_assessments.created_by_app_id',
                    'capital_gain_assessments.generated_from',
                    DB::raw('Round(capital_gain_assessments.transaction_amount,2) as transaction_amount'),
                    DB::raw('Round(capital_gain_assessments.amount_paid,2) as amount_paid'),
                    DB::raw('Round(capital_gain_assessments.balance,2) as balance'),
                    'capital_gain_assessments.capital_gain_assessment_id',
                    // 'capital_gain_assessments.payment_status',
                    'capital_gain_assessments.status',
                    'capital_gain_assessments.taxpayer_id',
                    'capital_gain_assessments.taxpayer_primary_id',
                    'capital_gain_assessments.date_generated',
                    'capital_gain_assessments.amount_to_pay_as_tax as tax_amount',
                    'corporates.company_name as corporate_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'individuals.first_name as individual_first_name',
                    'individuals.surname as individual_surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    'invoices.id AS invoice_id',
                    'invoices.invoice_number',
                    DB::raw('Round(invoices.amount_due,2) as invoice_amount_due'),
                    DB::raw('Round(invoices.amount_paid,2) as invoice_amount_paid'),
                    'invoices.payment_status',
                )
                ->groupBy('capital_gain_assessments.capital_gain_assessment_id')
                ->orderBy('capital_gain_assessments.created_at', 'desc');
                if ($request->per_page) {
                    $stampduties = $stampduties->paginate((int)$request->per_page);
                } else {
                    $stampduties =  $stampduties->get();
                }
                if (count($stampduties) > 0) {
                    $responseMessage = "Stamp duties found";
                } else {
                    $responseMessage = "No record was found";
                }
                $status = true;
                $responseData = $stampduties;
            } catch (Throwable $ex) {
                DB::rollback();
                $responseMessage = 'Error has occured.';
                $error = LogUtils::errorLog($ex);
            }

            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'CapitalGainAssessmentController#getCapitalGainAssessmentLists'));
            return $res;
        }
        public function getCapitalGainAssessmentRecord(Request $request, $id)
        {
            $responseData = null;
            $responseMessage = '';
            $error = null;
            $status = true;
            $capitalGainAssessment = null;
            $user = User::find(auth()->id());
            if (!$user->hasRole('revenue_super_admin')) {
                $request->merge(['tax_office_id' => $user->tax_office_id]);
            }
    
            // query filter
            $query = [];
            $corporateTaxPayerQuery = [];
            $individualTaxPayerQuery = [];
    
            try {
                if (!$user->hasRole('revenue_super_admin')) {
                    $query[] = ['capital_gain_assessments.tax_office_id', '=', $request->tax_office_id];
                }
                $query[] = ['capital_gain_assessments.id', '=', $id];
    
                $capitalGainAssessment = DB::table('capital_gain_assessments')
                    ->leftJoin('invoices', 'invoices.capital_gain_assessment_id', '=', 'capital_gain_assessments.id')
                    ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'capital_gain_assessments.taxpayer_id')
                    ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'capital_gain_assessments.taxpayer_id')
    
                    ->where($query)
                    // ->where(['capital_gain_assessments.id'=>$id])
                    ->select(
                        'capital_gain_assessments.id',
                        'capital_gain_assessments.created_by_app_id',
                        'capital_gain_assessments.generated_from',
                        DB::raw('Round(capital_gain_assessments.transaction_amount,2) as transaction_amount'),
                        DB::raw('Round(capital_gain_assessments.amount_paid,2) as amount_paid'),
                        DB::raw('Round(capital_gain_assessments.balance,2) as balance'),
                        'capital_gain_assessments.capital_gain_assessment_id',
                        'capital_gain_assessments.payment_status',
                        'capital_gain_assessments.status',
                        'capital_gain_assessments.taxpayer_id',
                        'capital_gain_assessments.date_generated',
                        'capital_gain_assessments.date_generated',
                        'amount_to_pay_as_tax as tax_amount',
                        'invoices.id AS invoice_id',
                        'invoices.invoice_number',
                        'invoices.amount_due as invoice_amount_due',
                        'invoices.amount_paid as invoice_amount_paid',
                        'invoices.payment_status',
                    )->first();
    
                if ($capitalGainAssessment) {
                    $corporateTaxPayerQuery[] = ['corporates.taxpayer_id', '=', $capitalGainAssessment->taxpayer_id];
                    $individualTaxPayerQuery[] = ['individuals.taxpayer_id', '=', $capitalGainAssessment->taxpayer_id];
                    $corporateTaxPayer =  DB::table('corporates')
                        ->where($corporateTaxPayerQuery)
                        ->select(
                            'corporates.company_name as taxpayer_name',
                            'corporates.taxpayer_id',
                            'corporates.phone',
                            'corporates.contact_address',
                        )
                        ->first();
    
                    $individualTaxPayer =  DB::table('individuals')
                        ->where($individualTaxPayerQuery)
                        ->select(
                            'individuals.first_name as taxpayer_first_name',
                            'individuals.surname as taxpayer_surname',
                            'individuals.taxpayer_id',
                            'individuals.phone',
                            'individuals.home_address',
                        )->first();    
                }
    
                if ($capitalGainAssessment) {
                    $assessmentUpdate = CapitalGainAssessmentUpdate::where(['capital_gain_assessment_id' => $capitalGainAssessment->id])
                        ->get(['id', 'capital_gain_assessment_amount As revised_assessment', 'capital_gain_objection_amount As self_assessed_tax_due', 'capital_gain_objection_date AS date']);
                    $capitalGainAssessment->corporate = $corporateTaxPayer;
                    $capitalGainAssessment->individual = $individualTaxPayer;
                    $capitalGainAssessment->assessment_updates = $assessmentUpdate;
                    $capitalGainAssessment->invoice = Invoice::where([
                        "capital_gain_assessment_id" => $capitalGainAssessment->id
                    ])->first();
                    $responseData = $capitalGainAssessment; //assessment updates array will be aaded later
                    $status = true;
                    $responseMessage = "Assessment details found";
                } else {
                    $responseMessage = "No record was found";
                }
            } catch (Throwable $ex) {
                $responseMessage = 'Error has occured.';
                $error = LogUtils::errorLog($ex);
            }
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'StampdutyController#getTaxpayerDetailsForAdminPortal'));
            return $res;
        }

        public function forwardObjection(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $user = User::find(auth()->id());
        // merge the user's taxpayer ID if user is Individual taxpayer
        if (auth()->user()->role->reference_id === 8 && auth()->user()->individual) { // Assessment user
            $individual = Individual::find($user->individual_id);
            $request->merge([
                'taxpayer_id' => $individual->taxpayer_id,
            ]);
        }

        if ($user->actingForCorporate()) {
            $corporate = Corporate::find($user->corporate_id);
            $request->merge([
                'taxpayer_id' => $corporate->taxpayer_id,
            ]);
        }

        if (!$request->submitted) {
            $request->merge([
                'submitted' => false, // avoiding null issues for a boolean col
            ]);
        }

        $request->validate([
            'file_url' => 'nullable|array',
            'file_url.*' => 'url|max:255'
        ]);

        $rules = array(
            "capital_gain_assessment_id" => 'required|integer|exists:capital_gain_assessments,id',
            'taxpayer_id' => ['required', 'string'], //Individuals/corporates.
            'message_title' => 'required|string|max:255',
            'message' => 'required|string',
            'submitted' => 'nullable|boolean',
        );
        $attributes = array(
            'message_title' => 'Reason for Objection',
            'message' => 'Objection Description',
        );
    
        try{

            $data = Validator::make($request->all(), $rules, array(), $attributes)->validate();

            //Get StampDutyAssessment
            $assessment = CapitalGainAssessment::find($request->capital_gain_assessment_id);

            // get taxpayer.
            $taxpayerCollector = AssessmentUtils::getTaxpayer($request->taxpayer_id);



            // get the appeal, if exists
            if ($user->actingForIndividual()) {

                $appeal = CapitalGainAssessmentAppeal::where([
                    'capital_gain_assessment_id' => $request->capital_gain_assessment_id,
                    'taxpayer_primary_id' => auth()->user()->individual_id,
                ])->first();
            } else {
                $appeal = CapitalGainAssessmentAppeal::where([
                    'capital_gain_assessment_id' => $request->capital_gain_assessment_id,
                    'taxpayer_id' => $request->taxpayer_id,
                ])->first();
            }
           
        
            if ($request->taxpayer_id !== $assessment->taxpayer_id) {
                $responseMessage = 'The selected assessment does not belong to the taxpayer.';
            } elseif ($assessment->tax_office_id != auth()->user()->tax_office_id) { // paid?
                $responseMessage = 'The taxpayer does not belong to your tax office.';
            } elseif ($assessment && $assessment->payment_status == CapitalGainAssessment::PAID) { // paid?
                $responseMessage = 'This assessment has already been paid for.';
            } elseif ($appeal && $appeal->submitted) {
                $responseMessage = 'Objection already submitted for the selected assessment.';
            } else {
                $data['taxpayer_id'] = $taxpayerCollector->taxpayer_id;
                $data['taxpayer_primary_id'] = $taxpayerCollector->id;
                $data['user_id'] = auth()->id();
                $data['created_by_app_id'] = $user->application_id;
                $data['tax_office_id'] = $user->tax_office_id;

                $appeal = CapitalGainAssessmentAppeal::updateOrCreate(
                    [
                        'capital_gain_assessment_id' => $request->capital_gain_assessment_id,
                        // 'taxpayer_primary_id' => $taxpayerCollector->id,
                    ],
                    $data
                );

                /**
                 * File URLs saved corresponding to appeals
                 */
                // save comment
                if ($request->comment) {
                    CapitalGainAssessmentAppealComment::updateOrCreate(
                        ['capital_gain_assessment_appeals_id' => $appeal->id],
                        [
                            'comment' => $request->comment,
                            'capital_gain_assessment_appeals_id' => $appeal->id,
                            'taxpayer_id' => $taxpayerCollector->id,
                            'user_id' => $user->id,
                        ]
                    );
                }

                if ($request->has('file_url')) {
                    $file_urls = $request->file_url;
                    foreach ($file_urls as $file) {
                        $file_data['file_url'] = $file;
                        FileUploadAppeal::create(
                            [
                                'capital_gain_assessment_appeals_id' => $appeal->id,
                                'file_url' => $file,
                            ]
                        );
                    }
                }

                $assessment->status = 1; // appealed
                $assessment->save();

                $status = true;
                $responseMessage = 'Objection sent.';
                $responseData = $appeal;
            }
        }catch(Throwable $ex){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'CapitalGainAssessmentCOntroller|forwardObjection'));

        return $res;
    }

    public function inviteForMeeting(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $currentDateTime = Carbon::now();
        $newDateTime = Carbon::now()->addMonths(3);

        $invite_data = $request->validate([
            'invite_date' => 'required|date_format:Y-m-d|after:' . Carbon::parse($currentDateTime)->format('Y-m-d') . '|before_or_equal:' .  Carbon::parse($newDateTime)->format('Y-m-d'),
            'invite_time' => 'required|date_format:H:i',
            "id" => 'required|integer|exists:capital_gain_assessment_appeals,id',
            'comment' => 'nullable|string',
        ]);


        DB::beginTransaction();

        try {

            $CapitalGainAssessmentAppeal = CapitalGainAssessmentAppeal::find($request->id);
            $capitalGainAssessment = CapitalGainAssessment::where('id', '=', $CapitalGainAssessmentAppeal->capital_gain_assessment_id)->first();

            $invite = InviteAppeal::where('capital_gain_assessment_appeals_id', $request->id)->first();
            if (!$CapitalGainAssessmentAppeal || !$capitalGainAssessment) {
                $responseMessage = "No Capital Gain assessment or assessment appeal found";
            } elseif ($user->tax_office_id != $capitalGainAssessment->tax_office_id) {
                $responseMessage = 'It seems you selected a corporate that is not under your tax office.';
            } else if (!$user->hasRole('revenue_manager')) {
                $responseMessage = "Only Head of station or Revenue Manager has the authorization to this resource";
            }
            // Reassessment not found?
            elseif (!$capitalGainAssessment) {
                $responseMessage = 'Capital Gain assessment of interest not found for this corporate.';
            }
            // invite already exist
            elseif ($invite) {
                $responseMessage = 'It seems an invite already exists.';
            }
            // all checks passed...
            else {
                // save invite for appeal
                if ($request->invite_date && $request->invite_time) {
                    $invite_data['capital_gain_assessment_appeals_id'] = $request->id;
                    // return $invite_data;
                    $invite_data['comments'] = $request->comment;
                    $inviteAppeal = InviteAppeal::create($invite_data);
                    if ($inviteAppeal) {
                        CapitalGainAssessmentAppeal::where(['id' => $request->id])->update(['status' => CapitalGainAssessmentAppeal::INVITED_MEETING]);
                    }
                    $responseMessage = 'Meeting invite sent successfully.';
                    $responseData = $inviteAppeal;
                    $status = true;
                }

                DB::commit();

                $taxpayerInformation = StampdutyService::getTaxpayerToEmail($capitalGainAssessment);

                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $taxpayerInformation['email'],
                    'invite_appeal',
                    [
                        'name' => $taxpayerInformation['name'],
                        'invite_date' => $inviteAppeal->invite_date,
                        'invite_time' => $inviteAppeal->invite_time,
                        'link_login' => config('const.appHomeUrl'),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send notification email.';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Email notification sent.';
                }
            }
            TimelineService::createTimeLineActivities("Capital Gain Assessment Appeal Meeting Invitation");
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for capital gain'));

        return response()->json($res);
    }
    public function approve(Request $request)
    {
        $capitalGainAssessmentAppeal = null;
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $taxPercentage = CapitalGainTaxCalculation::first();
        $user = User::find(auth()->id());
        $currentDateTime = Carbon::now();
        $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');
        $currentTime = Carbon::parse($currentDateTime)->format('H:i');

        // validate input
        $request->validate([
            'admin_message' => 'nullable|string',
            "id" => 'required|integer|exists:capital_gain_assessment_appeals,id',
            "taxpayer_id" => 'required|string',
            'approved' => 'required|boolean',
            "input_new_tax_amount" => Rule::requiredIf($request->approved == true),
            "tax_amount_due" => [Rule::requiredIf($request->input_new_tax_amount == true), 'numeric']
        ]);
        if ($request->approved == true) {
            $verdict = 'Accepted';
        } else {
            $verdict = 'Rejected';
        }
        DB::beginTransaction();

        try {
            $capitalGainAssessmentAppeal = CapitalGainAssessmentAppeal::find($request->id);
            if (!$capitalGainAssessmentAppeal) {
                $responseMessage = "No record was found for your request";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Capital gain Assessment Objection Approval'));
                return response()->json($res);
            }
            $capitalgainAssessment = CapitalGainAssessment::where(['id' => $capitalGainAssessmentAppeal->capital_gain_assessment_id])->first();
            $inviteAppeal = InviteAppeal::where(['capital_gain_assessment_appeals_id' => $capitalGainAssessmentAppeal->id])->first();
            $stampdutyTaxCollector = AssessmentUtils::getTaxpayer($capitalGainAssessmentAppeal->taxpayer_id);
            $formatedDate  = Carbon::createFromFormat('Y-m-d', $inviteAppeal->invite_date);
            $date = $formatedDate->format('d \of  F Y');

            if ($inviteAppeal && $currentDate < $inviteAppeal->invite_date) {
                $responseMessage = "This objection ivite date must get to $date date before  approval can be done ";
            }
            // elseif (!$user->hasRole('revenue_manager')) {
            //     $responseMessage = "You are not authorize to perform this action";
            // }
            elseif ($user->tax_office_id != $stampdutyTaxCollector->tax_office_id) {
                $responseMessage = 'It seems you selected a corporated that is not under your tax office.';
            }
            // Reassessment not found?
            elseif (!$capitalgainAssessment) {
                $responseMessage = 'Reassessment of interest not found for this corporate.';
            } elseif ($capitalgainAssessment->payment_status == CapitalGainAssessment::PAID) {
                $responseMessage = "This assessment has been paid for";
            } elseif ($capitalgainAssessment->taxpayer_id != $request->taxpayer_id) {
                $responseMessage = 'The selected reassessment does not belong to the selected corporate.';
            }
            // if Objection approved, no further action
            elseif ($capitalGainAssessmentAppeal->status == CapitalGainAssessmentAppeal::APPROVED) {
                $responseMessage = 'This Objection is already approved.';
            } elseif ($capitalGainAssessmentAppeal->status == CapitalGainAssessmentAppeal::REJECTED) {
                $responseMessage = 'This Objection is already rejected.';
            } elseif ($capitalGainAssessmentAppeal->status == CapitalGainAssessmentAppeal::DEFAULT) {
                $responseMessage = "There must be an invite for meeting before approval ";
            }
            // all checks passed...
            else {

                if ($request->approved == false) {
                    $capitalGainAssessmentAppeal->status = CapitalGainAssessmentAppeal::REJECTED;
                } else {
                    $capitalGainAssessmentAppeal->status = CapitalGainAssessmentAppeal::APPROVED;
                    if ($request->input_new_tax_amount == true) {
                        $capitalGainAssessmentUpdate = $capitalgainAssessment->toArray();
                        $capitalGainAssessmentUpdate['capital_gain_objection_amount'] = $capitalgainAssessment->amount_to_pay_as_tax;
                        $capitalGainAssessmentUpdate['capital_gain_assessment_amount'] = $request->tax_amount_due ;
                        $capitalGainAssessmentUpdate['capital_gain_assessment_id'] = $capitalgainAssessment->id ;
                        $capitalGainAssessmentUpdate['taxpayer_id'] = $request->taxpayer_id;
                        $capitalGainAssessmentUpdate['capital_gain_objection_date'] = now()->format('Y-m-d');
                        
                        self::createAssessmentUpdate($capitalGainAssessmentUpdate);
                       
                        // Update the assessment table with this new record
                        $taxAmountDue = $request->tax_amount_due * ($taxPercentage->tax_percentage / CapitalGainAssessment::DIVISOR);
                        $capitalgainAssessment->amount_to_pay_as_tax = $taxAmountDue; //the percentage taken from the inputed amount
                        $capitalgainAssessment->balance = $taxAmountDue - $capitalgainAssessment->amount_paid;
                        // return $capitalgainAssessmentAppeal;
                        $capitalgainAssessment->update($capitalgainAssessment->toArray());
                    }
                    $capitalGainAssessmentAppeal->admin_message = $request->admin_message;
                    //  $capitalGainAssessmentAppeal->comments;
                    $responseData = $capitalGainAssessmentAppeal;
                }

                $capitalGainAssessmentAppeal->submitted = CapitalGainAssessmentAppeal::SUBMITTED;
                $capitalGainAssessmentAppeal->save();
                $responseMessage = "Capital Gain Assessment Appeal $verdict successfully.";
                $status = true;
                // save comment
                if ($request->comment) {
                    CapitalGainAssessmentAppealComment::create([
                        'comment' => $request->comment,
                        'capital_gain_assessment_appeals_id' => $capitalGainAssessmentAppeal->id,
                        'taxpayer_id' => $request->taxpayer_id,
                        'user_id' => $user->id,
                    ]);
                }

                DB::commit();
                $taxpayerInfo = StampdutyService::getTaxpayerToEmail($capitalGainAssessmentAppeal);
                // notify of assessment via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $taxpayerInfo['email'],
                    'appeal_verdict',
                    [
                        'name' => $taxpayerInfo['name'],
                        // 'name' => $stampdutyTaxCollector->company_name,
                        'verdict' => $verdict,
                        'comment' => $request->admin_message,
                        'due_date' => Carbon::parse($capitalgainAssessment->date_generated)->format('F Y'),
                        'link_login' => config('const.appHomeUrl'),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send notification email.';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Email notification sent.';
                }
            }
            TimelineService::createTimeLineActivities("Capital Gain Assessment Appeal Approval");
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Capital Gain Assessment Objection'));

        return response()->json($res);
    }

    public static function createAssessmentUpdate(array $data)
    {
        return CapitalGainAssessmentUpdate::create(
            [
                'taxpayer_id' => $data['taxpayer_id'],
                'capital_gain_assessment_id' => $data['capital_gain_assessment_id'],
                'capital_gain_objection_date' => $data['capital_gain_objection_date'],
                'capital_gain_assessment_amount' => $data['capital_gain_assessment_amount'],
                'capital_gain_objection_amount' => $data['capital_gain_objection_amount'],
                'tax_office_id' => $data['tax_office_id'],
                'created_by_app_id' => $data['created_by_app_id'],
            ]
        );
    }

    public function assessmentAppealsList(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // merge the user's individual id if user is Individual taxpayer
        if ($user->hasRole('revenue_super_admin') || $user->hasRole('executive_chairman')) {
        } else {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if ($user->actingForCorporate()) {
            $request->merge(['taxpayer_primary_id' => $user->corporate_id]);
        }

        if ($user->actingForIndividual()) {
            $request->merge(['taxpayer_primary_id' => $user->individual_id]);
        }

        $request->validate([
            'per_page' => 'nullable|integer',
        ]);

        // for filtering the queries
        $colEqualsData = $request->validate([
            'status' => 'nullable|integer',
            'taxpayer_id' => 'nullable|string',
            'created_by_app_id' => 'nullable|integer',
        ]);

        $collectorColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer',
        ]);

        $collectorColLike = $request->validate([
            'generated_from' => 'nullable|string',
        ]);


        $taxpayerColLikeData = $request->validate([
            'taxpayer_name' => 'nullable|string', //company_name, first_name, surname
        ]);

        try {
            $query = [];
            $individualQuerySurname = [];
            $individualQueryLastName = [];
            $corporateQuery = [];

            if ($user->actingForCorporate() || $user->actingForIndividual()) {
                $query = [
                    ['capital_gain_assessment_appeals.taxpayer_primary_id', '=', $request->taxpayer_primary_id]
                ];
            }


            // set query filters
            foreach ($colEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['capital_gain_assessment_appeals.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColEquals as $safeTableCol => $userInput) {

                if ($userInput === null) continue;
                //Revisit
                $query = array_merge($query, [
                    ['capital_gain_assessment_appeals.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColLike as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['capital_gain_assessment_appeals.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }


            foreach ($taxpayerColLikeData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $individualQuerySurname = array_merge($individualQuerySurname, [
                    ['individuals.surname', 'LIKE', '%' . $userInput . '%',]
                ]);
                $individualQueryLastName = array_merge($individualQueryLastName, [
                    ['individuals.first_name', 'LIKE', '%' . $userInput . '%',]
                ]);

                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.company_name', 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            // return response()->json($query);


            // Get the data
            $assessments = DB::table('capital_gain_assessment_appeals')
                ->leftJoin('capital_gain_assessments', 'capital_gain_assessments.id', '=', 'capital_gain_assessment_appeals.capital_gain_assessment_id')
                // ->leftJoin('invoices', 'capital_gain_assessments.id', '=', 'invoices.direct_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'capital_gain_assessment_appeals.user_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'capital_gain_assessment_appeals.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'capital_gain_assessment_appeals.taxpayer_id')
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'capital_gain_assessment_appeals.*',
                    'capital_gain_assessments.payment_status',
                    'users.application_id',

                    'corporates.company_name as corporate_collector_name',

                    'individuals.first_name',
                    'individuals.surname',
                    'capital_gain_assessments.amount_to_pay_as_tax'
                )
                ->orderBy('capital_gain_assessment_appeals.created_at', 'desc');

            if ($request->per_page) {
                $assessments = $assessments->paginate((int)$request->per_page);
                $responseData = $assessments;
            } else {
                $assessments = $assessments->get();
                $responseData = [];
                $responseData['data'] = $assessments;
            }

            if ($assessments && $assessments->count() > 0) {
                $responseMessage = 'Appeals found.';
                $status = true;
            } else {
                $responseMessage = 'No appeals found.';
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Capital Gain Assessments Appeals'));

        return response()->json($res);
    }
    public function assessmentAppealDetails(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';


        $user = User::find(auth()->id());
        if (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')){
            $request->merge(['tax_office_id' => $user->tax_office_id]);
        }


        // query filter
        $query = [];

        try {

            $query[] = ['capital_gain_assessment_appeals.id', '=', $id];


            $capitalGainAssessmentAppeal = CapitalGainAssessmentAppeal::find($id);
            // return $stampdutyAssessmentAppeal;

            $assessmentAppeal = DB::table('capital_gain_assessment_appeals')
                ->leftJoin('capital_gain_assessments', 'capital_gain_assessments.id', '=', 'capital_gain_assessment_appeals.capital_gain_assessment_id')
                // ->leftJoin('invoices', 'capital_gain_assessments.id', '=', 'invoices.direct_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'capital_gain_assessment_appeals.user_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'capital_gain_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'capital_gain_assessments.taxpayer_id')
                ->groupBy('capital_gain_assessments.capital_gain_assessment_id')
                ->where($query)
                ->select(
                    'capital_gain_assessment_appeals.*',
                    'capital_gain_assessments.payment_status',
                    'users.application_id',
                    'corporates.company_name as corporate_collector_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'individuals.first_name',
                    'individuals.surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    'capital_gain_assessments.amount_to_pay_as_tax'
                )
                ->first();
            // return $assessmentAppeal;
            $fileUploadAppeals = null;
            $inviteAppeal = [];
            $appealComments = [];
            $invite_validity = 0;

            if ($capitalGainAssessmentAppeal) {
                $fileUploadAppeals = DB::table('file_upload_appeals')
                    ->where('capital_gain_assessment_appeals_id', $capitalGainAssessmentAppeal->id)
                    ->select(
                        'id',
                        'file_url',
                    )
                    ->get();
                $invite  = InviteAppeal::where(['capital_gain_assessment_appeals_id' => $capitalGainAssessmentAppeal->id])->first();

                $currentDateTime = Carbon::now();
                $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');
                $currentTime = Carbon::parse($currentDateTime)->format('H:i');
                $assessmentAppeal->files = $fileUploadAppeals;



                if ($assessmentAppeal->status == CapitalGainAssessmentAppeal::DEFAULT) {
                    $invite_validity = 0;
                } elseif ($assessmentAppeal->status == CapitalGainAssessmentAppeal::APPROVED || $assessmentAppeal->status == CapitalGainAssessmentAppeal::REJECTED) { //this objection has either been accepted or rejected
                    $invite_validity = 1;
                } elseif ($assessmentAppeal->status  == CapitalGainAssessmentAppeal::INVITED_MEETING && $invite) { //has been invited for a meeting but check to see if the meeting date is passed to enable the objection approval button
                    $inviteDate = $invite->invite_date;
                    $inviteTime = Carbon::parse($invite->invite_time)->format('H:i');
                    if ($currentDate >= $inviteDate) {
                        $invite_validity = 1;
                    }
                }

                $assessmentAppeal->invite_validity = $invite_validity;
                $Comments  = CapitalGainAssessmentAppealComment::where(['capital_gain_assessment_appeals_id' => $capitalGainAssessmentAppeal->id])->first();
                if ($invite) {
                    $inviteAppeal[] = $invite;
                    // $assessmentAppeal->invites = $inviteAppeal;
                } else {
                    $inviteAppeal = [];
                }
                if ($Comments) {
                    $appealComments[] = $Comments;
                } else {
                    $appealComments = [];
                }
                $assessmentAppeal->invites = $inviteAppeal;
                $assessmentAppeal->comments = $appealComments;
                $responseData = $assessmentAppeal;
                $responseMessage = 'Capital Gain Assessment Appeal found';
            } else {
                $responseMessage = 'Capital Gain Assessment Appeal not found';
            }
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'CapitalGainAssessmentController#assessmentAppealDetails'));

        return response()->json($res);
    }

}
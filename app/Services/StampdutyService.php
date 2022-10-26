<?php

namespace App\Services;

use App\Http\Requests\GenerateStampdutyAssessmentRequest;
use App\Models\Corporate;
use App\Models\Individual;
use App\Models\StampDutyAssessment;
use App\Models\StampdutyAssessmentAppeal;
use App\Models\StampDutyAssessmentRecord;
use App\Models\StampDutyInstrumentType;
use App\Models\StampdutyAssessmentAppealComment;
use App\Models\FileUploadAppeal;
use App\Models\InviteAppeal;
use App\Models\Invoice;
use App\Models\StampDutyAssessmentUpdate;
use App\Models\TaxpayerType;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Rules\ExistInIndOrCmp;
use Carbon\Carbon;
use Throwable;

class StampdutyService
{
    private const NONCHARGEABLE = "Non Chargeable";
    private const FIXED = "Fixed";
    private const VARIABLE = "Variable";
    public function getStamdutyDependencies(Request $request)
    {
        $responseMessage = '';
        $responseData = null;
        $error = null;
        $status = false;
        $dependencies = null;
        try {
            $dependencies = StampDutyInstrumentType::all(['id', 'instrument_type', 'rate_type', 'rate', 'extra_copy_rate']);
            if ($dependencies) {
                $responseMessage = "Dpendemcies found";
            } else $responseMessage = "No dependency found";
            $status = true;
            $responseData = [
                "taxpayer_type" => [StampDutyAssessment::CORPORATETAXPAYER, StampDutyAssessment::INDIVIDUALTAXPAYER],
                "instrument_types" => $dependencies
            ];
        } catch (Throwable $ex) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }


        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'StampdutyController#getStamdutyDependencies'));
        return $res;
    }

    public function generateAssessment(GenerateStampdutyAssessmentRequest $request)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;
        $assessment = null;
        $generatedFrom = null;
        $createdByAppID = null;
        $taxpayer = null;
        $taxpayerType = null;
        $user = User::find(auth()->id());
        $createdByAppID = $user->application_id;
        $assessmentRecords = [];

        if ($user->actingForCorporate()) {
            $request->merge(['taxpayer_type' => StampDutyAssessment::CORPORATETAXPAYER]);
            $request->merge(['taxpayer_id' => $user->corporate_id]);
            $generatedFrom = StampDutyAssessment::SELFPORTAL;
            $taxpayer = Corporate::find($request->taxpayer_id);
        } elseif ($user->actingForIndividual()) {
            $request->merge(['taxpayer_type'=>StampDutyAssessment::INDIVIDUALTAXPAYER]);
            $request->merge(['taxpayer_id' => $user->individual_id]);
            $generatedFrom = StampDutyAssessment::SELFPORTAL;
            $taxpayer = Individual::find($request->taxpayer_id);
            
        } elseif($user->actingForRevenue()) {
            $request->validate(
                [
                    'taxpayer_type' => ['required', Rule::in(self::taxpayerType())],
                    'taxpayer_id' => ['required', 'string'],
                ],
            );
            $generatedFrom = StampDutyAssessment::ADMINPORTAL;
            $taxpayer = self::getTaxpayerInformation($request->taxpayer_type, $request->taxpayer_id);
        }


        try {
            $taxpayerType = $request->taxpayer_type;
            if ($taxpayerType != StampDutyAssessment::INDIVIDUALTAXPAYER && $taxpayerType != StampDutyAssessment::CORPORATETAXPAYER) {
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
            if ($taxpayerType == StampDutyAssessment::CORPORATETAXPAYER) {
                $taxpayerType = TaxpayerType::where(['name' => StampDutyAssessment::CORPORATETAXPAYER])->first();
                $request->merge(['taxpayer_type_id' => $taxpayerType->id]);
            } elseif ($taxpayerType == StampDutyAssessment::INDIVIDUALTAXPAYER) {
                $taxpayerType = TaxpayerType::where(['name' => StampDutyAssessment::INDIVIDUALTAXPAYER])->first();
                $request->merge(['taxpayer_type_id' => $taxpayerType->id]);
            }

            //    Check if there is a taxpayer found
            DB::beginTransaction();
            $instrumentType = null;
            $extraCopiesAmount = 0; //sumation of the extra copies amount 
            $instrumentCount = 0; //total amount of instrument sent. Minimum is 1
            $taxAmount = 0;//Amount to pay as tax
            $data_combination = []; //just a combination of all the data for reference purpose
            $amountAssessedArray = [];//a collection of all the assessed amount
            $extraCopies = []; //arrays of extra copies sent per an instrument id
            $instrumentIdArrays = []; //Arrays of instrument ids sent from the front end
            $transactionAmount = 0;//All the transactions sumed up together will make up this

            if ($taxpayer) { //if  taxpayer exists which must be, do all the calculation her
                $stampdutyAssessmentID = TokenGenerator::makeStampduty(); //this id will be unique to the stamp duty assessment table and will be used to group assessment records table
                foreach ($request->assessment_array as $assessments) {
                    $instrumentType = StampDutyInstrumentType::find($assessments['instrument_id']);
                    $instrumentIdArrays[] = $assessments['instrument_id'];
                    $assessmentRecordsData = [  
                        'stamp_duty_instrument_type_id' => $instrumentType->id,
                        'stamp_duty_assessment_id' => $stampdutyAssessmentID,
                        'extra_copies' => $assessments['extra_copies'],
                    ];

                    $data_combination[] = 
                        [
                            "instrument_id" => $instrumentType->id, 'copies' => $assessments['extra_copies'], 
                            'amount' => $assessments['amount'] 
                        ];

                    $extraCopies[] = $assessments['extra_copies']; 
                    if ($instrumentType->rate_type == self::FIXED) { //tax base amount will be 0 and we will have to get the amount to be assessed from the instrument_types table as seen below

                        $taxAmountDue =  ($instrumentType->rate)  + ($assessments['extra_copies'] * $instrumentType->extra_copy_rate);
                        $assessmentRecordsData['tax_base_amount'] =  $instrumentType->rate;
                        $assessmentRecordsData['balance'] = $taxAmountDue;
                        $assessmentRecordsData['tax_due'] = $taxAmountDue;
                        $extraCopiesAmount += $assessments['extra_copies'] * $instrumentType->extra_copy_rate;
                        $taxAmount += $instrumentType->rate; //for fix instrument type
                        $amountAssessedArray[] = $instrumentType->rate;
                        $transactionAmount += $instrumentType->rate;
                    } elseif ($instrumentType->rate_type == self::NONCHARGEABLE) { //tax due is zero for this rate type
                        $extraCopiesAmount += $assessments['extra_copies'] * $instrumentType->extra_copy_rate;
                        $assessmentRecordsData['tax_base_amount'] =  $assessments['tax_base_amount'];
                        $assessmentRecordsData['tax_due'] = 0;
                        $assessmentRecordsData['balance'] = 0;
                        $amountAssessedArray[] = $assessments['tax_base_amount'];
                        $taxAmount += 0; //this instrument type is non-chargeable
                        $transactionAmount += $assessments['tax_base_amount'];
                    } elseif($instrumentType->rate_type == self::VARIABLE) { //tax due will vary from the amount taxed
                        if(intval($assessments['tax_base_amount']) < 10){
                            // $nairaSymbol= "&#8358;";
                            $amountSent= $assessments['tax_base_amount'];
                            $responseMessage = "tax base amount for variable instrument type must be equal or greater than  ₦10 but you supplied ₦$amountSent.";
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'StampdutyController#generateAssessment'));
                            return $res;
                        }
                        $extraCopiesAmount += $assessments['extra_copies'] * $instrumentType->extra_copy_rate;
                        $taxAmountDue =  $assessments['tax_base_amount']*($instrumentType->rate / 100);
                        $assessmentRecordsData['tax_due'] = $taxAmountDue + ($assessments['extra_copies'] * $instrumentType->extra_copy_rate);
                        $assessmentRecordsData['balance'] = $taxAmountDue + ($assessments['extra_copies'] * $instrumentType->extra_copy_rate);
                        $assessmentRecordsData['tax_base_amount'] = $assessments['tax_base_amount'];
                        $amountAssessedArray[] = $assessments['tax_base_amount'];
                        $taxAmount += $taxAmountDue;
                        $transactionAmount += $assessments['tax_base_amount'];
                    }
                    $instrumentCount++;
                    // return $assessmentRecordsData; 
                    $assessmentRecords[] = StampDutyAssessmentRecord::create($assessmentRecordsData);
                } //loop ends here create the assessment records before the loop ends so that you can create all 
            }
            $amountPaid = 0;
            $totalTransactionAmount = $extraCopiesAmount + $taxAmount;
            $balance = $totalTransactionAmount - $amountPaid;
            // return $totalTransactionAmount;
            $data = [
                'transaction_amount' => $transactionAmount,
                'extra_copies' => json_encode($extraCopies),
                "transaction_details" => json_encode($data_combination),
                "created_by_app_id" => $createdByAppID,
                "generated_from" => $generatedFrom,
                'date_generated' => now()->format('Y-m-d'),
                'taxpayer_type_id' => $request->taxpayer_type_id, //from the merged request above
                'taxpayer_id' => $taxpayer->taxpayer_id,
                'taxpayer_primary_id' => $taxpayer->id,
                'stamp_duty_assessment_id' => $stampdutyAssessmentID,
                'balance' => $balance,
                'amount_paid' => $amountPaid,
                'stamp_duty_instrument_type_id' => json_encode($instrumentIdArrays),
                "instrument_count" => $instrumentCount,
                'tax_office_id' => $user->tax_office_id,
                // 'taxpayer_name' => $taxpayer_name,
                'amount_to_pay_as_tax' => $totalTransactionAmount,
            ];

            $assessment = StampDutyAssessment::create($data);
            if ($assessment) {
                DB::commit();
                $assessment->assessmentRecords = $assessmentRecords;
                $responseData = $assessment;

                //SEND SMS NOTIFICATION
                $taxpayerIdPrefix = substr($taxpayer->taxpayer_id, 0, 3);
                $indCorpTaxPayer = null;
                if ($taxpayerIdPrefix == "IND") {
                    $indCorpTaxPayer = User::where('individual_id', $taxpayer->id)->first();
                } else {
                    $indCorpTaxPayer = User::where('corporate_id', $taxpayer->id)->first();
                }
                $invoice = Invoice::where('stamp_duty_assessment_id', $assessment->id)->first();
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
                //END SMS


                $status = true;
                $responseMessage = "Assessment generated successfully";
            } else {
                DB::rollBack();
                $responseMessage = "Could not generate Assessment for this transaction. Please try again";
            }
        } catch (Throwable $ex) {
            DB::rollback();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }


        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'StampdutyController#generateAssessment'));
        return $res;
    }

    public static function getTaxpayerInformation($taxpayerType, $taxpayer_id)
    {
        $taxpayer = null;
        if ($taxpayerType ==  StampDutyAssessment::INDIVIDUALTAXPAYER) { //the selected taxpayer is an individual
            $taxpayer = Individual::where(['taxpayer_id' => $taxpayer_id])->first();
        }
        if ($taxpayerType ==  StampDutyAssessment::CORPORATETAXPAYER) { //the selected taxpayer is a corporate
            $taxpayer = Corporate::where(['taxpayer_id' => $taxpayer_id])->first();
        }
        return $taxpayer;
    }

    public function getStampdutyAssessmentlist(Request $request)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;
        $query = [];
        $taxpayer = null;
        $stampduties = null;
        $individualQuerySurname = [];
        $individualQueryLastName = [];
        $corporateQuery = [];
        //    Get the user that is logged in
        $user = User::find(auth()->id());
        if ($user->actingForRevenue() && (!$user->hasRole('revenue_super_admin')&& !$user->hasRole('executive_chairman'))) {
            $query[] = [['stamp_duty_assessments.tax_office_id' => $user->tax_office_id]];
        } elseif ($user->actingForCorporate()) {
            $taxpayer = Corporate::find($user->corporate_id);
            $query[] = [['stamp_duty_assessments.taxpayer_id' => $taxpayer->taxpayer_id]];
        } elseif ($user->actingForIndividual()) {
            $taxpayer = Individual::find($user->individual_id);
            $query[] = [['stamp_duty_assessments.taxpayer_id' => $taxpayer->taxpayer_id]];
        }
        $assessmentColEqualsData = $request->validate([
            'taxpayer_id' => 'nullable|string',
            'created_by_app_id' => 'nullable|integer',
            'date_generated' => 'nullable|date|date_format:Y-m-d',
        ]);

        $taxpayerColLikeData = $request->validate([
            'taxpayer_name' => 'nullable|string', //company_name, first_name, surname
        ]);

        foreach ($assessmentColEqualsData as $safeTableCol => $userInput) {
            if ($userInput === null) continue;
            $query = array_merge($query, [
                ['stamp_duty_assessments.' . $safeTableCol, '=', $userInput]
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


        $request->validate(['per_page' => ['nullable', 'integer']]);

        try {
            $stampduties = DB::table('stamp_duty_assessments')
                ->leftJoin('invoices', 'invoices.stamp_duty_assessment_id', '=', 'stamp_duty_assessments.id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'stamp_duty_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'stamp_duty_assessments.taxpayer_id')
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'stamp_duty_assessments.id',
                    'stamp_duty_assessments.created_by_app_id',
                    'stamp_duty_assessments.generated_from',
                    DB::raw('Round(stamp_duty_assessments.transaction_amount,2) as transaction_amount'),
                    DB::raw('Round(stamp_duty_assessments.amount_paid,2) as amount_paid'),
                    DB::raw('Round(stamp_duty_assessments.balance,2) as balance'),
                    'stamp_duty_assessments.stamp_duty_assessment_id',
                    'stamp_duty_assessments.payment_status',
                    'stamp_duty_assessments.status',
                    'stamp_duty_assessments.taxpayer_id',
                    'stamp_duty_assessments.taxpayer_primary_id',
                    'stamp_duty_assessments.date_generated',
                    'stamp_duty_assessments.instrument_count',
                    'stamp_duty_assessments.amount_to_pay_as_tax as tax_amount',
                    'corporates.company_name as corporate_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'individuals.first_name as individual_first_name',
                    'individuals.surname as individual_surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    'invoices.invoice_number',
                    DB::raw('Round(invoices.amount_due,2) as amount_due')
                )
                ->groupBy('stamp_duty_assessments.stamp_duty_assessment_id')
                ->orderBy('stamp_duty_assessments.created_at', 'desc');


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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'StampdutyController#getStamdutyDependencies'));
        return $res;
    }

    public function getTaxpayerDetailsForAdminPortal(Request $request)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;
        $taxpayer = null;
        $request->validate([
            'taxpayer_type' => ['required', Rule::in(self::taxpayerType())],
            'taxpayer_id' => ['required', 'string']
        ]);

        try {
            $taxpayer = self::getTaxpayerInformation($request->taxpayer_type, $request->taxpayer_id);
            if ($taxpayer) {
                $responseMessage = "Tax payer found";
            } else {
                $responseMessage = "No tax payer was found";
            }
            $status = true;
            $responseData = $taxpayer;
        } catch (Throwable $ex) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'StampdutyController#getTaxpayerDetailsForAdminPortal'));
        return $res;
    }

    /**
     * this function will return records details of every assessment. If an assessment has 3 intrument counts for instance,3 records will be returned
     */
    public function getAssessmentRecords(Request $request, $id)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = true;
        $stampDutyAssessment = null;
        $assessmentRecords = null;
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
                $query[] = ['stamp_duty_assessments.tax_office_id', '=', $request->tax_office_id];
            }
            $query[] = ['stamp_duty_assessments.id', '=', $id];

            $stampDutyAssessment = DB::table('stamp_duty_assessments')
                ->leftJoin('invoices', 'invoices.stamp_duty_assessment_id', '=', 'stamp_duty_assessments.id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'stamp_duty_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'stamp_duty_assessments.taxpayer_id')

                ->where($query)
                // ->where(['stamp_duty_assessments.id'=>$id])
                ->select(
                    'stamp_duty_assessments.id',
                    'stamp_duty_assessments.created_by_app_id',
                    'stamp_duty_assessments.generated_from',
                    'stamp_duty_assessments.transaction_amount',
                    'stamp_duty_assessments.amount_paid',
                    DB::raw('Round(stamp_duty_assessments.balance,2) as balance'),
                    'stamp_duty_assessments.stamp_duty_assessment_id',
                    'stamp_duty_assessments.payment_status',
                    'stamp_duty_assessments.status',
                    'stamp_duty_assessments.taxpayer_id',
                    'stamp_duty_assessments.date_generated',
                    'stamp_duty_assessments.created_by_app_id',
                    'stamp_duty_assessments.instrument_count',
                    'stamp_duty_assessments.instrument_count',
                    'stamp_duty_assessments.date_generated',
                    DB::raw('Round(amount_to_pay_as_tax,2) as tax_amount'),
                    'invoices.id AS invoice_id',
                    'invoices.invoice_number',
                    'invoices.amount_due as invoice_amount_due',
                    'invoices.amount_paid as invoice_amount_paid',
                    'invoices.payment_status',
                )->first();
            
            $invoice=null;

            if ($stampDutyAssessment) {
                $invoice = Invoice::where(['stamp_duty_assessment_id'=>$stampDutyAssessment->id])->first();
                $corporateTaxPayerQuery[] = ['corporates.taxpayer_id', '=', $stampDutyAssessment->taxpayer_id];
                $individualTaxPayerQuery[] = ['individuals.taxpayer_id', '=', $stampDutyAssessment->taxpayer_id];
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
                    )
                    ->first();
                //   $assessmentRecords = StampDutyAssessmentRecord::where(['stamp_duty_assessment_id'=>$stampDutyAssessment->stamp_duty_assessment_id])
                $assessmentRecords = DB::table('stamp_duty_assessment_records')
                    ->where(['stamp_duty_assessment_id' => $stampDutyAssessment->stamp_duty_assessment_id])
                    ->leftJoin('stamp_duty_instrument_types', 'stamp_duty_instrument_types.id', '=', 'stamp_duty_assessment_records.stamp_duty_instrument_type_id') //join from the instrument types table
                    ->select(
                        "stamp_duty_assessment_records.id",
                        "stamp_duty_assessment_records.stamp_duty_instrument_type_id",
                        "stamp_duty_assessment_records.stamp_duty_assessment_id",
                        "stamp_duty_assessment_records.extra_copies",
                        "stamp_duty_assessment_records.tax_due",
                        "stamp_duty_assessment_records.tax_base_amount",
                        "stamp_duty_instrument_types.extra_copy_rate",
                        "stamp_duty_instrument_types.rate",
                        "stamp_duty_instrument_types.rate_type",
                        "stamp_duty_instrument_types.instrument_type",
                    )->get();
            }




            if ($stampDutyAssessment && $assessmentRecords) {
                $assessmentUpdate = StampDutyAssessmentUpdate::where(['stamp_duty_assessment_id' => $stampDutyAssessment->id])
                    ->get(['id', 'stamp_duty_assessment_amount As revised_assessment', 'stamp_duty_objection_amount As self_assessed_tax_due', 'stamp_duty_objection_date AS date']);
                $stampDutyAssessment->corporate = $corporateTaxPayer;
                $stampDutyAssessment->individual = $individualTaxPayer;
                $stampDutyAssessment->assessment_records = $assessmentRecords;
                $stampDutyAssessment->assessment_updates = $assessmentUpdate;
                $stampDutyAssessment->invoice = $invoice;
                $responseData = $stampDutyAssessment; //assessment updates array will be aaded later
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


    public static function taxpayerType()
    {
        return [
            StampDutyAssessment::INDIVIDUALTAXPAYER,
            StampDutyAssessment::CORPORATETAXPAYER
        ];
    }

    /**
     *
     * forwar stampduty assessment appeal
     */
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
            "stamp_duty_assessment_id" => 'required|integer|exists:stamp_duty_assessments,id',
            'taxpayer_id' => ['required', 'string', new ExistInIndOrCmp], //Individuals/corporates.
            'message_title' => 'required|string|max:255',
            'message' => 'required|string',
            'submitted' => 'nullable|boolean',
        );
        $attributes = array(
            'message_title' => 'Reason for Objection',
            'message' => 'Objection Description',
        );

        $data = Validator::make($request->all(), $rules, array(), $attributes)->validate();

        //Get StampDutyAssessment
        $assessment = StampDutyAssessment::find($request->stamp_duty_assessment_id);

        // get taxpayer.
        $taxpayerCollector = AssessmentUtils::getTaxpayer($request->taxpayer_id);



        // get the appeal, if exists
        if (auth()->user()->role->reference_id === 8) {

            $appeal = StampdutyAssessmentAppeal::where([
                'stamp_duty_assessment_id' => $request->stamp_duty_assessment_id,
                'taxpayer_primary_id' => auth()->user()->individual_id,
            ])->first();
        } else {
            $appeal = StampdutyAssessmentAppeal::where([
                'stamp_duty_assessment_id' => $request->stamp_duty_assessment_id,
                'taxpayer_id' => $request->taxpayer_id,
            ])->first();
        }

        if ($request->taxpayer_id !== $assessment->taxpayer_id) {
            $responseMessage = 'The selected assessment does not belong to the taxpayer.';
        } elseif ($taxpayerCollector->tax_office_id != auth()->user()->tax_office_id) { // paid?
            $responseMessage = 'The taxpayer does not belong to your tax office.';
        } elseif ($assessment && $assessment->payment_status == StampDutyAssessment::PAID) { // paid?
            $responseMessage = 'This assessment has already been paid for.';
        } elseif ($appeal && $appeal->submitted) {
            $responseMessage = 'Objection already submitted for the selected assessment.';
        } else {
            $data['taxpayer_id'] = $taxpayerCollector->taxpayer_id;
            $data['taxpayer_primary_id'] = $taxpayerCollector->id;
            $data['user_id'] = auth()->id();
            $data['created_by_app_id'] = $user->application_id;

            $appeal = StampdutyAssessmentAppeal::updateOrCreate(
                [
                    'stamp_duty_assessment_id' => $request->stamp_duty_assessment_id,
                    // 'taxpayer_primary_id' => $taxpayerCollector->id,
                ],
                $data
            );

            /**
             * File URLs saved corresponding to appeals
             */
            // save comment
            if ($request->comment) {
                StampdutyAssessmentAppealComment::updateOrCreate(
                    ['stampduty_assessment_appeals_id' => $appeal->id],
                    [
                        'comment' => $request->comment,
                        'stampduty_assessment_appeals_id' => $appeal->id,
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
                            'stampduty_assessment_appeals_id' => $appeal->id,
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

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Objection StampDuty Assessment'));

        return response()->json($res);
    }

    /**
     *
     * Get appeals
     */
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


        $taxpayerColEqualsData = $request->validate([
            'email' => 'nullable|email',
        ]);

        $taxpayerColLikeData = $request->validate([
            'name' => 'nullable|string', //company_name, first_name, surname
        ]);

        try {
            $query = [];
            $individualQuerySurname = [];
            $individualQueryLastName = [];
            $corporateQuery = [];

            if ($user->actingForCorporate() || $user->actingForIndividual()) {
                $query = [
                    ['stampduty_assessment_appeals.taxpayer_primary_id', '=', $request->taxpayer_primary_id]
                ];
            }


            // set query filters
            foreach ($colEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['stampduty_assessment_appeals.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColEquals as $safeTableCol => $userInput) {

                if ($userInput === null) continue;
                //Revisit
                $query = array_merge($query, [
                    ['stamp_duty_assessments.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColLike as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['stamp_duty_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            foreach ($taxpayerColEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $individualQuerySurname = array_merge($individualQuerySurname, [
                    ['individuals.' . $safeTableCol, '=', $userInput]
                ]);

                $individualQueryLastName = array_merge($individualQueryLastName, [
                    ['individuals.' . $safeTableCol, '=', $userInput]
                ]);

                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.' . $safeTableCol, '=', $userInput]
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
            $assessments = DB::table('stampduty_assessment_appeals')
                ->leftJoin('stamp_duty_assessments', 'stamp_duty_assessments.id', '=', 'stampduty_assessment_appeals.stamp_duty_assessment_id')
                ->leftJoin('invoices', 'stamp_duty_assessments.id', '=', 'invoices.stamp_duty_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'stampduty_assessment_appeals.user_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'stamp_duty_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'stamp_duty_assessments.taxpayer_id')
                // ->groupBy('stamp_duty_assessments.stamp_duty_assessment_id')//??
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'stampduty_assessment_appeals.*',
                    'stamp_duty_assessments.payment_status',
                    'users.application_id',

                    'corporates.company_name as corporate_collector_name',
                    'invoices.invoice_number',
                    'individuals.first_name',
                    'individuals.surname',
                    'stamp_duty_assessments.amount_to_pay_as_tax'
                )
                ->orderBy('stampduty_assessment_appeals.created_at', 'desc');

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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Stamp Duty Assessments Appeals'));

        return response()->json($res);
    }

    /**
     *
     * get the resource matching the id in the request
     *
     */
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

            $query[] = ['stampduty_assessment_appeals.id', '=', $id];


            $stampdutyAssessmentAppeal = StampdutyAssessmentAppeal::find($id);
            // return $stampdutyAssessmentAppeal;

            $assessmentAppeal = DB::table('stampduty_assessment_appeals')
                ->leftJoin('stamp_duty_assessments', 'stamp_duty_assessments.id', '=', 'stampduty_assessment_appeals.stamp_duty_assessment_id')
                // ->leftJoin('invoices', 'stamp_duty_assessments.id', '=', 'invoices.direct_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'stampduty_assessment_appeals.user_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'stamp_duty_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'stamp_duty_assessments.taxpayer_id')
                ->groupBy('stamp_duty_assessments.stamp_duty_assessment_id')
                ->where($query)
                ->select(
                    'stampduty_assessment_appeals.*',
                    'stamp_duty_assessments.payment_status',
                    'users.application_id',
                    'corporates.company_name as corporate_collector_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'individuals.first_name',
                    'individuals.surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    'stamp_duty_assessments.amount_to_pay_as_tax'
                )
                ->first();
            // return $assessmentAppeal;
            $fileUploadAppeals = null;
            $inviteAppeal = [];
            $appealComments = [];
            $invite_validity = 0;

            if ($stampdutyAssessmentAppeal) {
                $fileUploadAppeals = DB::table('file_upload_appeals')
                    ->where('stampduty_assessment_appeals_id', $stampdutyAssessmentAppeal->id)
                    ->select(
                        'id',
                        'file_url',
                    )
                    ->get();
                $invite  = InviteAppeal::where(['stampduty_assessment_appeals_id' => $stampdutyAssessmentAppeal->id])->first();

                $currentDateTime = Carbon::now();
                $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');
                $currentTime = Carbon::parse($currentDateTime)->format('H:i');
                $assessmentAppeal->files = $fileUploadAppeals;

                if ($assessmentAppeal->status == StampdutyAssessmentAppeal::DEFAULT) {
                    $invite_validity = 0;
                } elseif ($assessmentAppeal->status == StampdutyAssessmentAppeal::APPROVED || $assessmentAppeal->status == StampdutyAssessmentAppeal::REJECTED) { //this objection has either been accepted or rejected
                    $invite_validity = 1;
                } elseif ($assessmentAppeal->status  == StampdutyAssessmentAppeal::INVITED_MEETING && $invite) { //has been invited for a meeting but check to see if the meeting date is passed to enable the objection approval button
                    $inviteDate = $invite->invite_date;
                    $inviteTime = Carbon::parse($invite->invite_time)->format('H:i');
                    if ($currentDate >= $inviteDate) {
                        $invite_validity = 1;
                    }
                }

                $assessmentAppeal->invite_validity = $invite_validity;
                $Comments  = StampdutyAssessmentAppealComment::where(['stampduty_assessment_appeals_id' => $stampdutyAssessmentAppeal->id])->first();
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
                $responseMessage = 'StampDuty Assessment Appeal found';
            } else {
                $responseMessage = 'StampDuty Assessment Appeal not found';
            }
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get StampDuty Assessment Appeal Details'));

        return response()->json($res);
    }

    /**
     *
     * create resource
     *
     */
    public function approve(Request $request)
    {
        $stampdutyAssessmentAppeal = null;
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        $currentDateTime = Carbon::now();
        $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');

        // validate input
        $request->validate([
            'admin_message' => 'nullable|string',
            "id" => 'required|integer|exists:stampduty_assessment_appeals,id',
            "taxpayer_id" => 'required|string',
            'approved' => 'required|boolean',
            "assessment_array.*.tax_base_amount"=>['nullable',"numeric"],
            "assessment_array.*.extra_copies"=>[ "nullable","numeric"],
            "extra_copies.*"=>['nullable','numeric']
        ]);

        if($request->approved == true){
            $request->validate([
               "input_new_tax_amount" => ['required','boolean'],
            ]);
            if(is_bool($request->input_new_tax_amount) && $request->input_new_tax_amount == true){
                
                $request->validate([
                   'assessment_array'=>['required','array','min:1'],
                   "assessment_array.*.stamp_duty_instrument_type_id"=>['required',"integer"],
                   "stamp_duty_assessment_id"=> ['required','string'],
                ]);
   
            }
        }
        if ($request->approved == true) {
            $verdict = 'Accepted';
        } else {
            $verdict = 'Rejected';
        }
        DB::beginTransaction();

        try {
            $stampdutyAssessmentAppeal = StampdutyAssessmentAppeal::find($request->id);
            if (!$stampdutyAssessmentAppeal) {
                $responseMessage = "No record was found for your request";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Edit Reassessment Objection'));
                return response()->json($res);
            }
            $stampDutyAssessment = StampDutyAssessment::where(['id' => $stampdutyAssessmentAppeal->stamp_duty_assessment_id])->first();
            
            $inviteAppeal = InviteAppeal::where(['stampduty_assessment_appeals_id' => $stampdutyAssessmentAppeal->id])->first();
            $stampdutyTaxCollector = AssessmentUtils::getTaxpayer($stampdutyAssessmentAppeal->taxpayer_id);
            if(!$inviteAppeal){
                $responseMessage= "No invite appeal found for this objection";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));
                return response()->json($res);
            }
            $formatedDate  = Carbon::createFromFormat('Y-m-d', $inviteAppeal->invite_date);
            $date = $formatedDate->format('d \of  F Y');

            if ($inviteAppeal && $currentDate < $inviteAppeal->invite_date) {
                $responseMessage = "This objection ivite date must get to $date date before  approval can be done ";
            }
            
            elseif ($user->tax_office_id != $stampdutyTaxCollector->tax_office_id) {
                $responseMessage = 'It seems you selected a corporated that is not under your tax office.';
            }
            // Reassessment not found?
            elseif (!$stampDutyAssessment) {
                $responseMessage = 'Reassessment of interest not found for this corporate.';
            } elseif ($stampDutyAssessment->payment_status == StampDutyAssessment::PAID) {
                $responseMessage = "This assessment has been paid for";
            } elseif ($stampDutyAssessment->taxpayer_id != $request->taxpayer_id) {
                $responseMessage = 'The selected reassessment does not belong to the selected corporate.';
            }
            // if Objection approved, no further action
            elseif ($stampdutyAssessmentAppeal->status == StampdutyAssessmentAppeal::APPROVED) {
                $responseMessage = 'This Objection is already approved.';
            } elseif ($stampdutyAssessmentAppeal->status == StampdutyAssessmentAppeal::REJECTED) {
                $responseMessage = 'This Objection is already rejected.';
            } elseif ($stampdutyAssessmentAppeal->status == StampdutyAssessmentAppeal::DEFAULT) {
                $responseMessage = "There must be an invite for meeting before approval ";
            }
            // all checks passed...
            else {

                if ($request->approved == false) {
                    $stampdutyAssessmentAppeal->status = StampdutyAssessmentAppeal::REJECTED;
                } else {
                    $stampdutyAssessmentAppeal->status = StampdutyAssessmentAppeal::APPROVED;
                    if ($request->input_new_tax_amount == true) {
                        
                      $update = $this->updateAssessmentIfObjectionApprovalRequiresNewInput($request);
                      
                      if($update['success']==false){
                        $responseMessage = $update['error'];
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));
                        return response()->json($res);
                      }

                      $newTaxAmount = $update['amount_to_pay_as_tax'];
                      $stampDutyAssessmentUpdate = $stampDutyAssessment->toArray();

                        $stampDutyAssessmentUpdate['stamp_duty_objection_amount'] = $stampDutyAssessment->amount_to_pay_as_tax;

                        $stampDutyAssessmentUpdate['stamp_duty_assessment_amount'] = $newTaxAmount;
                        $stampDutyAssessmentUpdate['stamp_duty_assessment_id'] = $stampDutyAssessment->id;
                        $stampDutyAssessmentUpdate['taxpayer_id'] = $request->taxpayer_id;
                        $stampDutyAssessmentUpdate['stamp_duty_objection_date'] = now()->format('Y-m-d');

                        self::createAssessmentUpdate($stampDutyAssessmentUpdate);
                        // Update the assessment with the new inputs
                    }
                    $stampdutyAssessmentAppeal->admin_message = $request->admin_message;
                    //  $stampdutyAssessmentAppeal->comments;
                    $responseData = $stampdutyAssessmentAppeal;
                }

                $stampdutyAssessmentAppeal->submitted = StampdutyAssessmentAppeal::SUBMITTED;
                $stampdutyAssessmentAppeal->save();
                $responseMessage = "Stamp duty Assessment Appeal $verdict successfully.";
                $status = true;
                // save comment
                if ($request->comment) {
                    StampdutyAssessmentAppealComment::create([
                        'comment' => $request->comment,
                        'stamp_duty_assessment_appeal_id' => $stampdutyAssessmentAppeal->id,
                        'taxpayer_id' => $request->taxpayer_id,
                        'user_id' => $user->id,
                    ]);
                }

                DB::commit();
                $taxpayerInfo = self::getTaxpayerToEmail($stampdutyAssessmentAppeal);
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
                        'due_date' => Carbon::parse($stampDutyAssessment->date_generated)->format('F Y'),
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
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Approve Stamp duty Objection'));

        return response()->json($res);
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
            "id" => 'required|integer|exists:stampduty_assessment_appeals,id',
            'comment' => 'nullable|string',
        ]);


        DB::beginTransaction();

        try {

            $stampdutyAssessmentAppeal = StampdutyAssessmentAppeal::find($request->id);
            $stampDutyAssessment = StampDutyAssessment::where('id', '=', $stampdutyAssessmentAppeal->stamp_duty_assessment_id)->first();

            $invite = InviteAppeal::where('stampduty_assessment_appeals_id', $request->id)->first();
            if (!$stampdutyAssessmentAppeal || !$stampDutyAssessment) {
                $responseMessage = "No Stamp duty assessment or assessment appeal found";
            } elseif ($user->tax_office_id != $stampDutyAssessment->tax_office_id) {
                $responseMessage = 'It seems you selected a corporate that is not under your tax office.';
            } else if (!$user->hasRole('revenue_manager')) {
                $responseMessage = "Only Head of station or Revenue Manager has the authorization to this resource";
            }
            // Reassessment not found?
            elseif (!$stampDutyAssessment) {
                $responseMessage = 'Stamp duty assessment of interest not found for this corporate.';
            }
            // invite already exist
            elseif ($invite) {
                $responseMessage = 'It seems an invite already exists.';
            }
            // all checks passed...
            else {
                // save invite for appeal
                if ($request->invite_date && $request->invite_time) {
                    $invite_data['stampduty_assessment_appeals_id'] = $request->id;
                    // return $invite_data;
                    $invite_data['comments'] = $request->comment;
                    $inviteAppeal = InviteAppeal::create($invite_data);
                    if ($inviteAppeal) {
                        StampdutyAssessmentAppeal::where(['id' => $request->id])->update(['status' => StampdutyAssessmentAppeal::INVITED_MEETING]);
                    }
                    $responseMessage = 'Invite data added successfully.';
                    $responseData = $inviteAppeal;
                    $status = true;
                }

                DB::commit();

                $taxpayerInformation = self::getTaxpayerToEmail($stampDutyAssessment);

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
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));

        return response()->json($res);
    }

    public static function getTaxpayerToEmail($reference)
    {
        $taxpayerInformation = null;
        $firstThreeLetter = substr($reference->taxpayer_id, 0, 3);

        if ($reference) {
            if ($firstThreeLetter == "IND") {
                $payer = Individual::where(['taxpayer_id' => $reference->taxpayer_id])->first();
                $taxpayerInformation['name'] = $payer->first_name . " " . $payer->surname;
                $taxpayerInformation['email'] = $payer->email;
            } elseif ($firstThreeLetter == "CMP") {
                $payer = Corporate::where(['taxpayer_id' => $reference->taxpayer_id])->first();
                $taxpayerInformation['name'] = $payer->company_name;
                $taxpayerInformation['email'] = $payer->email;
            }
        }
        return $taxpayerInformation;
    }

    public static function createAssessmentUpdate(array $data)
    {
        return StampDutyAssessmentUpdate::create(
            [
                'taxpayer_id' => $data['taxpayer_id'],
                'stamp_duty_assessment_id' => $data['stamp_duty_assessment_id'],
                'stamp_duty_objection_amount' => $data['stamp_duty_objection_amount'],
                'stamp_duty_assessment_amount' => $data['stamp_duty_assessment_amount'],
                'stamp_duty_objection_date' => $data['stamp_duty_objection_date'],
                'tax_office_id' => $data['tax_office_id'],
                'created_by_app_id' => $data['created_by_app_id'],
            ]
        );
    }

    public function getAssessmentRecordsForObjectionApproval(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $assessmentRecords =null;
        $request->validate(['per_page'=>'nullable|integer','stamp_duty_assessment_id'=>'required|integer']);
        try{
        //  stamp_duty_assessment_id is an integer value
          $assessment = StampDutyAssessment::where(['id'=>$request->stamp_duty_assessment_id])->first(['stamp_duty_assessment_id as assessment_id']);
          $assessmentRecords = DB::table('stamp_duty_assessment_records')->where(['stamp_duty_assessment_id'=>$assessment->assessment_id])
          ->leftJoin('stamp_duty_instrument_types','stamp_duty_instrument_types.id','=','stamp_duty_assessment_records.stamp_duty_instrument_type_id')
          ->select(
                  'stamp_duty_assessment_records.stamp_duty_instrument_type_id',
                  'stamp_duty_assessment_records.id',
                  'stamp_duty_assessment_records.extra_copies',
                  'stamp_duty_assessment_records.tax_due',
                  'stamp_duty_assessment_records.tax_base_amount',
                  'stamp_duty_instrument_types.rate_type',
                  'stamp_duty_instrument_types.rate',
                  'stamp_duty_instrument_types.extra_copy_rate',
                  'stamp_duty_instrument_types.instrument_type'
          );
          if($request->per_page){
              $assessmentRecords = $assessmentRecords->paginate((int) $request->per_page);
          }else {
              $assessmentRecords = $assessmentRecords->get();
          }

          if(count($assessmentRecords) >0){
              $responseMessage = "records found";
              $status = true;
          }else {
              $responseMessage ="No rcord was found";
            }
          $assessment->assessmentRecords = $assessmentRecords;
          $responseData = $assessment;
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'StampAssessmentController#getAssessmentRecordsForObjectionApproval'));

        return response()->json($res);
    }

    public function updateAssessmentIfObjectionApprovalRequiresNewInput(Request $request)
    {
        $extraCopiesAmount=0;
        $taxAmount=0;
        $transactionAmount=0;
        $extraCopies=[];
        $data_combination =[];
        $hasError = false;
        $responseMessage="";
        $assessmentRecordsData=[];
        $assessment = StampDutyAssessment::where(['stamp_duty_assessment_id'=>$request->stamp_duty_assessment_id])->first();
        foreach ($request->assessment_array as $assessments) {
            $instrumentType = StampDutyInstrumentType::find($assessments['stamp_duty_instrument_type_id']);
            $stampDutyAssessmentRecords = StampDutyAssessmentRecord::where(['id'=>$assessments['id']])->first();
            

            $assessmentRecordsData['extra_copies'] = $assessments['extra_copies'];//update extra copies column

            $extraCopies[] = $assessments['extra_copies']; 
            if ($instrumentType->rate_type == self::FIXED) { 
                $taxAmountDue =  ($instrumentType->rate)  + ($assessments['extra_copies'] * $instrumentType->extra_copy_rate);
                $data_combination[] = 
                        [
                            "instrument_id" => $instrumentType->id, 'copies' => $assessments['extra_copies'],
                            'amount' => $instrumentType->rate
                        ];
                $assessmentRecordsData['tax_base_amount'] =  $instrumentType->rate;
                $assessmentRecordsData['tax_due'] = $taxAmountDue;
                $extraCopiesAmount += $assessments['extra_copies'] * $instrumentType->extra_copy_rate;
                $taxAmount += $instrumentType->rate; //for fix instrument type
                $amountAssessedArray[] = $instrumentType->rate;
                $transactionAmount += $instrumentType->rate;
            } elseif ($instrumentType->rate_type == self::NONCHARGEABLE) { //tax due is zero for this rate type
                $extraCopiesAmount += $assessments['extra_copies'] * $instrumentType->extra_copy_rate;
                $assessmentRecordsData['tax_base_amount'] =  $assessments['tax_base_amount'];
                $assessmentRecordsData['tax_due'] = 0;
                $data_combination[] = 
                [
                    "instrument_id" => $instrumentType->id, 'copies' => $assessments['extra_copies'],
                    'amount' => 0
                ];
                $amountAssessedArray[] = $assessments['tax_base_amount'];
                $taxAmount += 0; //this instrument type is non-chargeable
                $transactionAmount += $assessments['tax_base_amount'];
            } elseif($instrumentType->rate_type == self::VARIABLE) { //tax due will vary from the amount taxed
                if(intval($assessments['tax_base_amount']) < 10){
                    // $nairaSymbol= "&#8358;";
                    $amountSent = $assessments['tax_base_amount'];
                    $data_combination[] = 
                    [
                        "instrument_id" => $instrumentType->id, 'copies' => $assessments['extra_copies'],
                        'amount' =>   $assessments['tax_base_amount']
                    ];
                    $responseMessage = "tax base amount for variable instrument type must be equal or greater than  ₦10 but you supplied ₦$amountSent.";
                    $hasError=true;
                }
                $extraCopiesAmount += $assessments['extra_copies'] * $instrumentType->extra_copy_rate;
               
                $taxAmountDue =  $assessments['tax_base_amount']*($instrumentType->rate / 100);
                
                $assessmentRecordsData['tax_due'] = $taxAmountDue + ($assessments['extra_copies'] * $instrumentType->extra_copy_rate);
              
                $assessmentRecordsData['tax_base_amount'] = $assessments['tax_base_amount'];
               
                $taxAmount += $taxAmountDue;
                
                $transactionAmount += $assessments['tax_base_amount'];
            }
            $stampDutyAssessmentRecords->update($assessmentRecordsData);
        } 

        $amountPaid = 0;
        $totalTransactionAmount = $extraCopiesAmount + $taxAmount;
        $balance = $totalTransactionAmount - $amountPaid;
        $data = [
            'transaction_amount' => $transactionAmount,
            'extra_copies' => json_encode($extraCopies),
            'amount_to_pay_as_tax' => $totalTransactionAmount,
            'transaction_details'=>json_encode($data_combination),
            'balance' => $balance,
        ];
        $assessment->update($data);
        if($hasError){
            return ['error'=>$responseMessage,'success'=>false, 'amount_to_pay_as_tax'=>0];
            }else{
            return ['error'=>$responseMessage,'success'=>true,'amount_to_pay_as_tax'=>$totalTransactionAmount];
        }
    }
    
}

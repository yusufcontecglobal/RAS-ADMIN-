<?php

namespace App\Services;

use App\Http\Controllers\MDAReportsController;
use App\Http\Requests\MDAAssessmentRequest;
use App\Models\Corporate;
use App\Models\FileUploadAppeal;
use App\Models\Individual;
use App\Models\InviteAppeal;
use App\Models\Invoice;
use App\Models\MDAAssessmentAppeal;
use App\Models\MDAAssessmentAppealComment;
use App\Models\MDAAssessmentRecord;
use App\Models\MDAAssessmentUpdate;
use App\Models\MDAAssessment;
use App\Models\MDAComputation;
use App\Models\MDAFrequency;
use App\Models\MDAItemMapping;
use App\Models\MDARevenueSubheadItem;
use App\Models\MDATypes;
use App\Models\RevenueStream;
use App\Models\TaxpayerType;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use phpDocumentor\Reflection\Type;
use Throwable;

class MDAServices {
    private const CMP = "CMP";
    private const IND = "IND";
    public function generateMDAAssessment(MDAAssessmentRequest $request)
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
        $taxpayerName='';
        if ($user->actingForCorporate()) {
            $request->merge(['taxpayer_type' => MDATypes::CORPORATETAXPAYER]);
            $taxpayer = Corporate::find($user->corporate_id);
            $request->merge(['taxpayer_id' => $taxpayer->taxpayer_id]);
            $generatedFrom = MDATypes::SELFPORTAL;
            $taxpayerName = $taxpayer->company_name;
        } elseif ($user->actingForIndividual()) {
            $taxpayer = Individual::find($user->individual_id);
            $request->merge(['taxpayer_type'=>MDATypes::INDIVIDUALTAXPAYER]);
            $request->merge(['taxpayer_id' =>  $taxpayer->taxpayer_id]);
            $generatedFrom = MDATypes::SELFPORTAL;
            $taxpayerName = $taxpayer->surname . " " . $taxpayer->first_name;
        } elseif($user->actingForRevenue()) {
            $request->validate(
                [
                    'taxpayer_type' => ['required', Rule::in([MDATypes::CORPORATETAXPAYER,MDATypes::INDIVIDUALTAXPAYER])],
                    'taxpayer_id' => ['required', 'string'],
                ],
            );
            $generatedFrom = MDATypes::ADMINPORTAL;
            $taxpayer_id = $request->taxpayer_id;
            $taxpayer = StampdutyService::getTaxpayerInformation($request->taxpayer_type, $taxpayer_id);
            if($taxpayer !=null){
                if(substr($taxpayer_id,0,3) == TaxpayerType::IND){
                   $taxpayerName = $taxpayer->surname . " " . $taxpayer->first_name;
                }
                if(substr($taxpayer_id,0,3) == TaxpayerType::CMP){
                   $taxpayerName = $taxpayer->company_name;
                }
            }
            else{
                $responseMessage ="This taxpayer id $taxpayer_id was not found in our system ";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController#generateAssessment'));
                return $res;
            }
        }


        try {
            $taxpayerType = $request->taxpayer_type;
            if ($taxpayerType != MDATypes::INDIVIDUALTAXPAYER && $taxpayerType != MDATypes::CORPORATETAXPAYER) {
                $responseMessage = "The supplied taxpayer type is not valid. It must either be CORPORATE or INDIVIDUAL";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController#generateAssessment'));
                return $res;
            }
            //    check if a taxpayer was found before proceeding to avoid null error

            if (!$taxpayer) {
                $responseMessage = "This taxpayer id $request->taxpayer_id was not found in our system ";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController#generateAssessment'));
                return $res;
            }


            //    Check if there is a taxpayer found
            DB::beginTransaction();

            $taxAmount = 0;//Amount to pay as tax

            $transactionAmount = 0;//All the transactions sumed up together will make up this

            if ($taxpayer) { //if  taxpayer exists which must be, do all the calculation her
                $mdaAssessmentID = TokenGenerator::makeMDAID();
                foreach ($request->assessment_array as $assessments) {
                    $itemTypes = MDAItemMapping::find($assessments['revenue_item_id']);
                   $revenueComputationType = MDAComputation::find($itemTypes->computation_id);

                   $revenueFrequency = MDAFrequency::find($itemTypes->frequency_id);

                    $assessmentRecordsData = [
                        'mda_assessment_type_id' => $itemTypes->subhead_item_id,
                        'mda_assessment_id' => $mdaAssessmentID,
                        'revenue_type_id' => $itemTypes->revenue_type_id,
                        'year' => $request->year,
                        'month' => $request->month,
                        'taxpayer_id' => $request->taxpayer_id,
                        'business_id' => $request->business_id,
                        'frequency_id' => $revenueFrequency->id,
                        'computation_type_id' => $revenueComputationType->id,
                        'item_to_mda_mapping_id' => $itemTypes->id,
                    ];


                    if($revenueFrequency->mda_frequency == MDAFrequency::ONEOFPAYMENT){
                        $existingAssessment = DB::table("m_d_a_assessment_records")->where([
                            'item_to_mda_mapping_id'=>$itemTypes->id,
                            'taxpayer_id' => $request->taxpayer_id,
                            'business_id' => $request->business_id,
                        ])
                        ->leftJoin("m_d_a_revenue_subhead_items","m_d_a_revenue_subhead_items.id","m_d_a_assessment_records.mda_assessment_type_id")
                        ->first(['m_d_a_assessment_records.*','m_d_a_revenue_subhead_items.mda_revenue_subhead_item_name']);

                        if($existingAssessment){

                            $responseMessage = " $existingAssessment->mda_revenue_subhead_item_name already has assessment generated for it. This should be done once";
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController#generateAssessment'));
                            return $res;

                        }
                    }

                    if($revenueFrequency->mda_frequency == MDAFrequency::YEARLY)
                    {
                        $existingAssessment = DB::table('m_d_a_assessment_records')->where([
                           "item_to_mda_mapping_id" =>$itemTypes->id,
                        //    "mda_assessment_type_id" =>$itemTypes->subhead_item_id,
                            'year' => $request->year,
                            'taxpayer_id' => $request->taxpayer_id,
                            'business_id' => $request->business_id,
                        ])
                        ->leftJoin("m_d_a_revenue_subhead_items","m_d_a_revenue_subhead_items.id","m_d_a_assessment_records.mda_assessment_type_id")
                        ->first(['m_d_a_assessment_records.*','m_d_a_revenue_subhead_items.mda_revenue_subhead_item_name']);

                        if($existingAssessment){

                            $responseMessage = "$existingAssessment->mda_revenue_subhead_item_name already has assessment generated for this year $request->year";
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController#generateAssessment'));
                            return $res;

                        }
                    }

                    if($revenueFrequency->mda_frequency == MDAFrequency::MONTHLY)
                    {
                        $existingAssessment =  DB::table('m_d_a_assessment_records')->where([
                           "mda_assessment_type_id" => $itemTypes->id,
                            'year' => $request->year,
                            'month' => $request->month,
                            'taxpayer_id' => $request->taxpayer_id,
                            'business_id' => $request->business_id,
                    ])
                    ->leftJoin("m_d_a_revenue_subhead_items","m_d_a_revenue_subhead_items.id","m_d_a_assessment_records.mda_assessment_type_id")
                    ->first(['m_d_a_assessment_records.*','m_d_a_revenue_subhead_items.mda_revenue_subhead_item_name']);

                        if($existingAssessment){

                            $responseMessage = "$existingAssessment->mda_revenue_subhead_item_name for this month ". Carbon::parse($request->month)->format("F");
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController#generateAssessment'));
                            return $res;

                        }
                    }

                    if ($revenueComputationType->mda_computation_name == MDATypes::FIXCOMPUTATIONTYPE) {

                        $taxAmountDue =  $itemTypes->tax_base_amount;

                        $transactionAmount += $taxAmountDue;
                        $taxAmount += $taxAmountDue;

                        $assessmentRecordsData['tax_base_amount'] =  $taxAmountDue;
                        $assessmentRecordsData['balance'] =  $taxAmountDue;
                        $assessmentRecordsData['transaction_amount'] = $taxAmountDue;

                    } elseif ($revenueComputationType->mda_computation_name == MDATypes::VARAIBLECOMPUTATIONTYPE) {
                        if(intval($assessments['tax_base_amount']) < 10){
                            // $nairaSymbol= "&#8358;";
                            $amountSent= $assessments['tax_base_amount'];
                            $responseMessage = "tax base amount for variable instrument type must be equal or greater than  ₦10 but you supplied ₦$amountSent.";
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController#generateAssessment'));
                            return $res;
                        }
                        $userInputedTransactionAmount = $assessments['tax_base_amount'];//user inputed value
                        $percentageValue = $itemTypes->percentage/100;
                        $taxAmountDue =  $userInputedTransactionAmount * $percentageValue;
                        // $taxAmountDue =  $itemTypes->tax_base_amount * $percentageValue;

                        $assessmentRecordsData['tax_base_amount'] =  $taxAmountDue;
                        $assessmentRecordsData['balance'] =  $taxAmountDue;
                        $assessmentRecordsData['transaction_amount'] = $userInputedTransactionAmount;
                        $taxAmount += $taxAmountDue;
                        $transactionAmount += $userInputedTransactionAmount;
                    }

                    $assessmentRecords[] = MDAAssessmentRecord::create($assessmentRecordsData);
                } //loop ends here create the assessment records before the loop ends so that you can create all
            }


            $amountPaid = 0;

            $balance = $transactionAmount - $amountPaid;

            $data = [
                'transaction_amount' => $transactionAmount,
                "created_by_app_id" => $createdByAppID,
                "generated_from" => $generatedFrom,
                'date_generated' => now()->format('Y-m-d'),
                'taxpayer_id' => $taxpayer->taxpayer_id,
                'mda_assessment_id' => $mdaAssessmentID,
                'balance' => $balance,
                'amount_paid' => $amountPaid,
                'tax_office_id' => $user->tax_office_id,
                'amount_to_pay_as_tax' => $taxAmount,
                'year'=> $request->year,
                'amount_paid' => $amountPaid,
                'mda_id' => $request->mda_id,
                'business_id' => $request->business_id,
            ];

            $assessment = MDAAssessment::create($data);
            if ($assessment) {
                DB::commit();
                $assessment->assessmentRecords = $assessmentRecords;
                $responseData = $assessment;

                //SEND SMS NOTIFICATION
                SmsUtils::sendMailAndSMS($assessment,$taxpayerName,$taxpayer,'mda_assessment_id',"MDA Assessment");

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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController#generateMDAAssessment'));
        return $res;
    }

    public function getMDAsAssessments(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;

        $mdaAssessmetns = null;
        $query =[];

        $user = User::find(auth()->id());

        if($user->actingForRevenue() && (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman'))){
            $query = array_merge($query,[
                'm_d_a_assessments.tax_office_id' => $user->tax_office_id,
                'm_d_a_assessments.active_status' => MDATypes::ACTIVEITEM
            ]);
        }
        elseif($user->actingForCorporate()){
            $corporateUser = Corporate::find($user->corporate_id);
            $query=array_merge($query,[
                'm_d_a_assessments.active_status' => MDATypes::ACTIVEITEM,
                // 'taxpayer_type' => MDATypes::CORPORATETAXPAYER
            ]);
            $request->merge(['taxpayer_id' => $corporateUser->taxpayer_id,]);
        }elseif($user->actingForIndividual()){
            $individualUser = Individual::find($user->individual_id);
            $query = array_merge($query,[
                'm_d_a_assessments.active_status' => MDATypes::ACTIVEITEM,
                // 'taxpayer_type' => MDATypes::INDIVIDUALTAXPAYER
            ]);

            $request->merge(['taxpayer_id' => $individualUser->taxpayer_id,]);
        }

        $request->validate([
            'per_page'=>['nullable','integer'],
            'taxpayer_id' => ['nullable','string'],
        ]);
        // for filtering the queries
        $colEqualsData = $request->validate([
            'active_status' => ['nullable','string',Rule::in(['active','inactive'])],
            'taxpayer_id' => 'nullable|string'
        ]);

        try{
            // set query filters
            foreach ($colEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['m_d_a_assessments.' . $safeTableCol, '=', $userInput]
                ]);
            }



            if($request->filled('taxpayer_id')){
                $query = array_merge($query,['m_d_a_assessments.taxpayer_id' => $request->taxpayer_id]);
            }

            $mdaAssessmetns = DB::table("m_d_a_assessments")->where($query)
             ->leftJoin('m_d_a_types','m_d_a_types.id','m_d_a_assessments.mda_id')
             ->leftJoin('businesses','businesses.id','m_d_a_assessments.business_id')
             ->leftJoin('corporates','corporates.taxpayer_id','m_d_a_assessments.taxpayer_id')
             ->leftJoin('individuals','individuals.taxpayer_id','m_d_a_assessments.taxpayer_id')
             ->leftJoin("invoices","invoices.mda_assessment_id",'m_d_a_assessments.id')
            ->select(
                'm_d_a_assessments.*',
                'm_d_a_assessments.amount_to_pay_as_tax as amount_due',
                'm_d_a_types.mda_name',
                'businesses.business_name',
                'businesses.business_id as asset_id',
                "invoices.invoice_number",
                // 'invoices.amount_paid',
                // 'invoices.amount_due',
                DB::raw('(
                    CASE
                    WHEN individuals.first_name is null THEN corporates.company_name
                    WHEN corporates.company_name is null THEN individuals.first_name
                    END
                ) AS taxpayer_name')

            )->orderBy('created_at','desc');

            if($mdaAssessmetns->count() > 0){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            if($request->per_page){
                $responseData = $mdaAssessmetns->paginate((int) $request->per_page);
            }else{
                $responseData['data'] = $mdaAssessmetns->get();
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@getMDAsAssessments'));
        return $res;
    }

    public function getMDAsAssessmentDetails(Request $request,$id)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $mdaAssessment = null;
        $query =[];
        $user = User::find(auth()->id());
        $userRoleQuery =[];


        try{

            $query = array_merge($query,['m_d_a_assessments.id' => $id]);

            if(!$user->hasRole('revenue_super_admin')){
                $userRoleQuery = array_merge($userRoleQuery,['m_d_a_assessments.active_status' => MDATypes::ACTIVEITEM]);
            }

            $mdaAssessment = DB::table("m_d_a_assessments")
                            ->where($query)
                            ->where($userRoleQuery)
                ->leftJoin('m_d_a_types','m_d_a_types.id','m_d_a_assessments.mda_id')
                ->leftJoin('businesses','businesses.id','m_d_a_assessments.business_id')
             ->leftJoin('corporates','corporates.taxpayer_id','m_d_a_assessments.taxpayer_id')
             ->leftJoin('individuals','individuals.taxpayer_id','m_d_a_assessments.taxpayer_id')
             ->leftJoin('invoices','invoices.mda_assessment_id','m_d_a_assessments.id')
                ->select(
                    'm_d_a_assessments.id',
                    'm_d_a_assessments.mda_assessment_id',
                    'm_d_a_assessments.generated_from',
                    'm_d_a_assessments.amount_to_pay_as_tax as tax_amount',
                    'm_d_a_assessments.transaction_amount',
                    'm_d_a_assessments.balance',
                    'm_d_a_assessments.status',
                    'm_d_a_assessments.amount_paid',
                    'm_d_a_assessments.date_generated',
                    'm_d_a_assessments.active_status',
                    'm_d_a_assessments.mda_id',
                    'm_d_a_assessments.year',
                    'm_d_a_types.mda_name',
                    'businesses.business_name',
                    'businesses.business_id as asset_id',
                    'invoices.invoice_number',
                    'invoices.amount_paid as invoice_amount_paid',
                    'm_d_a_assessments.payment_status',
                    "m_d_a_assessments.taxpayer_id",
                    DB::raw('(
                        CASE
                        WHEN individuals.first_name is null THEN corporates.company_name
                        WHEN corporates.company_name is null THEN individuals.first_name
                        END
                    ) AS taxpayer_name')
                )->first();

            if($mdaAssessment){

                $assessmentRecords = DB::table("m_d_a_assessment_records")->where(
                    ['m_d_a_assessment_records.mda_assessment_id' => $mdaAssessment->mda_assessment_id]
                )

                ->leftJoin('m_d_a_revenue_subhead_items','m_d_a_revenue_subhead_items.id','m_d_a_assessment_records.mda_assessment_type_id')


                ->leftJoin('m_d_a_revenue_sub_heads','m_d_a_revenue_sub_heads.id','m_d_a_revenue_subhead_items.mda_revenue_subhead_id')

                ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')

                ->leftJoin('m_d_a_assessments','m_d_a_assessments.mda_assessment_id','m_d_a_assessment_records.mda_assessment_id')

                ->leftJoin('businesses','businesses.id','m_d_a_assessments.business_id')

                ->leftJoin('corporates','corporates.taxpayer_id','m_d_a_assessments.taxpayer_id')

                ->leftJoin('individuals','individuals.taxpayer_id','m_d_a_assessments.taxpayer_id')

                ->select(
                'm_d_a_assessment_records.*',
                'm_d_a_assessment_records.tax_base_amount as amount_assessed',

                'm_d_a_revenue_subhead_items.mda_revenue_subhead_item_code',
                'm_d_a_revenue_subhead_items.mda_revenue_subhead_item_name',

                'm_d_a_revenue_sub_heads.mda_revenue_subhead_code',
                'm_d_a_revenue_sub_heads.mda_revenue_rule_name as revenue_subhead',
                'm_d_a_revenue_heads.mda_revenue_code',
                'm_d_a_revenue_heads.mda_revenue_name as revenue_head',
                DB::raw('(
                    CASE
                    WHEN individuals.first_name is null THEN corporates.company_name
                    WHEN corporates.company_name is null THEN individuals.first_name
                    END
                ) AS taxpayer_name')
                )->get();

                $corporateTaxPayer =  DB::table('corporates')
                    ->where(['corporates.taxpayer_id'=> $mdaAssessment->taxpayer_id])
                    ->select(
                        'corporates.company_name as taxpayer_name',
                        'corporates.taxpayer_id',
                        'corporates.phone',
                        'corporates.contact_address',
                    )
                    ->first();

                $individualTaxPayer =  DB::table('individuals')
                    ->where(['individuals.taxpayer_id'=> $mdaAssessment->taxpayer_id])
                    ->select(
                        'individuals.first_name as taxpayer_first_name',
                        'individuals.surname as taxpayer_surname',
                        'individuals.taxpayer_id',
                        'individuals.phone',
                        'individuals.home_address',
                    )
                    ->first();

                $assessmentUpdates = DB::table('m_d_a_assessment_updates')
                ->where(['mda_assessment_id' => $mdaAssessment->id])->get();
                $mdaAssessment->assessment_records = $assessmentRecords;
                $mdaAssessment->assessment_update = $assessmentUpdates;
                $mdaAssessment->individual = $individualTaxPayer;
                $mdaAssessment->corporate = $corporateTaxPayer;
                $mdaAssessment->invoice = Invoice::where(['mda_assessment_id'=>$mdaAssessment->id])->first();
                $status = true;
                $responseMessage = "Query ok and data was found";
            }else{
                $responseMessage = "No data found";
            }

            $responseData = $mdaAssessment;

        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@getMDAsAssessments'));
        return $res;
    }

    public function forwardObjection(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $user = User::find(auth()->id());

        $request->validate([
            'file_url' => 'nullable|array',
            'file_url.*' => 'url|max:255'
        ]);

        $rules = array(
            "mda_assessment_id" => 'required|integer|exists:m_d_a_assessments,id',
            // 'taxpayer_id' => ['required', 'string', new ExistInIndOrCmp], //Individuals/corporates.
            'message_title' => 'required|string|max:255',
            'message' => 'required|string',
            'submitted' => 'nullable|boolean',
        );
        $attributes = array(
            'message_title' => 'Reason for Objection',
            'message' => 'Objection Description',
        );

        $data = Validator::make($request->all(), $rules, array(), $attributes)->validate();
        try{

            if (!$request->submitted) {
                $request->merge([
                    'submitted' => false, // avoiding null issues for a boolean col
                ]);
            }

            //Get MDAAssessment
            $assessment = MDAAssessment::find($request->mda_assessment_id);

            if(!$assessment){
                $responseMessage = "No Assessment record exists with this ID";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController#forwardObjection'));
                return $res;
            }

            // get taxpayer.
            $taxpayerCollector = AssessmentUtils::getTaxpayer($assessment->taxpayer_id);

            $appeal = MDAAssessmentAppeal::where([
                                        'mda_assessment_id' => $request->mda_assessment_id
                                        ])->first();

            if ($assessment->tax_office_id != $user->tax_office_id) { // paid?
                $responseMessage = 'The taxpayer does not belong to your tax office.';
            } elseif ($assessment && $assessment->payment_status == MDAAssessment::PAID) { // paid?
                $responseMessage = 'This assessment has already been paid for.';
            } elseif ($appeal && $appeal->submitted) {
                $responseMessage = 'Objection already submitted for the selected assessment.';
            } else {
                $data['taxpayer_id'] = $assessment->taxpayer_id;
                $data['user_id'] = $user->id;
                $data['created_by_app_id'] = $user->application_id;
                $data['mda_assessment_id'] = $request->mda_assessment_id;

                $appeal = MDAAssessmentAppeal::updateOrCreate(
                    [
                        'mda_assessment_id' => $request->mda_assessment_id
                    ],
                    $data
                );

                /**
                 * File URLs saved corresponding to appeals
                 */
                // save comment
                if ($request->comment) {
                    MDAAssessmentAppealComment::updateOrCreate(
                        ['mda_assessment_appeals_id' => $appeal->id],
                        [
                            'comment' => $request->comment,
                            'mda_assessment_appeals_id' => $appeal->id,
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
                                'mda_assessment_appeals_id' => $appeal->id,
                                'file_url' => $file,
                            ]
                        );
                    }
                }

                $assessment->status = 1; // appealed

                if($assessment->save()){
                    $status = true;
                    $responseMessage = 'Objection sent.';

                }else{
                    $responseMessage = "Could forward objection";
                }

                $responseData = $appeal;
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@forwardObjection'));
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
            "id" => 'required|integer|exists:m_d_a_assessment_appeals,id',
            'comment' => 'nullable|string',
        ]);


        DB::beginTransaction();

        try {

            $mdaAssessmentAppeal = MDAAssessmentAppeal::find($request->id);
            $mdaAssessment = MDAAssessment::where('id', '=', $mdaAssessmentAppeal->mda_assessment_id)->first();

            $invite = InviteAppeal::where('mda_assessment_appeals_id', $request->id)->first();
            if (!$mdaAssessmentAppeal || !$mdaAssessment) {
                $responseMessage = "No MDA assessment or assessment appeal found";
            } elseif ($user->tax_office_id != $mdaAssessment->tax_office_id) {
                $responseMessage = 'It seems you selected a corporate that is not under your tax office.';
            }
            // Reassessment not found?
            elseif (!$mdaAssessment) {
                $responseMessage = 'MDA assessment of interest not found';
            }
            // invite already exist
            elseif ($invite) {
                $responseMessage = 'It seems an invite already exists.';
            }
            // all checks passed...
            else {
                $taxpayer = AssessmentUtils::getTaxpayer($mdaAssessment->taxpayer_id);
                // save invite for appeal
                if ($request->invite_date && $request->invite_time) {
                    $invite_data['mda_assessment_appeals_id'] = $request->id;
                    // return $invite_data;
                    $invite_data['comments'] = $request->comment;
                    $inviteAppeal = InviteAppeal::create($invite_data);
                    if ($inviteAppeal) {
                        MDAAssessmentAppeal::where(['id' => $request->id])->update(['status' => MDAAssessmentAppeal::INVITED_MEETING]);
                    }
                    $responseMessage = 'Invite data added successfully.';
                    $responseData = $inviteAppeal;
                    $status = true;
                }

                DB::commit();

                $taxpayerInformation = StampdutyService::getTaxpayerToEmail($taxpayer);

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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@inviteForMeeting'));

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
        if ($user->actingForRevenue()) {
            # code...
            if ($user->hasRole('revenue_super_admin') || $user->hasRole('executive_chairman')) {
            } else {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
            }
        }

        if ($user->actingForCorporate()) {
            $corporate = Corporate::find($user->corporate_id);
            $request->merge(['taxpayer_id' => $corporate->taxpayer_id]);
        }

        if ($user->actingForIndividual()) {
            $individual = Individual::find($user->individual_id);
            $request->merge(['taxpayer_id' => $individual->taxpayer_id]);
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
                    ['m_d_a_assessment_appeals.taxpayer_id', '=', $request->taxpayer_id]
                ];
            }


            // set query filters
            foreach ($colEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['m_d_a_assessment_appeals.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColEquals as $safeTableCol => $userInput) {

                if ($userInput === null) continue;
                //Revisit
                $query = array_merge($query, [
                    ['m_d_a_assessments.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColLike as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['m_d_a_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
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
            $assessments = DB::table('m_d_a_assessment_appeals')
                ->leftJoin('m_d_a_assessments', 'm_d_a_assessments.id', '=', 'm_d_a_assessment_appeals.mda_assessment_id')
                // ->leftJoin('invoices', 'm_d_a_assessments.id', '=', 'invoices.direct_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'm_d_a_assessment_appeals.user_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'm_d_a_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'm_d_a_assessments.taxpayer_id')
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'm_d_a_assessment_appeals.*',

                    'm_d_a_assessments.payment_status',

                    'users.application_id',

                    'corporates.company_name as corporate_collector_name',

                    'individuals.first_name',

                    'individuals.surname',

                    'm_d_a_assessments.amount_to_pay_as_tax'
                )
                ->orderBy('m_d_a_assessment_appeals.created_at', 'desc');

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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@getAssessmentAppealList'));

        return response()->json($res);
    }

    public function approve(Request $request)
    {
        $mdaAssessmentAppeal = null;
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
            "id" => 'required|integer|exists:m_d_a_assessment_appeals,id',
            // "taxpayer_id" => 'required|string',
            'approved' => 'required|boolean',
            "assessment_array.*.tax_base_amount"=>['nullable',"numeric"]
        ]);

        if($request->approved == true){
            $request->validate([
               "input_new_tax_amount" => ['required','boolean'],
            ]);
            if(is_bool($request->input_new_tax_amount) && $request->input_new_tax_amount == true){

                $request->validate([
                   'assessment_array'=>['required','array','min:1'],
                   "assessment_array.*.revenue_item_id"=>['required',"integer"],
                   "assessment_array.*.tax_base_amount"=>['required',"numeric",'min:0'],
                   "assessment_array.*.id"=>['required',"integer",'exists:m_d_a_assessment_records,id'],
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
            $mdaAssessmentAppeal = MDAAssessmentAppeal::find($request->id);
            if (!$mdaAssessmentAppeal) {
                $responseMessage = "No record was found for your request";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@approve'));
                return response()->json($res);
            }
            $mdaAssessment = MDAAssessment::where(['id' => $mdaAssessmentAppeal->mda_assessment_id])->first();

            $inviteAppeal = InviteAppeal::where(['mda_assessment_appeals_id' => $mdaAssessmentAppeal->id])->first();

            $stampdutyTaxCollector = AssessmentUtils::getTaxpayer($mdaAssessmentAppeal->taxpayer_id);

            if(!$inviteAppeal){
                $responseMessage= "No invite appeal found for this objection";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@approve'));
                return response()->json($res);
            }
            $formatedDate  = Carbon::createFromFormat('Y-m-d', $inviteAppeal->invite_date);
            $date = $formatedDate->format('d \of  F Y');

            if ($inviteAppeal && $currentDate < $inviteAppeal->invite_date) {
                $responseMessage = "This objection invite date must get to $date date before  approval can be done ";
            }

            elseif ($user->tax_office_id != $stampdutyTaxCollector->tax_office_id) {
                $responseMessage = 'It seems you selected a corporated that is not under your tax office.';
            }
            // Reassessment not found?
            elseif (!$mdaAssessment) {
                $responseMessage = 'Reassessment of interest not found for this corporate.';
            } elseif ($mdaAssessment->payment_status == MDAAssessment::PAID) {
                $responseMessage = "This assessment has been paid for";
            }
            // if Objection approved, no further action
            elseif ($mdaAssessmentAppeal->status == MDAAssessmentAppeal::APPROVED) {
                $responseMessage = 'This Objection is already approved.';
            } elseif ($mdaAssessmentAppeal->status == MDAAssessmentAppeal::REJECTED) {
                $responseMessage = 'This Objection is already rejected.';
            } elseif ($mdaAssessmentAppeal->status == MDAAssessmentAppeal::DEFAULT) {
                $responseMessage = "There must be an invite for meeting before approval ";
            }
            // all checks passed...
            else {

                if ($request->approved == false) {
                    $mdaAssessmentAppeal->status = MDAAssessmentAppeal::REJECTED;
                } else {
                    $mdaAssessmentAppeal->status = MDAAssessmentAppeal::APPROVED;
                    if ($request->input_new_tax_amount == true) {

                      $update = $this->updateAssessmentIfObjectionApprovalRequiresNewInput($request);

                      if($update['success']==false){
                        $responseMessage = $update['error'];
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));
                        return response()->json($res);
                      }

                      $newTaxAmount = $update['amount_to_pay_as_tax'];
                      $mdaAssessmentUpdate = $mdaAssessment->toArray();

                        $mdaAssessmentUpdate['mda_objection_amount'] = $mdaAssessment->amount_to_pay_as_tax;

                        $mdaAssessmentUpdate['mda_assessment_amount'] = $newTaxAmount;
                        $mdaAssessmentUpdate['mda_assessment_id'] = $mdaAssessment->id;
                        $mdaAssessmentUpdate['taxpayer_id'] = $mdaAssessment->taxpayer_id;
                        $mdaAssessmentUpdate['mda_objection_date'] = now()->format('Y-m-d');

                        MDAAssessmentUpdate::create($mdaAssessmentUpdate);

                    }
                    $mdaAssessmentAppeal->admin_message = $request->admin_message;
                    //  $mdaAssessmentAppeal->comments;
                    $responseData = $mdaAssessmentAppeal;
                }

                $mdaAssessmentAppeal->submitted = MDAAssessmentAppeal::SUBMITTED;
                $mdaAssessmentAppeal->save();
                $responseMessage = "MDA Assessment Appeal $verdict successfully.";
                $status = true;
                // save comment
                if ($request->comment) {
                    MDAAssessmentAppealComment::create([
                        'comment' => $request->comment,
                        'mda_assessment_appeals_id' => $mdaAssessmentAppeal->id,
                        'taxpayer_id' => $mdaAssessment->taxpayer_id,
                        'user_id' => $user->id,
                    ]);
                }

                DB::commit();
                $taxpayerInfo = StampdutyService::getTaxpayerToEmail($mdaAssessmentAppeal);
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
                        'due_date' => Carbon::parse($mdaAssessment->date_generated)->format('F Y'),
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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@approve'));

        return response()->json($res);
    }


    public function updateAssessmentIfObjectionApprovalRequiresNewInput(Request $request)
    {

        $taxAmount=0;
        $transactionAmount=0;
        $hasError = false;
        $responseMessage="";
        $assessmentRecordsData=[];
        $assessmentObjection = MDAAssessmentAppeal::find($request->id);

        $assessment = MDAAssessment::find($assessmentObjection->mda_assessment_id);

        foreach ($request->assessment_array as $assessments) {
           $assessmentRecords = MDAAssessmentRecord::find($assessments['id']);

            $itemTypes = MDARevenueSubheadItem::find($assessments['revenue_item_id']);

            $revenueComputationType = MDAComputation::find($itemTypes->computation_id);

            if ($revenueComputationType->mda_computation_name == MDATypes::FIXCOMPUTATIONTYPE) {

                $taxAmountDue =  $itemTypes->tax_base_amount;

                $transactionAmount += $taxAmountDue;
                $taxAmount += $taxAmountDue;

                $assessmentRecordsData['tax_base_amount'] =  $taxAmountDue;
                $assessmentRecordsData['transaction_amount'] = $taxAmountDue;

            } elseif ($revenueComputationType->mda_computation_name == MDATypes::VARAIBLECOMPUTATIONTYPE) {
                $userInputedTransactionAmount = $assessments['tax_base_amount'];//user inputed value
                if (intval($userInputedTransactionAmount) < 10) {

                    $responseMessage = "tax base amount must be equal or greater than  ₦10 but you supplied ₦$userInputedTransactionAmount.";
                    $hasError = true;
                }

                $percentageValue = $itemTypes->percentage/100;
                $taxAmountDue =  $userInputedTransactionAmount * $percentageValue;
                $assessmentRecordsData['tax_base_amount'] =  $taxAmountDue;
                $assessmentRecordsData['transaction_amount'] = $userInputedTransactionAmount;
                $taxAmount += $taxAmountDue;
                $transactionAmount += $userInputedTransactionAmount;
            }
            $assessmentRecords = $assessmentRecords->update($assessmentRecordsData);
        }

        $amountPaid = $assessment->amount_paid;

        $balance = $transactionAmount - $amountPaid;

        $data = [
            'transaction_amount' => $transactionAmount,

            'amount_to_pay_as_tax' => $taxAmount,//this will be used for creating assessment update

            'balance' => $balance,
        ];

        $assessment->update($data);
        if($hasError){
            return ['error'=>$responseMessage,'success'=>false, 'amount_to_pay_as_tax'=>0];
            }else{
            return ['error'=>$responseMessage,'success'=>true,'amount_to_pay_as_tax'=>$taxAmount];
        }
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
        $taxpayerTableToJionWith =null;
        $taxpayerName=null;
        $query = [];

        try {

            $query[] = ['m_d_a_assessment_appeals.id', '=', $id];


            $mdaAssessmentAppeal = MDAAssessmentAppeal::find($id);

            /**check for the taxpayer that is linked with objection to easily join with the right table
             * */
            if($mdaAssessmentAppeal && substr($mdaAssessmentAppeal->taxpayer_id,0,3) ==self::CMP){
                $taxpayerTableToJionWith = 'corporates';
                $taxpayerName = "corporates.company_name as taxpayer_name";
            }elseif($mdaAssessmentAppeal && substr($mdaAssessmentAppeal->taxpayer_id,0,3) ==self::IND){
                $taxpayerTableToJionWith = "individuals";
                $taxpayerName = "individuals.first_name as taxpayer_name";
            }

            $assessmentAppeal = DB::table('m_d_a_assessment_appeals')
                ->leftJoin('m_d_a_assessments', 'm_d_a_assessments.id', '=', 'm_d_a_assessment_appeals.mda_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'm_d_a_assessment_appeals.user_id')
                ->leftJoin($taxpayerTableToJionWith, "$taxpayerTableToJionWith.taxpayer_id", '=', 'm_d_a_assessments.taxpayer_id')
                ->where($query)
                ->select(
                    'm_d_a_assessment_appeals.*',
                    'm_d_a_assessments.payment_status',
                    'users.application_id',
                    $taxpayerName,
                    'm_d_a_assessments.amount_to_pay_as_tax'
                )
                ->first();

            $fileUploadAppeals = null;
            $inviteAppeal = [];
            $appealComments = [];
            $invite_validity = 0;

            if ($mdaAssessmentAppeal) {
                $fileUploadAppeals = DB::table('file_upload_appeals')
                    ->where('mda_assessment_appeals_id', $mdaAssessmentAppeal->id)
                    ->select(
                        'id',
                        'file_url',
                    )
                    ->get();
                $invite  = InviteAppeal::where(['mda_assessment_appeals_id' => $mdaAssessmentAppeal->id])->first();

                $currentDateTime = Carbon::now();
                $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');
                $currentTime = Carbon::parse($currentDateTime)->format('H:i');
                $assessmentAppeal->files = $fileUploadAppeals;

                if ($assessmentAppeal->status == MDAAssessmentAppeal::DEFAULT) {
                    $invite_validity = 0;
                } elseif ($assessmentAppeal->status == MDAAssessmentAppeal::APPROVED || $assessmentAppeal->status == MDAAssessmentAppeal::REJECTED) { //this objection has either been accepted or rejected
                    $invite_validity = 1;
                } elseif ($assessmentAppeal->status  == MDAAssessmentAppeal::INVITED_MEETING && $invite) { //has been invited for a meeting but check to see if the meeting date is passed to enable the objection approval button
                    $inviteDate = $invite->invite_date;
                    $inviteTime = Carbon::parse($invite->invite_time)->format('H:i');
                    if ($currentDate >= $inviteDate) {
                        $invite_validity = 1;
                    }
                }

                $assessmentAppeal->invite_validity = $invite_validity;
                $Comments  = MDAAssessmentAppealComment::where(['mda_assessment_appeals_id' => $mdaAssessmentAppeal->id])->first();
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
                $responseMessage = 'Assessment Appeal found';
            } else {
                $responseMessage = 'Assessment Appeal not found';
            }
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@assessmentAppealDetails'));

        return response()->json($res);
    }

    /**
     * Get all the assessments records for the assessment whose objection is to be approved
     *
     */

     public function getAssessmentRecordsForObjectionApproval(Request $request)
     {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // query filter
        $query = [];

        $request->validate([
            'mda_assessment_id' => 'required|integer|exists:m_d_a_assessments,id',
        ]);

        try {

            $mdaAssessment = MDAAssessment::where(['id'=>$request->mda_assessment_id])->first(['mda_assessment_id as assessment_id']);

            $query = [
                ['m_d_a_assessment_records.mda_assessment_id', '=', $mdaAssessment->assessment_id],
            ];

            $mdaAssessmentReocrds = DB::table('m_d_a_assessment_records')
                ->leftJoin('m_d_a_computations', 'm_d_a_computations.id', '=', 'm_d_a_assessment_records.computation_type_id')
                ->leftJoin('m_d_a_frequencies', 'm_d_a_frequencies.id', '=', 'm_d_a_assessment_records.frequency_id')
                ->where($query)
                ->select(
                    'm_d_a_assessment_records.*',
                    'm_d_a_frequencies.mda_frequency',
                    'm_d_a_computations.mda_computation_name'
                )->get();
            $mdaAssessment->assessmentRecords = $mdaAssessmentReocrds;
            $responseData = $mdaAssessment;
            $status = true;
            $responseMessage = 'Assessment records found';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAAssessmentController@getAssessmentRecordsForObjectionApproval'));

        return response()->json($res);
    }


    /**
     * MDA Reports starts here
     */
    public function reportIndex(Request $request)
    {
        $responseData=[];
        $responseMessage='Success';
        $error =null;
        $status=true;
        $options = [
            ['id'=>0, 'label'=>'Report by MDA', 'url'=>'/mdareports'],
            ['id'=>1, 'label'=>'Assessment Collection & Distribution', 'url'=>'/assessmentcollection'],
            ['id'=>2, 'label'=>'Report by MDA Assessment', 'url'=>'/mdaassessmentreports'],
        ];
        if (!$request->date_to || Carbon::parse($request->date_to)->isFuture())
            $request->merge(['date_to' => Carbon::now()->format('Y-m-d H:i:s')]);
        if (!$request->date_from)
            $request->merge(['date_from' => Carbon::now()->subDays(7)->startOfDay()->format('Y-m-d H:i:s')]);
        if (!is_null($request->date_from) && !is_null($request->date_to) && $request->date_from == $request->date_to){
            $request->merge(['date_from' => Carbon::parse($request->date_from)->startOfDay()->format('Y-m-d H:i:s')]);
            $request->merge(['date_to' => Carbon::parse($request->date_to)->endOfDay()->format('Y-m-d H:i:s')]);
        }
        $date_filters = [
            'date_from' => $request->date_from,
            'date_to' => $request->date_to,
        ];
        $responseData['links'] = $options;
        $responseData['default_date_filters'] = $date_filters;

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@index'));
        return $res;
    }

    public function mdaList(Request $request, $active=true)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        try {
            if ($active)
                $mda_list = MDATypes::select('id','mda_ref_no','mda_name')->where(['status'=>'active'])->get();
            else
                $mda_list = MDATypes::select('id','mda_ref_no','mda_name')->get();

            if ($mda_list->count() >0){
                $status = true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            $responseData = $mda_list;
        }catch (Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@mdaList'));
        return $res;


    }

    public function paymentStatusList(Request $request)
    {
        $responseData=null;
        $responseMessage='Success';
        $error =null;
        $status=true;

        $responseData = MDAReportsController::PAYMENT_STATUS;

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@index'));
        return $res;
    }

    /**
     * Generate reports by MDA
     */
    public function reportByMDA(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;

        if (!$request->date_to || Carbon::parse($request->date_to)->isFuture())
            $request->merge(['date_to' => Carbon::now()->format('Y-m-d H:i:s')]);
        if (!$request->date_from)
            $request->merge(['date_from' => Carbon::now()->subDays(7)->startOfDay()->format('Y-m-d H:i:s')]);
        if (!is_null($request->date_from) && !is_null($request->date_to) && $request->date_from == $request->date_to){
            $request->merge(['date_from' => Carbon::parse($request->date_from)->startOfDay()->format('Y-m-d H:i:s')]);
            $request->merge(['date_to' => Carbon::parse($request->date_to)->endOfDay()->format('Y-m-d H:i:s')]);
        }

        $responseData = [];

        $request->validate([
            'per_page'=>['nullable','integer'],
            'payment_status'=>['nullable','integer',Rule::in([0,1,2])],
            'date_from'=>['nullable','date'],
            'date_to'=>['nullable','date','after:date_from'],
            'mda_id'=>['nullable','integer','exists:m_d_a_types,id'],
        ]);
        $query = [];
        if ($request->filled('mda_id')){
            $query = array_merge($query,['m_d_a_assessments.mda_id' => $request->mda_id]);
        }

        try {
            $mdas = DB::table("m_d_a_assessments")->where($query);
            $date_filter_from = Carbon::parse($request->date_from)->format('Y-m-d H:i:s');
            $date_filter_to = Carbon::parse($request->date_to)->endOfDay()->format('Y-m-d H:i:s');

            $mdas->whereBetween('m_d_a_assessments.date_generated',[$request->date_from,Carbon::parse($request->date_to)->addHours(12)->format('Y-m-d H:i:s')]);
            Cache::put('filter_date_from', $date_filter_from, 21600);
            Cache::put('filter_date_to', $date_filter_to, 21600);

            $mdas->leftJoin('m_d_a_types','m_d_a_types.id','m_d_a_assessments.mda_id')
                ->select(
                    'm_d_a_assessments.mda_id as mda_id',
                    'm_d_a_assessments.mda_assessment_id',
                    'm_d_a_types.mda_ref_no',
                    'm_d_a_types.mda_name',
                    'm_d_a_assessments.date_generated',
                    DB::raw('SUM(m_d_a_assessments.amount_to_pay_as_tax) AS total_assessment'),
                    DB::raw('SUM(m_d_a_assessments.balance) AS total_balance'),
                    DB::raw('SUM(m_d_a_assessments.amount_paid) AS total_payment'),
                )
                ->addSelect(DB::raw("'$date_filter_from' AS filter_date_from"))
                ->addSelect(DB::raw("'$date_filter_to' AS filter_date_to"))
                ->orderBy('m_d_a_assessments.created_at', 'desc')
                ->groupBy('m_d_a_assessments.mda_id');

            if ($mdas->count() > 0){
                $status = true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }

            if($request->per_page){
                $responseData = $mdas->paginate((int) $request->per_page);
            }else{
                $responseData = $mdas->paginate(10);
            }


        }catch (Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@reportByMDA'));
        return $res;
    }

    public function showSingleMda(Request $request, $id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $user = User::find(auth()->id());
        $request->validate([
            'per_page'=>['nullable','integer'],
            'taxpayer_id'=>['nullable','string'],
            'taxpayer_name'=>['nullable','string'],
        ]);

        $query = [
            'mda_id' => $id,
        ];

        $taxpayerIdSearch = $request->taxpayer_id;
        $taxpayerNameSearch = $request->taxpayer_name;
        $description_text = 'MDA Assessment for';
        $mda_revenue_stream = RevenueStream::MDAASSESSMENT;

        $date_filters = [];
        $date_filters['date_from'] = Cache::get('filter_date_from');
        $date_filters['date_to'] = Carbon::parse(Cache::get('filter_date_to'))->format('Y-m-d H:i:s');

        try {
            $mda_assessments = DB::table("m_d_a_assessments")->where($query);
            if ($date_filters['date_from']){
                $mda_assessments->whereBetween('m_d_a_assessments.date_generated',[$date_filters['date_from'],$date_filters['date_to']]);
            }
            $mda_assessment_ids = $mda_assessments->distinct()->pluck('mda_assessment_id');
            $mda_assessment_dates = $mda_assessments->pluck('date_generated');
            $minDate = $maxDate = null;
            $date_check = [];
            if (count($mda_assessment_dates)){
                foreach ($mda_assessment_dates as $date){
                    $date_check[] = strtotime($date);
                }
                $minDate = date('Y-m-d H:i:s',min($date_check));
                $maxDate = date('Y-m-d H:i:s',max($date_check));
            }
            $mda_records = DB::table('m_d_a_assessment_records')
                ->whereIn('mda_assessment_id',$mda_assessment_ids)
                ->whereBetween('m_d_a_assessment_records.created_at',[$date_filters['date_from'],$date_filters['date_to']])
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'm_d_a_assessment_records.taxpayer_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'm_d_a_assessment_records.taxpayer_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'm_d_a_assessment_records.business_id')
                ->leftJoin('transactions as trans1', function ($join) use ($minDate,$maxDate,$mda_revenue_stream){
                    $join->on('trans1.corporate_id','=','corporates.id');
                    $join->on('trans1.revenue_stream','=',DB::raw($mda_revenue_stream));
                    $join->on('trans1.created_at','>=',DB::raw("'".Carbon::parse($minDate)->subMinutes(5)->format('Y-m-d H:i:s')."'"));
                    $join->on('trans1.created_at','<=',DB::raw("'".Carbon::parse($maxDate)->addMinutes(5)->format('Y-m-d H:i:s')."'"));
                })
                ->leftJoin('transactions as trans2', function ($join2) use ($minDate,$maxDate,$mda_revenue_stream){
                    $join2->on('trans2.individual_id','=','individuals.id');
                    $join2->on('trans2.revenue_stream','=',DB::raw($mda_revenue_stream));
                    $join2->on('trans2.created_at','>=',DB::raw("'".Carbon::parse($minDate)->subMinutes(5)->format('Y-m-d H:i:s')."'"));
                    $join2->on('trans2.created_at','<=',DB::raw("'".Carbon::parse($maxDate)->addMinutes(5)->format('Y-m-d H:i:s')."'"));
                })
                ->select(
                    'm_d_a_assessment_records.id',
                    DB::raw('m_d_a_assessment_records.mda_assessment_id AS mda_assessment_id'),
                    DB::raw('m_d_a_assessment_records.tax_base_amount AS amount_assessed'),
                    DB::raw('m_d_a_assessment_records.amount_paid AS amount_paid'),
                    'm_d_a_assessment_records.taxpayer_id',
                    'businesses.business_name',
                    'm_d_a_assessment_records.created_at',
                    DB::raw('(
                    CASE
                    WHEN individuals.first_name is null THEN corporates.company_name
                    WHEN corporates.company_name is null THEN CONCAT(individuals.first_name," ",individuals.surname)
                    END
                ) AS taxpayer_name'),
                    DB::raw('(
                    CASE
                    WHEN trans1.corporate_id is null THEN trans2.description
                    WHEN trans2.individual_id is null THEN trans1.description
                    END
                ) AS transaction_description'),
                    DB::raw('(
                    CASE
                    WHEN trans1.corporate_id is null THEN trans2.transaction_ref
                    WHEN trans2.individual_id is null THEN trans1.transaction_ref
                    END
                ) AS transaction_id'),
                    DB::raw('(
                    CASE
                    WHEN trans1.corporate_id is null THEN trans2.amount
                    WHEN trans2.individual_id is null THEN trans1.amount
                    END
                ) AS transaction_amount'),
                )
                ->where('m_d_a_assessment_records.amount_paid', '>', 0);


            if ($request->taxpayer_id){
                $mda_records->where('m_d_a_assessment_records.taxpayer_id', 'LIKE', "%". $taxpayerIdSearch . "%");
            }

            if ($request->taxpayer_name) {
                $mda_records->where(function ($q) use ($taxpayerNameSearch){
                    $q->where('individuals.first_name', 'LIKE', "%" . $taxpayerNameSearch . "%")
                        ->orWhere('individuals.surname', 'LIKE', "%" . $taxpayerNameSearch . "%")
                        ->orWhere('corporates.company_name', 'LIKE', "%" . $taxpayerNameSearch . "%")
                        ->orWhere(function ($q) use ($taxpayerNameSearch){

                            // use binding for raw queries
                            $q->orWhereRaw("? LIKE CONCAT(individuals.first_name, '%') OR ? LIKE CONCAT(individuals.surname, '%')")
                                ->setBindings([
                                    $taxpayerNameSearch,
                                    $taxpayerNameSearch
                                ]);
                        });
                })

                    ->orWhere(function ($q) use ($taxpayerNameSearch) {
                        // use binding for raw queries
//                        $q->orWhereRaw("? LIKE CONCAT(individuals.first_name, '%') OR ? LIKE CONCAT(individuals.surname, '%')")
//                            ->setBindings([
//                                $taxpayerNameSearch,
//                                $taxpayerNameSearch
//                            ]);
//                        $q->orWhereRaw("? LIKE CONCAT(corporates.company_name, '%')")
//                            ->setBindings([
//                                $taxpayerNameSearch,
//                            ]);
                    });
            }

            $mda_records->orderBy('m_d_a_assessment_records.created_at', 'desc')
                ->groupBy('m_d_a_assessment_records.id');

            if ($mda_records->count() > 0){
                $status = true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }

            if($request->per_page){
                $responseData = $mda_records->paginate((int) $request->per_page);
            }else{
                $responseData = $mda_records->paginate(10);
            }

        }catch (Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@showSingleMda'));
        return $res;
    }

    public function getReportByAssessmentCollection(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $assessmentData = [];

        $request->validate([
            'per_page'=>['nullable','integer'],
            'date_from'=>['nullable','date'],
            'date_to'=>['nullable','date','after:date_from'],
            'mda_id'=>['nullable','integer','exists:m_d_a_types,id'],
            'mda_name'=>['nullable','string'],
        ]);


        $mdaNameSearch = $request->mda_name;

        if (!$request->date_to || Carbon::parse($request->date_to)->isFuture())
            $request->merge(['date_to' => Carbon::now()->format('Y-m-d H:i:s')]);
        if (!$request->date_from)
            $request->merge(['date_from' => Carbon::now()->subDays(7)->startOfDay()->format('Y-m-d H:i:s')]);
        if (!is_null($request->date_from) && !is_null($request->date_to) && $request->date_from == $request->date_to){
            $request->merge(['date_from' => Carbon::parse($request->date_from)->startOfDay()->format('Y-m-d H:i:s')]);
            $request->merge(['date_to' => Carbon::parse($request->date_to)->endOfDay()->format('Y-m-d H:i:s')]);
        }



        $query = [];
        if ($request->filled('mda_id')){
            $query = array_merge($query,['mda_id' => $request->mda_id]);
        }

        try {
            $date_filter_from = Carbon::parse($request->date_from)->format('Y-m-d H:i:s');
            $date_filter_to = Carbon::parse($request->date_to)->endOfDay()->format('Y-m-d H:i:s');
            $data = DB::table("m_d_a_item_mappings")->where($query)
                ->leftJoin("m_d_a_assessment_records","m_d_a_assessment_records.item_to_mda_mapping_id","m_d_a_item_mappings.id")
                ->leftJoin("revenue_types","revenue_types.id","m_d_a_assessment_records.revenue_type_id")
                ->leftJoin("m_d_a_types","m_d_a_types.id","m_d_a_item_mappings.mda_id")
                ->select(
                    DB::raw("SUM(m_d_a_assessment_records.amount_paid) as transaction_amount"),
                    DB::raw("SUM(m_d_a_assessment_records.tax_base_amount) as tax_base_amount"),
//                    DB::raw("m_d_a_assessment_records.amount_paid as transaction_amount"),
//                    DB::raw("m_d_a_assessment_records.tax_base_amount as tax_base_amount"),
                    "m_d_a_types.mda_name",
                    "m_d_a_item_mappings.mda_id",
                    "item_to_mda_mapping_id",
                    "revenue_types.revenue_type as revenueName",
                    "revenue_types.id as revenueTypeID",
                    "m_d_a_assessment_records.created_at as created_at",
                    'm_d_a_types.mda_ref_no as mda_ref_no',

                )
                ->addSelect(DB::raw("'$date_filter_from' AS filter_date_from"))
                ->addSelect(DB::raw("'$date_filter_to' AS filter_date_to"))
                ->groupBy("item_to_mda_mapping_id")
                ->orderBy('m_d_a_assessment_records.created_at', 'desc')
                ->whereBetween('m_d_a_assessment_records.created_at',[$request->date_from,Carbon::parse($request->date_to)->addHours(12)->format('Y-m-d H:i:s')]);
            Cache::put('collection_date_from', $date_filter_from, 21600);
            Cache::put('collection_date_to', $date_filter_to, 21600);

            if ($request->mda_name) {
                $data->where('m_d_a_types.mda_name', 'LIKE', "%" . $mdaNameSearch . "%");
            }
            if($data->count()){
                if($request->per_page){
                    $data = $data->paginate((int)$request->per_page);
                }else {
                    $data = $data->paginate(10);
                }
                $status = true;
                $responseMessage = "Query Ok";
                $revolvingAmount =0;
                $data = collect($data)->toArray();
                $responseData = $data;
                foreach($data['data'] as $assessment){
                    $tax_base_amount = $assessment->tax_base_amount;
                    $igrAmount =0;
                    $collectorsAmount=0;
                    $amountPaid = 0;
                    if($assessment->revenueTypeID == 1){
                        $collectorsAmount = 0.1 * $tax_base_amount;
                        $igrAmount = $tax_base_amount - $collectorsAmount;
                        $amountPaid += $assessment->transaction_amount;
                    }if($assessment->revenueTypeID == 2){
                        $revolvingAmount += $tax_base_amount;
                        $amountPaid += $assessment->transaction_amount;
                    }
                    if($assessment->revenueTypeID == 3){
                        $collectorsAmount = 0.1 * $assessment->tax_base_amount;
                        $remainingBalance = $tax_base_amount - $collectorsAmount;
                        $igrBalance = 0.1 * $remainingBalance;
                        $revolvingBalance = $remainingBalance - $igrBalance;
                        $igrAmount = $igrBalance;
                        $revolvingAmount += $revolvingBalance;
                        $amountPaid += $assessment->transaction_amount;
                    }

                    $assessmentData[] = [
                        "mda_name" => $assessment->mda_name,
                        "mda_id" => $assessment->mda_id,
                        "mda_ref_no"=>$assessment->mda_ref_no,
                        "revenueType" => $assessment->revenueName,
                        "totalTransaction" => $collectorsAmount + $igrAmount + $revolvingAmount,
                        "IRG" => $igrAmount,
                        "collector" => $collectorsAmount,
                        "revolving" => $revolvingAmount,
                        "amount_paid" => $amountPaid,
                        "view_id" => $assessment->item_to_mda_mapping_id,
                        "created_at"=>$assessment->created_at,
                        "filter_date_from"=>$assessment->filter_date_from,
                        "filter_date_to"=>$assessment->filter_date_to,
                    ];



                }
                $responseData['data'] = $assessmentData;
            }else{
                $responseMessage = "No Data was found";
            }

        }catch (Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@reportByAssessmentCollection'));
        return $res;
    }

    public function showSingleCollection(Request $request, $id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $assessmentData = [];
        $user = User::find(auth()->id());
        $request->item_to_mda_mapping_id = $id;
        $request->validate([
            'per_page'=>['nullable','integer'],
            'taxpayer_id'=>['nullable','string'],
            'taxpayer_name'=>['nullable','string'],
            'item_to_mda_mapping_id'=>['nullable','integer','exists:m_d_a_assessment_records,item_to_mda_mapping_id'],
        ]);
        $taxpayerNameSearch = $request->taxpayer_name;
        $taxpayerIdSearch = $request->taxpayer_id;
        $mda_revenue_stream = RevenueStream::MDAASSESSMENT;
        $query = [
            'item_to_mda_mapping_id' => $id,
        ];
        $taxpayerIdSearch = $request->taxpayer_id;
        $taxpayerNameSearch = $request->taxpayer_name;

        $date_filters = [];
        $date_filters['date_from'] = Cache::get('collection_date_from');
        $date_filters['date_to'] = Cache::get('collection_date_to');

        try {
            $data = DB::table('m_d_a_assessment_records')->where($query)
                ->leftJoin('revenue_types','revenue_types.id','m_d_a_assessment_records.revenue_type_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'm_d_a_assessment_records.taxpayer_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'm_d_a_assessment_records.taxpayer_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'm_d_a_assessment_records.business_id')
                ->leftJoin('transactions as trans1', function ($join) use ($mda_revenue_stream,$date_filters){
                    $join->on('trans1.corporate_id','=','corporates.id');
                    $join->on('trans1.revenue_stream','=',DB::raw($mda_revenue_stream));
                    $join->on('trans1.created_at','>=',DB::raw("'".Carbon::parse($date_filters['date_from'])->subMinutes(1)->format('Y-m-d H:i:s')."'"));
                    $join->on('trans1.created_at','<=',DB::raw("'".Carbon::parse($date_filters['date_to'])->addMinutes(1)->format('Y-m-d H:i:s')."'"));

                })
                ->leftJoin('transactions as trans2', function ($join2) use ($mda_revenue_stream,$date_filters){
                    $join2->on('trans2.individual_id','=','individuals.id');
                    $join2->on('trans2.revenue_stream','=',DB::raw($mda_revenue_stream));
                    $join2->on('trans1.created_at','>=',DB::raw("'".Carbon::parse($date_filters['date_from'])->subMinutes(1)->format('Y-m-d H:i:s')."'"));
                    $join2->on('trans1.created_at','<=',DB::raw("'".Carbon::parse($date_filters['date_to'])->addMinutes(1)->format('Y-m-d H:i:s')."'"));
                })
                ->select(
                    'm_d_a_assessment_records.id',
                    DB::raw("m_d_a_assessment_records.tax_base_amount as amount_assessed"),
                    DB::raw("m_d_a_assessment_records.amount_paid as amount_paid"),
                    'm_d_a_assessment_records.taxpayer_id as taxpayer_id',
                    'businesses.business_name',
                    "revenue_types.revenue_type as revenueName",
                    "revenue_types.id as revenueTypeID",
                    "m_d_a_assessment_records.updated_at as transaction_date",
                    DB::raw('(
                    CASE
                    WHEN individuals.first_name is null THEN corporates.company_name
                    WHEN corporates.company_name is null THEN CONCAT(individuals.first_name," ",individuals.surname)
                    END
                ) AS taxpayer_name'),
                    DB::raw('(
                    CASE
                    WHEN trans1.corporate_id is null THEN trans2.transaction_ref
                    WHEN trans2.individual_id is null THEN trans1.transaction_ref
                    END
                ) AS transaction_id'),
                )
//                ->groupBy('item_to_mda_mapping_id')
                ->where('m_d_a_assessment_records.amount_paid', '>', 0)
                ->whereBetween('m_d_a_assessment_records.created_at',[$date_filters['date_from'],$date_filters['date_to']])
                ->orderBy('m_d_a_assessment_records.updated_at', 'desc');

            if ($request->taxpayer_id){
                $data->where('m_d_a_assessment_records.taxpayer_id', 'LIKE', "%". $taxpayerIdSearch . "%");
            }
            if ($request->taxpayer_name) {
                $data->where(function ($q) use ($taxpayerNameSearch){
                    $q->where('individuals.first_name', 'LIKE', "%" . $taxpayerNameSearch . "%")
                        ->orWhere('individuals.surname', 'LIKE', "%" . $taxpayerNameSearch . "%")
                        ->orWhere('corporates.company_name', 'LIKE', "%" . $taxpayerNameSearch . "%")
                        ->orWhere(function ($q) use ($taxpayerNameSearch){

                            // use binding for raw queries
                            $q->orWhereRaw("? LIKE CONCAT(individuals.first_name, '%') OR ? LIKE CONCAT(individuals.surname, '%')")
                                ->setBindings([
                                    $taxpayerNameSearch,
                                    $taxpayerNameSearch
                                ]);
                        });
                });

            }
//            $data->where("m_d_a_assessment_records.item_payment_status", "!=", 1);

            if($data->count() > 0){
                if($request->per_page){
                    $data = $data->paginate((int)$request->per_page);
                }else {
                    $data = $data->paginate(10);
                }
                $status = true;
                $responseMessage = "Query Ok";
                $revolvingAmount = 0;
                $data = collect($data)->toArray();
                $responseData = $data;
                // return $data['data'];
                foreach($data['data'] as $assessment){
                    $tax_base_amount = $assessment->amount_paid;
                    $igrAmount =0;
                    $collectorsAmount=0;
                    if($assessment->revenueTypeID == 1){
                        $collectorsAmount = round(0.1 * $tax_base_amount, 2);
                        $igrAmount = $tax_base_amount - $collectorsAmount;
                    }if($assessment->revenueTypeID == 2){
                        $revolvingAmount = $tax_base_amount;
                    }
                    if($assessment->revenueTypeID == 3){
                        $collectorsAmount = round(0.1 * $assessment->tax_base_amount, 2);
                        $remainingBalance = $tax_base_amount - $collectorsAmount;
                        $igrBalance = round(0.1 * $remainingBalance, 2);
                        $revolvingBalance = $remainingBalance - $igrBalance;
                        $igrAmount = $igrBalance;
                        $revolvingAmount = $revolvingBalance;
                    }

                    $assessmentData[] = [
                        "revenueType" => $assessment->revenueName,
                        "payer_id" => $assessment->taxpayer_id,
                        "payer_name" => $assessment->taxpayer_name,
                        "amount_paid" => $assessment->amount_paid,
                        "IRG" => $igrAmount,
                        "collector" => $collectorsAmount,
                        "revolving" => $revolvingAmount,
                        "total_transaction" => $collectorsAmount + $igrAmount + $revolvingAmount,
                        // "transaction_id" => $assessment->transaction_id,
                        "transaction_date" => $assessment->transaction_date
                    ];

                }

                $responseData['data'] = $assessmentData;
            }else{
                $responseMessage = "No Data was found";
            }


        }catch(Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@reportByAssessmentCollection'));
        return $res;
    }

    public function getReportByMdaAssessment(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;

        if (!$request->date_to || Carbon::parse($request->date_to)->isFuture())
            $request->merge(['date_to' => Carbon::now()->format('Y-m-d H:i:s')]);
        if (!$request->date_from)
            $request->merge(['date_from' => Carbon::now()->subDays(7)->startOfDay()->format('Y-m-d H:i:s')]);
        if (!is_null($request->date_from) && !is_null($request->date_to) && $request->date_from == $request->date_to){
            $request->merge(['date_from' => Carbon::parse($request->date_from)->startOfDay()->format('Y-m-d H:i:s')]);
            $request->merge(['date_to' => Carbon::parse($request->date_to)->endOfDay()->format('Y-m-d H:i:s')]);
        }

        $responseData = [];

        $request->validate([
            'per_page'=>['nullable','integer'],
            'date_from'=>['nullable','date'],
            'date_to'=>['nullable','date','after:date_from'],
            'mda_id'=>['nullable','integer','exists:m_d_a_types,id'],
        ]);
        $query = [];
        if ($request->filled('mda_id')){
            $query = array_merge($query,['m_d_a_assessments.mda_id' => $request->mda_id]);
        }
        $mdaNameSearch = '';
        if ($request->filled('mda_name')){
            $mdaNameSearch = $request->mda_name;
        }

        try {
            $date_filter_from = Carbon::parse($request->date_from)->format('Y-m-d H:i:s');
            $date_filter_to = Carbon::parse($request->date_to)->endOfDay()->format('Y-m-d H:i:s');
            $mdas = DB::table("m_d_a_assessments")->where($query)
                ->whereBetween('m_d_a_assessments.date_generated',[$request->date_from,Carbon::parse($request->date_to)->addHours(12)->format('Y-m-d H:i:s')]);
            Cache::put('filter_mdaa_date_from', $request->date_from, 21600);
            Cache::put('filter_mdaa_date_to', $request->date_to, 21600);

            if ($request->mda_name)
                $mdas->where('m_d_a_types.mda_name', 'LIKE', "%" . $mdaNameSearch . "%");

            $mdas->leftJoin('m_d_a_types','m_d_a_types.id','m_d_a_assessments.mda_id')
                ->leftJoin('m_d_a_assessment_records','m_d_a_assessment_records.mda_assessment_id','m_d_a_assessments.mda_assessment_id')
                ->select(
                    'm_d_a_assessments.mda_id as mda_id_old',
                    'm_d_a_assessments.mda_assessment_id',
                    'm_d_a_types.mda_ref_no as entity_code',
                    'm_d_a_types.mda_name',
                    'm_d_a_assessments.date_generated',
                    'm_d_a_assessment_records.item_to_mda_mapping_id as mda_id',
                    DB::raw('SUM(m_d_a_assessments.amount_to_pay_as_tax) AS total_assessment'),
                    DB::raw('SUM(m_d_a_assessments.balance) AS balance'),
                    DB::raw('SUM(m_d_a_assessments.amount_paid) AS total_payment'),

                )
                ->addSelect(DB::raw("'$date_filter_from' AS filter_date_from"))
                ->addSelect(DB::raw("'$date_filter_to' AS filter_date_to"))
                ->orderBy('m_d_a_assessment_records.created_at', 'desc')
                ->groupBy('mda_id');


            if ($mdas->count() > 0){
                $status = true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }

            if($request->per_page){
                $responseData = $mdas->paginate((int) $request->per_page);
            }else{
                $responseData = $mdas->paginate(10);
            }


//            $responseData['filters'] = [$request->all()];

        }catch (Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@reportByMdaAssessment'));
        return $res;

    }

    public function showSingleMdaAssessment(Request $request, $id) //by revenue head
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $request->mda_id = $id;
        $request->validate([
            'per_page'=>['nullable','integer'],
            'page'=>['nullable','integer'],
            'mda_id'=>['integer'],
            'revenue_head_name'=>['nullable','string']
        ]);

        $query = [
            'mda_id' => $id,
        ];
        $query2 = [
            'm_d_a_item_mappings.id' => $id,
        ];

        $records = [];

        try {
            $date_range = [];

            $revenueHeadNameSearch = '';
            if ($request->filled('revenue_head_name')){
                $revenueHeadNameSearch = $request->revenue_head_name;
            }

            $date_range['from'] = Cache::get('filter_mdaa_date_from');
            $date_range['to'] = Cache::get('filter_mdaa_date_to');
            $use = [];
            $mda_records = DB::table('m_d_a_item_mappings')
                ->where($query2)
                ->leftJoin('m_d_a_assessment_records', 'm_d_a_assessment_records.item_to_mda_mapping_id', 'm_d_a_item_mappings.id')
                ->leftJoin('m_d_a_assessments', 'm_d_a_assessments.mda_assessment_id', 'm_d_a_assessment_records.mda_assessment_id');
            $rec = collect($mda_records->get())->toArray();
            if (count($rec))
                foreach ($rec as $re)
                    $use[] = $re->mda_id;

            $mdas = DB::table("m_d_a_assessments")->whereIn('m_d_a_assessments.mda_id',$use);
            if ($date_range['from'] != null)
                $mdas->whereBetween('m_d_a_assessments.date_generated',[$date_range['from'],$date_range['to']]);
            $mdas->leftJoin('m_d_a_types','m_d_a_types.id','m_d_a_assessments.mda_id')
                ->leftJoin('m_d_a_assessment_records','m_d_a_assessment_records.mda_assessment_id','m_d_a_assessments.mda_assessment_id')

                ->leftJoin('m_d_a_item_mappings', 'm_d_a_item_mappings.id', '=', 'm_d_a_assessment_records.item_to_mda_mapping_id')
                ->leftJoin('m_d_a_computations', 'm_d_a_computations.id', '=', 'm_d_a_item_mappings.computation_id')
                ->leftJoin('m_d_a_frequencies', 'm_d_a_frequencies.id', '=', 'm_d_a_item_mappings.frequency_id')
                ->leftJoin('revenue_types', 'revenue_types.id', '=', 'm_d_a_item_mappings.revenue_type_id')
                ->leftJoin('m_d_a_revenue_subhead_items', 'm_d_a_revenue_subhead_items.id', '=', 'm_d_a_item_mappings.subhead_item_id')
                ->leftJoin('m_d_a_revenue_sub_heads', 'm_d_a_revenue_sub_heads.id', '=', 'm_d_a_revenue_subhead_items.mda_revenue_subhead_id')
                ->leftJoin('m_d_a_revenue_heads', 'm_d_a_revenue_heads.id', '=', 'm_d_a_revenue_sub_heads.mda_revenue_head_id')
                ->select(
                    'm_d_a_item_mappings.id',
                    'm_d_a_item_mappings.mda_id',
                    'm_d_a_item_mappings.computation_id',
                    'm_d_a_computations.mda_computation_name as mda_computation',
                    'm_d_a_item_mappings.percentage as percentage',
                    'm_d_a_frequencies.mda_frequency',
                    'revenue_types.revenue_type',
                    'm_d_a_revenue_sub_heads.mda_revenue_head_id',
                    'm_d_a_revenue_sub_heads.mda_revenue_rule_name as revenue_subhead',
                    'm_d_a_revenue_heads.mda_revenue_name as revenue_head',
                    'm_d_a_item_mappings.created_at',
                    'm_d_a_assessments.mda_assessment_id',
                    DB::raw('SUM(m_d_a_assessments.amount_to_pay_as_tax) AS total_assessment'),
                    DB::raw('SUM(m_d_a_assessments.amount_paid) AS total_payment'),

                )
                ->groupBy('m_d_a_revenue_sub_heads.mda_revenue_head_id')
                ->where('m_d_a_assessments.amount_paid', '>', 0)
                ->orderBy('m_d_a_assessment_records.created_at', 'desc');

            $mda_records = $mdas;

            if ($request->revenue_head_name)
                $mda_records->where('m_d_a_revenue_heads.mda_revenue_name', 'LIKE', "%" . $revenueHeadNameSearch . "%");

            if ($mda_records->count() > 0){
                $status = true;
                $responseMessage = "Query Ok";

                if($request->per_page){
                    $data = $mda_records->paginate((int) $request->per_page);
                }else{
                    $data = $mda_records->paginate(10);
                }

                $responseData = collect($data)->toArray();

                foreach ($responseData['data'] as $datum){
                    $total_assessment = $datum->total_assessment;
                    if ($datum->computation_id == 2){
                        $total_assessment = $total_assessment * ($datum->percentage/100);
                    }
                    $records[] = [
                        "mda_id_old" => $datum->mda_id,
                        "mapping_id" => $datum->id,
                        "mda_revenue_head_id" => $datum->mda_revenue_head_id,
                        "created_at" => $datum->created_at,
//                        "mda_frequency" => $datum->mda_frequency,
                        "revenue_type" => $datum->revenue_type,
                        "revenue_head" => $datum->revenue_head,
//                        "revenue_subhead" => $datum->revenue_subhead,
                        "total_assessment" => $total_assessment,
                        "total_payment" => $datum->total_payment,
                        "total_balance" => (double)$total_assessment - (double)$datum->total_payment,
                        "mda_id" => $datum->mda_assessment_id
                    ];
                }
                $responseData['data'] = $records;

            }else{
                $responseMessage = "No Data was found";
            }

        }catch (Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@showSingleMdaAssessment'));
        return $res;
    }

    public function showSingleMdaAssessmentSubhead(Request $request, $mda_id, $mda_head_id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $request->mda_id = $mda_id;
        $request->mda_head_id = $mda_head_id;
        $request->validate([
            'per_page'=>['nullable','integer'],
            'page'=>['nullable','integer'],
//            'mda_id'=>['integer'],
            'mda_head_id'=>['integer'],
            'revenue_subhead_name'=>['nullable','string']
        ]);

        $query = [
            'mda_assessment_id' => $mda_id,
        ];
        $date_range = [];
        $date_range['from'] = Cache::get('filter_mdaa_date_from');
        $date_range['to'] = Cache::get('filter_mdaa_date_to');

        $records = [];

        try {

            $revenueSubheadNameSearch = '';
            if ($request->filled('revenue_subhead_name')){
                $revenueSubheadNameSearch = $request->revenue_subhead_name;
            }

            $mda_records = DB::table('m_d_a_assessment_records')
                ->where($query)
                ->whereBetween('m_d_a_assessment_records.created_at',[$date_range['from'],$date_range['to']])
                ->leftJoin('m_d_a_item_mappings', 'm_d_a_item_mappings.id', '=', 'm_d_a_assessment_records.item_to_mda_mapping_id')
                ->leftJoin('m_d_a_computations', 'm_d_a_computations.id', '=', 'm_d_a_item_mappings.computation_id')
                ->leftJoin('m_d_a_frequencies', 'm_d_a_frequencies.id', '=', 'm_d_a_item_mappings.frequency_id')
                ->leftJoin('revenue_types', 'revenue_types.id', '=', 'm_d_a_item_mappings.revenue_type_id')
                ->leftJoin('m_d_a_revenue_subhead_items', 'm_d_a_revenue_subhead_items.id', '=', 'm_d_a_item_mappings.subhead_item_id')
                ->leftJoin('m_d_a_revenue_sub_heads', function ($join) use ($mda_head_id){
                    $join->on('m_d_a_revenue_sub_heads.id', '=', 'm_d_a_revenue_subhead_items.mda_revenue_subhead_id');
                    $join->on('m_d_a_revenue_sub_heads.mda_revenue_head_id', '=', DB::raw($mda_head_id));
                })
                ->leftJoin('m_d_a_revenue_heads', 'm_d_a_revenue_heads.id', '=', 'm_d_a_revenue_sub_heads.mda_revenue_head_id')
                ->where('m_d_a_revenue_sub_heads.mda_revenue_head_id','!=', 'NULL')
//                ->leftJoin('transactions as trans1', 'trans1.corporate_id', 'm_d_a_assessment_records.taxpayer_id')
//                ->leftJoin('transactions as trans2', 'trans2.individual_id', 'm_d_a_assessment_records.taxpayer_id')
                ->select(
                    'm_d_a_item_mappings.id',
                    'm_d_a_item_mappings.mda_id',
                    'm_d_a_item_mappings.computation_id',
                    'm_d_a_computations.mda_computation_name as mda_computation',
                    'm_d_a_item_mappings.percentage as percentage',
                    'm_d_a_frequencies.mda_frequency',
                    'revenue_types.revenue_type',
                    'm_d_a_revenue_sub_heads.mda_revenue_head_id',
                    'm_d_a_revenue_sub_heads.id as revenue_subhead_id',
                    'm_d_a_revenue_sub_heads.mda_revenue_subhead_code as revenue_subhead_item_code',
                    'm_d_a_revenue_sub_heads.mda_revenue_rule_name as revenue_subhead',
                    'm_d_a_revenue_heads.mda_revenue_name as revenue_head',
                    'm_d_a_item_mappings.created_at',
                    DB::raw('m_d_a_assessment_records.tax_base_amount as total_assessment'),
                    DB::raw('m_d_a_assessment_records.amount_paid as total_payment'),
                    'm_d_a_assessment_records.mda_assessment_id'
//                    DB::raw('SUM(m_d_a_item_mappings.tax_base_amount) - SUM(m_d_a_item_mappings.tax_amount)) as total_balance'),
                );

            if ($request->revenue_subhead_name)
                $mda_records->where('m_d_a_revenue_sub_heads.mda_revenue_rule_name', 'LIKE', "%" . $revenueSubheadNameSearch . "%");

            $mda_records
                ->where('m_d_a_assessment_records.amount_paid', '>', DB::raw(0))
                ->groupBy('m_d_a_revenue_sub_heads.id')
                ->orderBy('m_d_a_assessment_records.created_at', 'desc');


            if ($mda_records->count() > 0){
                $status = true;
                $responseMessage = "Query Ok";

                if($request->per_page){
                    $data = $mda_records->paginate((int) $request->per_page);
                }else{
                    $data = $mda_records->paginate(10);
                }

                $responseData = collect($data)->toArray();

                foreach ($responseData['data'] as $datum){
                    $total_assessment = $datum->total_assessment;
                    if ($datum->computation_id == 2){
                        $total_assessment = $total_assessment * ($datum->percentage/100);
                    }
                    $records[] = [
                        "mda_old_id" => $datum->mda_id,
                        "mda_id" => $datum->mda_assessment_id,
                        "mapping_id" => $datum->id,
                        "mda_revenue_head_id" => $datum->mda_revenue_head_id,
                        "created_at" => $datum->created_at,
//                        "mda_frequency" => $datum->mda_frequency,
                        "revenue_type" => $datum->revenue_type,
//                        "revenue_head" => $datum->revenue_head,
                        "revenue_subhead" => $datum->revenue_subhead,
                        "revenue_subhead_id" => $datum->revenue_subhead_id,
                        "revenue_subhead_item_code" => $datum->revenue_subhead_item_code,
                        "total_assessment" => $total_assessment,
                        "total_payment" => $datum->total_payment,
                        "total_balance" => (double)$total_assessment - (double)$datum->total_payment
                    ];
                }
                $responseData['data'] = $records;

            }else{
                $responseMessage = "No Data was found";
            }

        }catch (Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@showSingleMdaAssessmentSubhead'));
        return $res;
    }

    public function showSingleMdaAssessmentSubheadItems(Request $request, $mda_id, $mda_head_id, $mda_subhead_id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $request->mda_id = $mda_id;
        $request->mda_head_id = $mda_head_id;
        $request->mda_subhead_id = $mda_subhead_id;
        $request->validate([
            'per_page'=>['nullable','integer'],
            'page'=>['nullable','integer'],
            'mda_id'=>['integer'],
            'mda_head_id'=>['integer'],
            'mda_subhead_id'=>['integer'],
            'item_name'=>['nullable','string']
        ]);

        $query = [
            'mda_id' => $mda_id,
        ];
        $query2 = [
            'mda_revenue_subhead_id' => $mda_subhead_id,
        ];
        $date_range = [];
        $date_range['from'] = Cache::get('filter_mdaa_date_from');
        $date_range['to'] = Cache::get('filter_mdaa_date_to');


        $records = [];

        try {

            $revenueItemNameSearch = '';
            if ($request->filled('item_name')){
                $revenueItemNameSearch = $request->item_name;
            }

//            $mda_records = DB::table('m_d_a_revenue_subhead_items')
//                ->where($query2)
//                ->leftJoin('m_d_a_revenue_sub_heads', function ($join) use ($mda_head_id, $mda_subhead_id){
//                    $join->on('m_d_a_revenue_sub_heads.id', '=', DB::raw($mda_subhead_id));
//                    $join->on('m_d_a_revenue_sub_heads.mda_revenue_head_id', '=', DB::raw($mda_head_id));
//                })
//                ->leftJoin('m_d_a_assessment_records',function ($join) use ($mda_id,$date_range){
//                    $join->on('m_d_a_assessment_records.revenue_type_id','=','m_d_a_revenue_subhead_items.revenue_type_id');
//                    $join->on('m_d_a_assessment_records.mda_assessment_id','=',DB::raw($mda_id));
//                    $join->on('m_d_a_assessment_records.created_at','>=',DB::raw("'".$date_range['from']."'"));
//                    $join->on('m_d_a_assessment_records.created_at','<=',DB::raw("'".$date_range['to']."'"));
//                })
//                ->leftJoin('m_d_a_assessments', 'm_d_a_assessments.mda_assessment_id', '=', 'm_d_a_assessment_records.mda_assessment_id')
//                ->leftJoin('invoices', 'invoices.mda_assessment_id', '=', 'm_d_a_assessments.id')
//                ->leftJoin('m_d_a_revenue_heads', 'm_d_a_revenue_heads.id', '=', 'm_d_a_revenue_sub_heads.mda_revenue_head_id')
//                ->where('m_d_a_revenue_sub_heads.mda_revenue_head_id','!=', 'NULL')
//                ->select(
//                    'm_d_a_assessment_records.id',
//                    'm_d_a_assessments.mda_id aS mda_id',
//                    'm_d_a_assessment_records.id as item_record_id',
//                    'm_d_a_revenue_sub_heads.mda_revenue_head_id',
//                    'm_d_a_revenue_sub_heads.id as revenue_subhead_id',
//                    'm_d_a_assessment_records.created_at',
//                    'm_d_a_revenue_subhead_items.mda_revenue_subhead_item_name as item_name',
//                    'm_d_a_revenue_subhead_items.id as item_id',
//                    'm_d_a_assessment_records.revenue_type_id as revenueTypeId',
//                    DB::raw("m_d_a_assessment_records.tax_base_amount"),
//                    DB::raw("Round(m_d_a_assessment_records.tax_base_amount - m_d_a_assessment_records.amount_paid,2) as total_due"),
//                    DB::raw("Round(m_d_a_assessment_records.tax_base_amount,2) as total_assessment"),
//                    DB::raw('m_d_a_assessment_records.amount_paid as total_payment'),
//                );
            $invoice_numbers = [];
            $recs = DB::table('m_d_a_revenue_subhead_items')
                ->where($query2)
                ->leftJoin('m_d_a_assessment_records',function ($join) use ($mda_id,$date_range){
                    $join->on('m_d_a_assessment_records.revenue_type_id','=','m_d_a_revenue_subhead_items.revenue_type_id');
                    $join->on('m_d_a_assessment_records.mda_assessment_id','=',DB::raw($mda_id));
                    $join->on('m_d_a_assessment_records.created_at','>=',DB::raw("'".$date_range['from']."'"));
                    $join->on('m_d_a_assessment_records.created_at','<=',DB::raw("'".$date_range['to']."'"));
                })
                ->leftJoin('m_d_a_assessments', 'm_d_a_assessments.mda_assessment_id', '=', 'm_d_a_assessment_records.mda_assessment_id')
                ->leftJoin('invoices', 'invoices.mda_assessment_id', '=', 'm_d_a_assessments.id')
                ->distinct()
                ->select(
                    'invoices.id',
                    'invoices.invoice_number',
                )
                ->get();
            if (count($recs)){
                foreach ($recs as $rec)
                    $invoice_numbers[] = $rec->invoice_number;
            }
            $invoiceRecords = DB::table("invoices")->whereIn('invoice_number',$invoice_numbers)
                ->select(
                    "invoices.payer_id as taxpayerID",
                    "invoices.assessment_id",
                    "invoices.reassessment_id",
                    "invoices.wht_assessment_id",
                    "invoices.mda_assessment_id",
                    "invoices.direct_assessment_id",
                    "invoices.stamp_duty_assessment_id",
                    "invoices.capital_gain_assessment_id",
                    "invoices.land_use_charge_assessment_id",
                    "invoices.business_premise_assessment_id",
                    "invoices.id as invoiceID",
                    "invoices.invoice_number as invoiceNumber",
                    "invoices.payment_status as paymentStatus",
                    "invoices.amount_due as amountDue",
                    "invoices.amount_paid as amountPaid",
                    "invoices.description as description",
                    "invoices.email as emailAddress",
                    "invoices.phone_number as phoneNumber",
                )->get();
            if ($invoiceRecords) {
                foreach($invoiceRecords as $invoiceData){
                    if ($invoiceData->mda_assessment_id !==0 && $invoiceData->mda_assessment_id !==null) {
                        $revenueStreams = MDAAssessment::where(['id'=>$invoiceData->mda_assessment_id])->pluck('mda_assessment_id');
                        $revenueStreamItem = DB::table("m_d_a_assessment_records")
                            ->whereIn('m_d_a_assessment_records.mda_assessment_id',$revenueStreams)
                            ->leftJoin('m_d_a_revenue_subhead_items','m_d_a_revenue_subhead_items.id','m_d_a_assessment_records.mda_assessment_type_id')

                            ->leftJoin('m_d_a_revenue_sub_heads','m_d_a_revenue_sub_heads.id','m_d_a_revenue_subhead_items.mda_revenue_subhead_id')

                            ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')

                            ->leftJoin('m_d_a_assessments','m_d_a_assessments.mda_assessment_id','m_d_a_assessment_records.mda_assessment_id')
                            ->leftJoin('invoices','invoices.mda_assessment_id','m_d_a_assessments.id')
                            ->select(
                                DB::raw("Round(m_d_a_assessment_records.tax_base_amount - m_d_a_assessment_records.amount_paid,2) as itemAmountDue"),
                                "m_d_a_assessment_records.amount_paid as itemAmountPaid",
                                "m_d_a_assessment_records.tax_base_amount as total_assessment",
                                "m_d_a_assessment_records.created_at as created_at",
                                "m_d_a_revenue_heads.id as mda_revenue_head_id",
                                "m_d_a_revenue_sub_heads.id as revenue_subhead_id",
                                "m_d_a_assessments.mda_id as mda_id",
                                "m_d_a_assessment_records.id as item_id",
                                "m_d_a_revenue_subhead_items.mda_revenue_subhead_item_name as item_name",
                                "m_d_a_assessment_records.revenue_type_id as revenueTypeId",
                                "invoices.id as invoiceId",
                            )->addSelect(DB::raw("'true' as isMDA"));

                        if ($revenueStreamItem->count() > 0){
                            $status = true;
                            $responseMessage = "Query Ok";

                            if($request->per_page){
                                $data = $revenueStreamItem->paginate((int) $request->per_page);
                            }else{
                                $data = $revenueStreamItem->paginate(10);
                            }

                            $responseData = collect($data)->toArray();

                            foreach ($responseData['data'] as $datum){

                                $records[] = [
                                    "invoice_id" => $datum->invoiceId,
                                    "assessment_id" => $datum->item_id,
                                    "mda_id" => $datum->mda_id,
                                    "mda_revenue_head_id" => $datum->mda_revenue_head_id,
                                    "created_at" => $datum->created_at,
                                    "revenue_subhead_id" => $datum->revenue_subhead_id,
                                    "item_name" => $datum->item_name,
                                    "item_id" => $datum->item_id,
                                    "total_assessment" => $datum->total_assessment,
                                    "total_payment" => $datum->itemAmountPaid,
                                    "total_balance" => $datum->itemAmountDue
                                ];
                            }
                            $responseData['data'] = $records;

                        }else{
                            $responseMessage = "No Data was found";
                        }
                    }
                }
            }

        }catch (Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@showSingleMdaAssessmentSubheadItems'));
        return $res;
    }

    public function showSingleMdaAssessmentSubheadTransactions(Request $request, $mda_id, $mda_head_id, $mda_subhead_id, $item_id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $request->mda_id = $mda_id;
        $request->mda_head_id = $mda_head_id;
        $request->mda_subhead_id = $mda_subhead_id;
        $request->validate([
            'per_page'=>['nullable','integer'],
            'page'=>['nullable','integer'],
            'mda_id'=>['integer'],
            'mda_head_id'=>['integer'],
            'mda_subhead_id'=>['integer'],
            'taxpayer_id'=>['nullable','string'],
            'taxpayer_name'=>['nullable','string'],
        ]);

        $query = [
            'mda_id' => $mda_id,
        ];

        $records = [];

        try {
            $range = [];
            $date_range = [];
            $mda_revenue_stream = RevenueStream::MDAASSESSMENT;

            $taxpayerIdSearch = '';
            $taxpayerNameSearch = '';
            if ($request->filled('taxpayer_id')){
                $taxpayerIdSearch = $request->taxpayer_id;
            }
            if ($request->filled('taxpayer_name')){
                $taxpayerNameSearch = $request->taxpayer_name;
            }
            $date_range['from'] = Cache::get('filter_mdaa_date_from')??null;
            $date_range['to'] = Cache::get('filter_mdaa_date_to')??null;
            if ($date_range['to']){
                $date_range['to'] = Carbon::parse($date_range['to'])->addHour()->format('Y-m-d');
                $date_range['from'] = Carbon::parse($date_range['from'])->subHour()->format('Y-m-d');
            }

            $mda_assessments = DB::table("m_d_a_assessments")->where($query);
            if ($date_range['from']){
                $mda_assessments->whereBetween('m_d_a_assessments.date_generated',[$date_range['from'] ,$date_range['to']]);
            }
            $mda_assessment_ids = $mda_assessments->distinct()->pluck('mda_assessment_id');
            $mda_assessment_dates = $mda_assessments->pluck('date_generated');

            $mda_records = DB::table('m_d_a_assessment_records')
                ->where('m_d_a_assessment_records.id',$item_id)
                ->leftJoin('m_d_a_item_mappings', 'm_d_a_item_mappings.id', '=', 'm_d_a_assessment_records.item_to_mda_mapping_id')
                ->leftJoin('m_d_a_computations', 'm_d_a_computations.id', '=', 'm_d_a_item_mappings.computation_id')
                ->leftJoin('m_d_a_frequencies', 'm_d_a_frequencies.id', '=', 'm_d_a_item_mappings.frequency_id')
                ->leftJoin('revenue_types', 'revenue_types.id', '=', 'm_d_a_item_mappings.revenue_type_id')
                ->leftJoin('m_d_a_revenue_subhead_items', 'm_d_a_revenue_subhead_items.id', '=', 'm_d_a_item_mappings.subhead_item_id')
                ->leftJoin('m_d_a_revenue_sub_heads', function ($join) use ($mda_head_id, $mda_subhead_id){
                    $join->on('m_d_a_revenue_sub_heads.id', '=', DB::raw($mda_subhead_id));
                    $join->on('m_d_a_revenue_sub_heads.mda_revenue_head_id', '=', DB::raw($mda_head_id));
                })
                ->leftJoin('m_d_a_revenue_heads', 'm_d_a_revenue_heads.id', '=', 'm_d_a_revenue_sub_heads.mda_revenue_head_id')
                ->where('m_d_a_revenue_sub_heads.mda_revenue_head_id','!=', 'NULL')
                ->where('m_d_a_revenue_sub_heads.id','=', DB::raw($mda_subhead_id))
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'm_d_a_assessment_records.taxpayer_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'm_d_a_assessment_records.taxpayer_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'm_d_a_assessment_records.business_id')
                ->leftJoin('transactions as trans1', function ($join) use ($date_range,$mda_revenue_stream){
                    $join->on('trans1.corporate_id','=','m_d_a_assessment_records.taxpayer_id');
                    $join->on('trans1.revenue_stream','=',DB::raw($mda_revenue_stream));
                    $join->on('trans1.created_at','>=',DB::raw("'".$date_range['from']."'"));
                    $join->on('trans1.created_at','<=',DB::raw("'".$date_range['to']."'"));
                })
                ->leftJoin('transactions as trans2', function ($join2) use ($date_range,$mda_revenue_stream){
                    $join2->on('trans2.individual_id','=','m_d_a_assessment_records.taxpayer_id');
                    $join2->on('trans2.revenue_stream','=',DB::raw($mda_revenue_stream));
                    $join2->on('trans2.created_at','>=',DB::raw("'".$date_range['from']."'"));
                    $join2->on('trans2.created_at','<=',DB::raw("'".$date_range['to']."'"));
                })
                ->distinct()
                ->select(
                    'm_d_a_item_mappings.id',
                    'm_d_a_item_mappings.mda_id',
                    'm_d_a_item_mappings.computation_id',
                    'm_d_a_computations.mda_computation_name as mda_computation',
                    'm_d_a_item_mappings.percentage as percentage',
                    'm_d_a_frequencies.mda_frequency',
                    'revenue_types.revenue_type',
                    'm_d_a_revenue_sub_heads.mda_revenue_head_id',
                    'm_d_a_revenue_sub_heads.id as revenue_subhead_id',
                    'm_d_a_revenue_sub_heads.mda_revenue_rule_name as revenue_subhead',
                    'm_d_a_revenue_heads.mda_revenue_name as revenue_head',
                    'm_d_a_assessment_records.id as assessment_id',
                    DB::raw('m_d_a_assessment_records.tax_base_amount AS amount_assessed'),
                    DB::raw('m_d_a_assessment_records.amount_paid AS amount_paid'),
                    'm_d_a_assessment_records.taxpayer_id',
                    'businesses.business_name',
                    'm_d_a_assessment_records.created_at',
                    DB::raw('(
                    CASE
                    WHEN individuals.first_name is null THEN corporates.company_name
                    WHEN corporates.company_name is null THEN CONCAT(individuals.title," ",individuals.first_name," ",individuals.surname)
                    END
                ) AS taxpayer_name'),
                    DB::raw('(
                    CASE
                    WHEN trans1.corporate_id is null THEN trans2.description
                    WHEN trans2.individual_id is null THEN trans1.description
                    END
                ) AS transaction_description'),
                    DB::raw('(
                    CASE
                    WHEN trans1.corporate_id is null THEN trans2.transaction_ref
                    WHEN trans2.individual_id is null THEN trans1.transaction_ref
                    END
                ) AS transaction_id'),
                    DB::raw('(
                    CASE
                    WHEN trans1.corporate_id is null THEN trans2.amount
                    WHEN trans2.individual_id is null THEN trans1.amount
                    END
                ) AS transaction_amount'),
                );

            if ($request->taxpayer_id){
                $mda_records->where('m_d_a_assessment_records.taxpayer_id', 'LIKE', "%". $taxpayerIdSearch . "%");
            }

            if ($request->taxpayer_name) {
                $mda_records->where(function ($q) use ($taxpayerNameSearch){
                    $q->where('individuals.first_name', 'LIKE', "%" . $taxpayerNameSearch . "%")
                        ->orWhere('individuals.surname', 'LIKE', "%" . $taxpayerNameSearch . "%")
                        ->orWhere('corporates.company_name', 'LIKE', "%" . $taxpayerNameSearch . "%")
                        ->orWhere(function ($q) use ($taxpayerNameSearch){

                            // use binding for raw queries
                            $q->orWhereRaw("? LIKE CONCAT(individuals.first_name, '%') OR ? LIKE CONCAT(individuals.surname, '%')")
                                ->setBindings([
                                    $taxpayerNameSearch,
                                    $taxpayerNameSearch
                                ]);
                        });
                });
            }

            $mda_records->orderBy(
                DB::raw('(
                    CASE
                    WHEN trans1.corporate_id is null THEN trans2.created_at
                    WHEN trans2.individual_id is null THEN trans1.created_at
                    END
                )'), 'desc'
            );


            if ($mda_records->count() > 0){
                $status = true;
                $responseMessage = "Query Ok";

                if($request->per_page){
                    $data = $mda_records->paginate((int) $request->per_page);
                }else{
                    $data = $mda_records->paginate(10);
                }

                $responseData = collect($data)->toArray();

                foreach ($responseData['data'] as $datum){
                    $records[] = [
                        "assessment_id" => $datum->assessment_id,
                        "amount_assessed" => $datum->amount_assessed,
                        "amount_paid" => $datum->amount_paid,
                        "taxpayer_id" => $datum->taxpayer_id,
                        "business_name" => $datum->business_name,
                        "created_at" => $datum->created_at,
                        "taxpayer_name" => $datum->taxpayer_name,
                        "transaction_description" => $datum->transaction_description,
                        "transaction_id" => $datum->transaction_id,
                        "transaction_amount" => $datum->transaction_amount,
                        "mapping_id" => $datum->id,
                        "mda_revenue_head_id" => $datum->mda_revenue_head_id,
                        "revenue_type" => $datum->revenue_type,
                        "revenue_subhead_id" => $datum->revenue_subhead_id,
                    ];
                }
                $responseData['data'] = $records;

            }else{
                $responseMessage = "No Data was found";
            }

        }catch (Throwable $exception){
            $responseMessage = 'Error has occurred.';
            $error = LogUtils::errorLog($exception);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAReportsController@showSingleMdaAssessmentSubheadTransactions'));
        return $res;
    }




}



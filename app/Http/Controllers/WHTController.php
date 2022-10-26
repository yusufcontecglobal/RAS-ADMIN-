<?php

namespace App\Http\Controllers;

use App\Http\Requests\whtBulkUploadRequest;
use App\Services\WithHoldingTaxService;
use Illuminate\Http\Request;
use App\Http\Requests\WhtAddAssessmentRequest;
use App\Models\Corporate;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\WHTAssessment;
use App\Models\WHTPaymentType;
use App\Models\WhtUpload;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\AuthUitls;
use App\Services\LogUtils;
use App\Services\SmsUtils;
use App\Services\TokenGenerator;
use App\User;
use Illuminate\Support\Facades\DB;
use Throwable;

class WHTController extends Controller
{
    public $withHoldingTaxService;
    public function __construct(WithHoldingTaxService $withHoldingTaxService)
    {
        $this->withHoldingTaxService = $withHoldingTaxService;
    }

    public function whtBulkUpload(whtBulkUploadRequest $request)
    {
        return   $this->withHoldingTaxService->whtBulkUpload($request);
    }

    public function store(WhtAddAssessmentRequest $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';


        DB::beginTransaction();

        try {
            // $query = [];
            $taxpayerCollector = null;
            $taxpayerContributor = null;
            $amountPaid = 0;
            $collector_taxpayer_id = null;

            if ($request->collector_id == $request->contributor_id) {
                $status = false;
                $responseMessage = "Contributor's ID can not be same as Collector's ID.";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WHT Create Single Transaction'));
                return response()->json($res);
            }


            $user = User::find(auth()->id());
            $request->merge(['tax_office_id' => $user->tax_office_id]);

            if ($user->actingForCorporate()) {
                // $request->merge(['collector_id' => $user->corporate_id]);
                $request->merge(['collector_business_id' => null]);
                $collector_taxpayer_id = $user->corporate->taxpayer_id;
            }

            if ($user->actingForIndividual()) {
                // $request->merge(['collector_id' => $user->individual_id]);
                $request->merge(['collector_business_id' => null]);
                $collector_taxpayer_id = $user->individual->taxpayer_id;
            }

            if ($user->actingForRevenue()) {
                $request->validate(['collector_id' => ['required', 'string'], 'collector_business_id' => ['nullable', 'exists:businesses,id']]);
                $collector_taxpayer_id = $request->collector_id;
            }

            $taxpayerContributor = AssessmentUtils::getTaxpayer($request->contributor_id);
            $taxpayerCollector = AssessmentUtils::getTaxpayer($collector_taxpayer_id);

            if (is_null($taxpayerCollector) || is_null($taxpayerContributor)) {
                $status = false;
                $responseMessage = 'Selected collector/contributor ID is invalid.';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WHT Create Single Transaction'));
                return response()->json($res);
            }

            $request->merge(['contributor_id' => $taxpayerContributor->id]);
            $request->merge(['collector_id' => $taxpayerCollector->id]);


            $validatedData = $request->validated();

            $wHTPaymentType = WHTPaymentType::find($request->wht_payment_type_id);

            $taxAmountDue = 0;
            if ($request->computation_type == WithHoldingTaxService::DISCLOSED) {
                $taxAmountDue = ($wHTPaymentType->rate / 100) * $request->transaction_amount;
            } else {
                $taxAmountDue = $request->wht_amount_due;
                $validatedData['transaction_amount'] = $taxAmountDue; //This is to avoid the null value that this field has when this condition met
            }

            $validatedData['collector_id'] = $request->collector_id;
            $validatedData['collector_business_id'] = $request->collector_business_id;
            $validatedData['contributor_id'] = $request->contributor_id;
            $validatedData['wht_amount_due'] = $taxAmountDue;
            $validatedData['wht_upload_id'] = TokenGenerator::makeWHTUploadID();
            $validatedData['tax_office_id'] = $request->tax_office_id;


            $whtUpload = WhtUpload::create($validatedData);
            $whtUpload = $whtUpload->toArray();
            $whtUpload['collector_taxpayer_id'] = $taxpayerCollector->taxpayer_id;

            $whtUpload2 = $whtUpload;
            $whtUpload2['contributor_taxpayer_id'] = $taxpayerContributor->taxpayer_id;
            $whtUpload2['payment_type'] = $wHTPaymentType->name;

            $assessmentId = TokenGenerator::makeWHTAssessmentID();

            //   create the assessment for this uploads
            $assessment =  WithHoldingTaxService::generateAssessment($whtUpload, $amountPaid, $taxAmountDue, $whtUpload['wht_upload_id'], $assessmentId, $assessmentId);

            //   create the assessment records for this uploads
            $assessmentRecords = WithHoldingTaxService::generateAssessmentRecords($whtUpload2, $assessmentId, $amountPaid, $taxAmountDue, $assessmentId);

            $responseData = $whtUpload;
            $responseData['assessment'] = $assessment;
            $responseData['assessmentRecords'] = $assessmentRecords;

            DB::commit();

            //SEND SMS NOTIFICATION
            $taxpayerIdPrefix = substr($taxpayerCollector->taxpayer_id, 0, 3);
            $indCorpTaxPayer = null;
            if ($taxpayerIdPrefix == "IND") {
                $indCorpTaxPayer = User::where('individual_id', $taxpayerCollector->id)->first();
            } else {
                $indCorpTaxPayer = User::where('corporate_id', $taxpayerCollector->id)->first();
            }
            $invoice = Invoice::where('wht_assessment_id', $assessment->id)->first();
            $assessmentSmsData = array(

                'mobile_number' => $indCorpTaxPayer->phone,
                'template_name' => 'assessment_notification',
                'message_body_substitues' =>  [
                    'taxpayer_name' => $indCorpTaxPayer->name,
                    'taxpayer_id' => $taxpayerCollector->taxpayer_id,
                    'income_stream_name' => 'WHT Assessment',
                    'amount_due' => $assessment->amount_to_pay,
                    'assessment_month_year' => $assessment->date_generated,
                    'invoice_no' => $invoice ? $invoice->invoice_number : "",
                    'due_date' => $assessment->date_generated,
                ],
            );
            SmsUtils::dispatch($assessmentSmsData);
            //END SMS


            $responseMessage = 'WHT Assessment Created.';
            $status = true;
        } catch (Throwable $e) {

            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WHT Create Single Transaction'));

        return response()->json($res);
    }

    public function getWHTDependencies(Request $request)
    {
        return $this->withHoldingTaxService->whtDependencies($request);
    }
    /**
     * get all resource collection
     *
     */
    public function assessmentsList(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
            $request->merge(['tax_office_id' => $user->tax_office_id]);
        }

        if ($user->actingForCorporate()) {
            $request->merge(['collector_id' => $user->corporate_id]);
        }

        if ($user->actingForIndividual()) {
            $request->merge(['collector_id' => $user->individual_id]);
        }



        // query filter
        $query = [];
        $individualQuerySurname = [];
        $individualQueryLastName = [];
        $corporateQuery = [];

        $request->validate([
            'per_page' => 'nullable|integer',
            // 'tax_office_id' => 'nullable|integer',
        ]);

        $assessmentColEqualsData = $request->validate([
            'created_by_app_id' => 'nullable|integer',
        ]);

        
        $assessmentColLikeData = $request->validate([
            'generated_from' => 'nullable|string',
        ]);
        
        $taxpayerColEqualsData = $request->validate([
            'email' => 'nullable|email',
        ]);
        
        $taxpayerColLikeData = $request->validate([
            'taxpayer_name' => 'nullable|string', //company_name, first_name, surname
        ]);
        
        try {
            if($request->filled('taxpayer_id')){
                $request->validate(['taxpayer_id' => 'nullable|string']);
                $query[] = ['wht_assessments.collector_taxpayer_id', '=', $request->taxpayer_id];

            }

            if (!$user->hasRole('revenue_super_admin') &&  !$user->hasRole('executive_chairman')) {
                $query[] = ['wht_assessments.tax_office_id', '=', $request->tax_office_id];
            }

            if ($user->actingForCorporate() || $user->actingForIndividual()) {
                $query[] = ['wht_assessments.collector_id', '=', $request->collector_id];
            }

            foreach ($assessmentColEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['wht_assessments.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($assessmentColLikeData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['wht_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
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


            $assessments = DB::table('wht_assessments')

                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'wht_assessments.collector_taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'wht_assessments.collector_taxpayer_id')

                ->leftJoin('tax_offices', 'tax_offices.id', '=', 'wht_assessments.tax_office_id')
                // ->leftJoin('wht_assessment_records', 'wht_assessment_records.wht_assessment_id', '=', 'wht_assessments.wht_assessment_id')
                ->leftJoin('businesses', 'businesses.id', 'wht_assessments.collector_business_id')
                ->leftJoin('wht_uploads', 'wht_uploads.wht_upload_id', 'wht_assessments.wht_upload_id')
                ->leftJoin('invoices', 'invoices.wht_assessment_id', '=', 'wht_assessments.id')
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'wht_assessments.id',
                    'wht_assessments.date_generated',
                    'wht_assessments.generated_from',
                    'wht_assessments.wht_assessment_id as assessment_id',
                    DB::raw('Round(wht_assessments.amount_to_pay,2) as tax_due'),
                    DB::raw('Round(wht_assessments.amount_paid,2) as amount_paid'),
                    DB::raw('Round(wht_assessments.balance,2) as balance'),
                    'wht_assessments.status',
                    // 'wht_assessments.invoice_id',
                    'wht_assessments.payment_status',
                    'wht_assessments.created_by_app_id',

                    'corporates.company_name as corporate_collector_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',

                    'individuals.first_name as individual_collector_first_name',
                    'individuals.surname as individual_collector_surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',

                    'businesses.business_name as collector_business_name',

                    'invoices.invoice_number',
                    // 'invoices.amount_paid',
                    DB::raw('Round(invoices.amount_due,2) as amount_due'),

                    DB::raw('count(distinct wht_uploads.id) as transaction_count'),
                    'tax_offices.name'
                )
                ->groupBy('wht_assessments.wht_assessment_id')
                ->orderBy('wht_assessments.created_at', 'desc');

            if ($request->per_page) {
                $assessments = $assessments->paginate((int)$request->per_page);
                $responseData = $assessments;
            } else {
                $assessments = $assessments->get();
                $responseData = [];
                $responseData['data'] = $assessments;
            }

            if ($assessments && $assessments->count() > 0) {
                $responseMessage = 'WHT Assessments found';

                $status = true;
            } else {
                $responseMessage = 'No WHT assessments found';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All WHT Assessments'));

        return response()->json($res);
    }

    /**
     *
     * get the resource matching the id in the request
     *
     */
    public function assessmentDetails(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // $request->validate([
        //     'id' => 'required|integer|exists:wht_assessments',
        // ]);

        $user = User::find(auth()->id());
        if (!$user->hasRole('revenue_super_admin')) {
            $request->merge(['tax_office_id' => $user->tax_office_id]);
        }

        // query filter
        $query = [];
        $corporateTaxPayerQuery = [];
        $individualTaxPayerQuery = [];
        $assessmentRecordsQuery = [];

        try {

            if (!$user->hasRole('revenue_super_admin')) {
                $query[] = ['tax_office_id', '=', $request->tax_office_id];
            }
            $query[] = ['wht_assessments.id', '=', $id];

            // $assessment = WHTAssessment::where($query)->first();
            $assessment = DB::table('wht_assessments')->where($query)
            ->leftJoin('invoices','invoices.wht_assessment_id','wht_assessments.id')
            ->select('wht_assessments.*','invoices.invoice_number')->first();

            $corporateTaxPayerQuery[] = ['corporates.taxpayer_id', '=', $assessment->collector_taxpayer_id];
            $individualTaxPayerQuery[] = ['individuals.taxpayer_id', '=', $assessment->collector_taxpayer_id];

            $assessmentRecordsQuery[] = ['wht_assessment_records.wht_assessment_id', '=', $assessment->wht_assessment_id];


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

            $assessmentRecords =  DB::table('wht_assessment_records')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'wht_assessment_records.contributor_taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'wht_assessment_records.contributor_taxpayer_id')
                ->leftJoin('businesses', 'businesses.id', 'wht_assessment_records.contributor_business_id')
                ->leftJoin('wht_assessments', 'wht_assessments.wht_assessment_id', '=', 'wht_assessment_records.wht_assessment_id')

                ->where($assessmentRecordsQuery)
                ->select(
                    'corporates.company_name as corporate_contributor_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'individuals.first_name as individual_contributor_first_name',
                    'individuals.surname as individual_contributor_surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    'businesses.business_name as contributor_business_name',
                    DB::raw('Round(wht_assessment_records.amount_to_pay,2) as wht_amount_due'),
                    DB::raw('Round(wht_assessment_records.transaction_amount,2) as transaction_amount'),
                    'wht_assessment_records.computation_type',
                    'wht_assessment_records.payment_date',
                    'wht_assessment_records.payment_type',
                    'wht_assessment_records.collector_taxpayer_id',
                    'wht_assessment_records.contributor_taxpayer_id',
                )
                ->get();

            $assessment->corporate = $corporateTaxPayer;
            $assessment->individual = $individualTaxPayer;
            $assessment->assessment_records = $assessmentRecords;
            $assessment->invoice = Invoice::where(['wht_assessment_id'=>$assessment->id])
            ->first();

            $responseData = $assessment;
            $responseMessage = 'WHT Assessment found';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get WHT Assessment Details'));

        return response()->json($res);
    }

    public function getCollectorOrContributorBusiness(Request $request)
    {
        return $this->withHoldingTaxService->getCollectorOrContributorBusiness($request);
    }

    public function assessmentUpdateList(Request $request)
    {
        return $this->withHoldingTaxService->assessmentUpdateList($request);
    }


    /**
     * get all resource collection
     *
     */
    public function getAssessmentRecordsForApproval(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // query filter
        $query = [];

        $request->validate([
            'wht_assessment_id' => 'required|integer|exists:wht_assessments,id',
        ]);

        try {

            $wHTAssessment = WHTAssessment::where(['id'=>$request->wht_assessment_id])->first(['wht_assessment_id as assessment_id']);

            $query = [
                // ['wht_assessment_records.wht_upload_id', '=', $wHTAssessment->wht_upload_id],
                ['wht_assessment_records.wht_assessment_id', '=', $wHTAssessment->assessment_id],
            ];

            $whtAssessmentReocrds = DB::table('wht_assessment_records')
                // ->leftJoin('wht_payment_types', 'wht_payment_types.id', '=', 'wht_assessment_records.wht_payment_type_id')
                ->leftJoin('wht_payment_types', 'wht_payment_types.name', '=', 'wht_assessment_records.payment_type')
                ->where($query)
                ->select(
                    'wht_assessment_records.id',
                    'wht_assessment_records.computation_type',
                    'wht_assessment_records.amount_to_pay',
                    'wht_assessment_records.transaction_amount',
                    'wht_assessment_records.wht_unique_identifier',
                    'wht_payment_types.name as paymentTypeName',
                    'wht_payment_types.rate as paymentTypeRate',
                    'wht_payment_types.id as paymentTypeId',
                )
                ->get();
            $wHTAssessment->assessmentRecords = $whtAssessmentReocrds;
            $responseData = $wHTAssessment;
            $status = true;
            $responseMessage = 'Wht Assessment Uploads';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get WHT Assessment Uploads'));

        return response()->json($res);
    }
}

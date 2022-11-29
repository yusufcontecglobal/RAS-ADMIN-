<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateInvoiceRequest;
use App\Models\Assessment;
use App\Models\Corporate;
use App\Models\DirectAssessment;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\OldInvoice;
use App\Models\Reassessment;
use App\Models\StampDutyAssessment;
use App\Models\TaxpayerType;
use App\Models\WHTAssessment;
use App\Models\WhtAssessmentRecord;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\AuthUitls;
use App\Services\InvoiceUtils;
use App\Services\LogUtils;
use App\Services\NewInvoiceServce;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class InvoiceController extends Controller
{
    private $requiredColumns = "Direct Assessment ID, Reassessment ID, Stampduty Assessment ID, MDA Assessment ID, WHT Assessment ID, Business Premise Assessment Id, Landuse Charge Assessment ID, Monthly Assessment ID, or Capital Gain Assessment ID";

    /**
     *
     * generate an invoice
     */
    public function generateInvoice(GenerateInvoiceRequest $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $user = User::find(auth()->id());
        $sendEmail = null;

        try {

            if (
                !$request->assessment_id &&
                !$request->reassessment_id &&
                !$request->direct_assessment_id &&
                !$request->wht_assessment_id &&
                !$request->stamp_duty_assessment_id &&
                !$request->capital_gain_assessment_id &&
                !$request->land_use_charge_assessment_id &&
                !$request->business_premise_assessment_id &&
                !$request->mda_assessment_id
            ) {
                $responseMessage = "Please supply either any of the followings: " . $this->requiredColumns;
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@generateInvoice'));
                return response()->json($res);
            }


            if ($request->filled('assessment_id')) {
                $assessmentData = NewInvoiceServce::createPAYEAssessmentInvoicePayload(
                    'monthly_assessments',
                    $request,
                );
            }

            if ($request->filled('reassessment_id')) {
                $assessmentData = NewInvoiceServce::createReassessmentInvoicePayload(
                    'reassessments',
                    $request
                );
            }

            if ($request->filled('direct_assessment_id')) {
                $assessmentData = NewInvoiceServce::getAssessmentsInvoicePayload(
                    'direct_assessments',
                    $request,
                    "amount_due",
                    "direct_assessment_id",
                    "Direct Assessment",
                    "taxpayer_id"
                );
            }

            if ($request->filled('wht_assessment_id')) {
                $assessmentData = NewInvoiceServce::getAssessmentsInvoicePayload(
                    'wht_assessments',
                    $request,
                    "amount_to_pay",
                    "wht_assessment_id",
                    "WHT Assessment",
                    "collector_taxpayer_id"
                );
            }

            if ($request->filled('stamp_duty_assessment_id')) {
                $assessmentData = NewInvoiceServce::getAssessmentsInvoicePayload(
                    'stamp_duty_assessments',
                    $request,
                    "amount_to_pay_as_tax",
                    "stamp_duty_assessment_id",
                    "Stampduty Assessment",
                    "taxpayer_id"
                );
            }

            if ($request->filled('mda_assessment_id')) {
                $assessmentData = NewInvoiceServce::getAssessmentsInvoicePayload(
                    'm_d_a_assessments',
                    $request,
                    "amount_to_pay_as_tax",
                    "mda_assessment_id",
                    "MDA Assessment",
                    "taxpayer_id"
                );
            }

            if ($request->filled('capital_gain_assessment_id')) {
                $assessmentData = NewInvoiceServce::getAssessmentsInvoicePayload(
                    'capital_gain_assessments',
                    $request,
                    "amount_to_pay_as_tax",
                    "capital_gain_assessment_id",
                    "Capital Gain Assessment",
                    "taxpayer_id"
                );
            }

            if ($request->filled('land_use_charge_assessment_id')) {
                $assessmentData = NewInvoiceServce::getAssessmentsInvoicePayload(
                    'land_use_charge_assessments',
                    $request,
                    "amount_to_pay_as_tax",
                    "land_use_charge_assessment_id",
                    "Landuse Charge Assessment",
                    "taxpayer_id"
                );
            }


            if ($request->filled('business_premise_assessment_id')) {
                $assessmentData = NewInvoiceServce::getAssessmentsInvoicePayload(
                    'business_premiss_assessments',
                    $request,
                    "amount_to_pay_as_tax",
                    "business_premise_assessment_id",
                    "Business Premise Assessment",
                    "taxpayer_id"
                );
            }

            // $taxpayer = $assessmentData['taxpayer'];
            $existingInvoice = null;
            $assessmentRecord = $assessmentData['assessment_data'];
            $assessmentAmount = $assessmentData['assessment_amount'];
            $taxpayerData = $assessmentData['taxpayer_data'];
            $taxpayer = $assessmentData['taxpayer'];
            $assessmentStatus = $assessmentData['status'];
            $existingInvoice = $assessmentData['existing_invoice'];

            if ($assessmentStatus == true) {
                if ($request->filled('direct_assessment_id')) {
                    if ($assessmentRecord && !($assessmentRecord->approval_status == DirectAssessment::APPROVED || $assessmentRecord->approval_status == DirectAssessment::REASSESSED)) {
                        $responseMessage = $assessmentRecord->approval_status == DirectAssessment::REJECTED ? 'This Assessment was not approved.' : 'This Assessment is awaiting approval.';
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@generateInvoice'));
                        return response()->json($res);
                    }
                }

                if ($existingInvoice && $existingInvoice->payment_status == Invoice::PAID) {
                    $responseMessage = 'The selected assessment type has already been paid for.';
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@generateInvoice'));
                    return response()->json($res);
                }

                // This is merged into the request
                if (!$existingInvoice) {
                    $assessmentData['invoice_number'] = TokenGenerator::generateInvoiceID();
                }

                if ($existingInvoice) {
                    $assessmentData['invoice_number'] = $existingInvoice->invoice_number;
                }
                NewInvoiceServce::createPayload($request, $assessmentData);
                $request->merge(['user_id' => $user->id]);

                if(substr($taxpayer['taxpayer_id'],0,3) == TaxpayerType::CMP){
                    $request->merge(['corporate_id' => $taxpayer['id']]);
                }

                if(substr($taxpayer['taxpayer_id'],0,3) == TaxpayerType::IND){
                    $request->merge(['individual_id' => $taxpayer['id']]);
                }
                
                $existingInvoiceId = $existingInvoice ? $existingInvoice->id : null;

                //Don't dupplicate invoice for the same assessment id
                $createdInvoice = Invoice::updateOrCreate(
                    ["id" => $existingInvoiceId],
                    $request->toArray()
                );
                if ($existingInvoice) {
                    $successMessage = "Invoice updated successfully. ";
                } else {
                    $successMessage = "Invoice  generated successfully. ";
                }

                // return $assessmentRecord;
                if ($createdInvoice->save()) {
                    $status = true;
                    $responseMessage = $successMessage;
                    if ($request->filled('reassessment_id') || $request->filled('assessment_id')) {
                        $sendEmail = InvoiceUtils::sendMonthlyAssessmentEmail($assessmentRecord, $createdInvoice, $taxpayerData);
                    } elseif ($request->filled('direct_assessment_id')) {
                        $sendEmail = InvoiceUtils::sendDirectAssessmentEmail($assessmentRecord, $createdInvoice, $taxpayerData);
                    } else {
                        $sendEmail = NewInvoiceServce::sendAssessmentEmail(
                            $assessmentRecord,
                            $createdInvoice,
                            $taxpayerData,
                            $assessmentAmount
                        );
                    }
                } else {
                    $responseMessage = "Invocie could not be generated";
                }
            } else {
                $responseMessage = "No assessment was found";
            }

            // append email sending status to response message
            if (!$sendEmail || !$sendEmail['status']) {
                $responseMessage .= ' Failed to send notification email.';
                if (isset($sendEmail['message'])) {
                    $error = $sendEmail['message'];
                }
            } else {
                $responseMessage .= ' Email notification sent.';
            }

            $responseData = $createdInvoice;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Assessment Invoice'));

        return response()->json($res);
    }

    /**
     *
     * generate an invoice
     */
    public function store(Request $request)
    {
        ini_set('max_execution_time', 300);

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $collector = null;
        $corporate = null;
        $individual = null;

        $user = User::find(auth()->id());

        if ($user->actingForCorporate()) {
            // since the field in that table is either collector or contributor
            if ($request->wht_assessment_id || $request->stamp_duty_assessment_id) { //we are using collector for bothe revenue streams because it can either be an individual or a corporate taxpayer
                $request->merge(['collector_id' => $user->corporate_id]);
            }
            // elseif($request->stamp_duty_assessment_id){//in the stamp duty assessment table, this field is called taxpayer_primary_id but let us call it taxpayer_id here
            //  $request->merge(['taxpayer_id'=>$user->corporate_id]);

            // }
            else {
                $request->merge([
                    'corporate_id' => $user->corporate_id
                ]);
            }
        }

        if ($user->actingForIndividual()) { //individual can have access to both stamp duty and witholding tax(WHT)
            if ($request->wht_assessment_id) {
                $request->merge(['collector_id' => $user->individual_id]);
            }
            if ($request->stamp_duty_assessment_id) {
                $request->merge(['taxpayer_id' => $user->individual_id]);
            }
        }

        $rules = [
            'assessment_id' => 'nullable|integer|exists:monthly_assessments,id',
            'reassessment_id' => 'nullable|integer|exists:reassessments,id',
            'direct_assessment_id' => 'nullable|integer|exists:direct_assessments,id',
            'wht_assessment_id' => 'nullable|integer|exists:wht_assessments,id',
            'stamp_duty_assessment_id' => 'nullable|integer|exists:stamp_duty_assessments,id',
            'capital_gain_assessment_id' => 'nullable|integer|exists:capital_gain_assessments,id',
            'land_use_charge_assessment_id' => 'nullable|integer|exists:land_use_charge_assessments,id',
            'business_premise_assessment_id' => 'nullable|integer|exists:business_premiss_assessments,id',
            'mda_assessment_id' => 'nullable|integer|exists:m_d_a_assessments,id',
        ];

        if ($request->assessment_id || $request->reassessment_id) {
            $rules['corporate_id'] = 'required|integer|exists:corporates,id';
        } elseif ($request->wht_assessment_id || $request->stamp_duty_assessment_id) {

            $rules['collector_id'] = 'required|integer';
            $rules['collector_taxpayer_id'] = ['required', 'string'];
        } else {
            $rules['individual_id'] = 'required|integer|exists:individuals,id';
        }

        // validate request
        $request->validate($rules);

        if (!$request->assessment_id && !$request->reassessment_id && !$request->direct_assessment_id && !$request->wht_assessment_id && !$request->stamp_duty_assessment_id) {
            $responseMessage = 'Please supply either a monthly assessment ID or reasseement ID or Withholding tax Assessment ID or Stamp duty assessment id';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Assessment Invoice'));

            return response()->json($res);
        }

        try {

            //
            $corporate = Corporate::find($request->corporate_id);

            $individual = Individual::find($request->individual_id);
            //There are two potential collector -> Corporate or Individual
            if ($request->wht_assessment_id || $request->stamp_duty_assessment_id) {
                $taxpayer_id = $request->collector_taxpayer_id;
                $taxpayerIdPrefix = substr($taxpayer_id, 0, 3);
                if ($taxpayerIdPrefix == "IND") {
                    $individual = Individual::where('taxpayer_id', $taxpayer_id)->first();
                } elseif ($taxpayerIdPrefix == "CMP") {
                    $corporate = Corporate::where('taxpayer_id', $taxpayer_id)->first();
                }
            }

            // an invoice can be for monthly assessment, re-assessment or direct assessment
            $monthlyAssessment = null;
            $reassessment = null;
            $directAssessment = null;
            $whtAssessment = null;
            $stampDutyAssessment = null;
            // find/set the type of assessment
            if ($corporate) {
                $monthlyAssessment = Assessment::where([
                    'id' => $request->assessment_id,
                    'corporate_id' => $corporate->id,
                ])->first();

                $reassessment = Reassessment::where([
                    'id' => $request->reassessment_id,
                    'corporate_id' => $corporate->id,
                ])->first();

                $whtAssessment = WHTAssessment::where([
                    'id' => $request->wht_assessment_id,
                    'collector_id' => $corporate->id,
                ])->first();
                $stampDutyAssessment = StampDutyAssessment::where([
                    'id' => $request->stamp_duty_assessment_id,
                    'taxpayer_primary_id' => $corporate->id, //taxpayer_primary_id is the column name in that model
                ])->first();
            } elseif ($individual) {
                $directAssessment = DirectAssessment::where([
                    'id' => $request->direct_assessment_id,
                    'individual_id' => $individual->id,
                ])->first();

                $stampDutyAssessment = StampDutyAssessment::where([
                    'id' => $request->stamp_duty_assessment_id,
                    'taxpayer_primary_id' => $corporate->id, //taxpayer_primary_id is the column name in that model
                ])->first();

                $whtAssessment = WHTAssessment::where([
                    'id' => $request->wht_assessment_id,
                    'collector_id' => $individual->id,
                ])->first();
            }

            // check if invoice aready exists for the assessment
            $existingInvoice = null;

            if ($monthlyAssessment) {
                // for checking if invoice already exist for this assessment
                $existingInvoice = Invoice::where('assessment_id', $monthlyAssessment->id)->first();

                // for grnerating invoice
                $assessmentAmount = $monthlyAssessment->monthly_tax_due;
            } elseif ($reassessment) {
                // for checking if invoice already exist for this assessment
                $existingInvoice = Invoice::where('reassessment_id', $reassessment->id)->first();

                // for grnerating invoice
                $assessmentAmount = $reassessment->amount;
            } elseif ($directAssessment) {
                // for checking if invoice already exist for this assessment
                $existingInvoice = Invoice::where('direct_assessment_id', $directAssessment->id)->first();

                // for grnerating invoice
                $assessmentAmount = $directAssessment->amount_due;
            } elseif ($whtAssessment) {
                // for checking if invoice already exist for this assessment
                $existingInvoice = Invoice::where('wht_assessment_id', $whtAssessment->id)->first();

                // for grnerating invoice
                $assessmentAmount = $whtAssessment->amount_to_pay;
            } elseif ($stampDutyAssessment) {
                // for checking if invoice already exist for this assessment
                $existingInvoice = Invoice::where('stamp_duty_assessment_id', $stampDutyAssessment->id)->first();

                // for grnerating invoice
                $assessmentAmount = $stampDutyAssessment->amount_to_pay_as_tax;
            }

            $taxpayerTaxOfficeId = $corporate ? $corporate->tax_office_id : $individual->tax_office_id;

            // further validations. look at the responseMessage to better understand the checks
            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $taxpayerTaxOfficeId) {
                $responseMessage = 'The selected taxpayer does not belong to your tax office.';
            } elseif (!$monthlyAssessment && !$reassessment && !$directAssessment && !$whtAssessment && !$stampDutyAssessment) {
                $responseMessage = 'No such assessment, reassessment, direct assessment, withholding tax assessment or stamp duty assessment for the selected taxpayer';
            }
            // @TODO multiple invoices for assessment now allowed
            // elseif ($existingInvoice) {
            //     $responseMessage = 'Invoice already generated for the selected assessment.';
            // }
            elseif ($existingInvoice && $existingInvoice->payment_status == Invoice::PAID) {
                $responseMessage = 'The selected assessment, reassessment or direct assessment has already been paid for.';
            } elseif ($directAssessment && !($directAssessment->approval_status == DirectAssessment::APPROVED || $directAssessment->approval_status == DirectAssessment::REASSESSED)) {
                $responseMessage = $directAssessment->approval_status == DirectAssessment::REJECTED ? 'This Assessment was not approved.' : 'This Assessment is awaiting approval.';
            } else {
                // for generating invoice
                $revenueHeadId = config('const.cbsRevenueHeads.payeAssessment');
                $invoiceCreateHeader = [
                    "ClientId" => config('const.cbsClientId'),
                    "Signature" => AuthUitls::getCbsHmacSecret($revenueHeadId, $assessmentAmount),
                ];

                $callbackUrl = url('api/payments');
                $invoiceCreateData = InvoiceUtils::invoicePayload($monthlyAssessment, $reassessment, $directAssessment, $individual, $corporate, $whtAssessment, $stampDutyAssessment);

                // call invoice api
                try {
                    $response = Http::withHeaders($invoiceCreateHeader)
                        ->post(
                            config('const.cbsInvoiceUrl'),
                            $invoiceCreateData
                        );
                } catch (Throwable $e) {
                    $error = LogUtils::errorLog($e);
                    $responseMessage = 'Failed to generate invoice. An external error.';
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Assessment Invoice'));

                    return response()->json($res);
                }

                // handle the invoice API response
                $invoiceUtils = new InvoiceUtils();
                $invoiceResponseHandled = $invoiceUtils->handleInvoiceResponse(
                    $response,
                    $monthlyAssessment,
                    $reassessment,
                    $directAssessment,
                    $individual,
                    $corporate,
                    $callbackUrl,
                    $whtAssessment,
                    $stampDutyAssessment,
                    false
                );
                // return $invoiceResponseHandled;
                $newInvoice = $invoiceResponseHandled['invoice'];
                $responseData = $newInvoice;

                $error = $invoiceResponseHandled['error'];
                $status = $invoiceResponseHandled['status'];
                $responseMessage = $invoiceResponseHandled['responseMessage'];

                // notify the taxpayer via email
                $sendEmail = null;
                if ($status) {
                    if ($monthlyAssessment) {
                        $sendEmail = InvoiceUtils::sendMonthlyAssessmentEmail($monthlyAssessment, $newInvoice, $corporate);
                    } elseif ($directAssessment) {
                        $sendEmail = InvoiceUtils::sendDirectAssessmentEmail($directAssessment, $newInvoice, $individual);
                    }
                }

                // append email sending status to response message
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
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Assessment Invoice'));

        return response()->json($res);
    }

    /**
     *
     * generate an invoice
     */
    public function generatePayeInvoice(int $assessmentId)
    {

        ini_set('max_execution_time', 300);

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        $corporateId = null;

        if ($user->actingForCorporate()) {
            $corporateId = $user->corporate_id;
        }

        $monthlyAssessment = Assessment::where([
            'assessment_id' => $assessmentId,
            'corporate_id' => $corporateId
        ])->first();

        if (!$monthlyAssessment) {
            $responseMessage = 'No such assessment for the taxpayer';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'Create Assessment Invoice'));
            return response()->json($res);
        }

        try {

            $corporate = Corporate::find($corporateId);
            $existingInvoice = Invoice::where('assessment_id', $monthlyAssessment->id)->first();
            $assessmentAmount = $monthlyAssessment->monthly_tax_due;
            $taxpayerTaxOfficeId = $corporate->tax_office_id;

            // further validations. look at the responseMessage to better understand the checks
            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $taxpayerTaxOfficeId) {
                $responseMessage = 'The selected taxpayer does not belong to your tax office.';
            } elseif ($existingInvoice) {
                $responseMessage = 'Invoice already generated for the selected assessment or reassessment.';
            } elseif ($existingInvoice && $existingInvoice->payment_status == Invoice::PAID) {
                $responseMessage = 'The selected assessment, reassessment or direct assessment has already been paid for.';
            } else {
                // for generating invoice
                $revenueHeadId = config('const.cbsRevenueHeads.payeAssessment');
                $invoiceCreateHeader = [
                    "ClientId" => config('const.cbsClientId'),
                    "Signature" => AuthUitls::getCbsHmacSecret($revenueHeadId, $assessmentAmount),
                ];

                $callbackUrl = url('api/payments');
                $invoiceCreateData = InvoiceUtils::invoicePayload($monthlyAssessment, null, null, null, $corporate, null, null);

                // call invoice api
                try {
                    $response = Http::withHeaders($invoiceCreateHeader)
                        ->post(
                            config('const.cbsInvoiceUrl'),
                            $invoiceCreateData
                        );
                } catch (Throwable $e) {
                    $error = LogUtils::errorLog($e);
                    $responseMessage = 'Failed to generate invoice. An external error.';
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'Generate Assessment Invoice'));

                    return response()->json($res);
                }

                // handle the invoice API response
                $invoiceUtils = new InvoiceUtils();
                $invoiceResponseHandled = $invoiceUtils->handleInvoiceResponse(
                    $response,
                    $monthlyAssessment,
                    null,
                    null,
                    null,
                    $corporate,
                    $callbackUrl,
                    null,
                    null
                );

                $newInvoice = $invoiceResponseHandled['invoice'];
                $responseData = $newInvoice;

                $error = $invoiceResponseHandled['error'];
                $status = $invoiceResponseHandled['status'];
                $responseMessage = $invoiceResponseHandled['responseMessage'];

                // notify the taxpayer via email
                $sendEmail = null;
                if ($status) {
                    $sendEmail = InvoiceUtils::sendMonthlyAssessmentEmail($monthlyAssessment, $newInvoice, $corporate);
                }

                // append email sending status to response message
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
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'Generate Assessment Invoice'));

        return response()->json($res);
    }


    /**
     * get resource collection
     *
     */
    public function index(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        $mainRules = [
            'corporate_id' => 'required|integer|exists:corporates,id',
            'per_page' => 'nullable|integer',
        ];

        $request->validate($mainRules);

        $dataEquals = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'assessment_id' => 'nullable|integer|exists:monthly_assessments,id',
            'payment_status' => 'nullable|integer',
            'corporate_id' => 'nullable|integer',
        ]);

        $dataLike = $request->validate([
            'invoice_number' => 'nullable|string',
            'email' => 'nullable|string',
            'phone_number' => 'nullable|string',
        ]);

        try {

            $corporate = Corporate::find($request->corporate_id);

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $query = [
                    ['corporate_id', '=', $request->corporate_id],
                ];

                foreach ($dataEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($dataLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                // find the invoices of corporate of the user making this request
                $invoices = Invoice::where($query);

                if ($request->per_page) {
                    $invoices = $invoices->paginate((int)$request->per_page);
                    $responseData = $invoices;
                } else {
                    $invoices = $invoices->get();
                    $responseData = [];
                    $responseData['data'] = $invoices;
                }

                if ($invoices && $invoices->count() > 0) {
                    $responseMessage = 'Invoices found';
                } else {
                    $responseMessage = 'No invoices found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get invoices'));

        return response()->json($res);
    }

    public function getIndividualTaxpayerInvoices(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if ($user->role->reference_id === 8) {
            $request->merge([
                'individual_id' => $user->individual_id
            ]);
        }

        $mainRules = [
            'per_page' => 'nullable|integer',
            'individual_id' => 'required|integer|exists:individuals,id',
        ];

        $request->validate($mainRules);

        $dataEquals = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'assessment_id' => 'nullable|integer|exists:monthly_assessments,id',
            'payment_status' => 'nullable|integer',
        ]);

        $dataLike = $request->validate([
            'invoice_number' => 'nullable|string',
            'email' => 'nullable|string',
            'phone_number' => 'nullable|string',
        ]);

        try {

            $individual = Individual::find($request->individual_id);

            if (!$user->actingForRevenue() && $user->individual_id != $individual->id) {
                $responseMessage = 'You can only have access to your data.';
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $individual->tax_office_id) {
                $responseMessage = 'The selected taxpayer does not belong to your tax office.';
            } else {

                $query = [
                    ['individual_id', '=', $request->individual_id],
                ];

                foreach ($dataEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($dataLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                // find the invoices of individual of the user making this request
                $invoices = Invoice::where($query);

                if ($request->per_page) {
                    $invoices = $invoices->paginate((int)$request->per_page);
                    $responseData = $invoices;
                } else {
                    $invoices = $invoices->get();
                    $responseData = [];
                    $responseData['data'] = $invoices;
                }

                if ($invoices && $invoices->count() > 0) {
                    $responseMessage = 'Invoices found';
                } else {
                    $responseMessage = 'No invoices found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get invoices'));

        return response()->json($res);
    }

    /**
     * get paid or unpaid invoices
     */
    public function paidUnpaidInvoices(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for this user type, get only information for their organization
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } elseif (!$user->hasRole('revenue_super_admin')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if ($request->payment_status === 0 || $request->payment_status === '0' || $request->payment_status === false) {
            $request->merge([
                'payment_status' => 0,
            ]);
        } else if ($request->payment_status === 1 || $request->payment_status === '1' || $request->payment_status === true) {
            $request->merge([
                'payment_status' => 1,
            ]);
        }

        $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d|before:now',
            'end_date' => 'nullable|date_format:Y-m-d|before:now',
        ]);

        $invoiceColEquals = $request->validate([
            'payment_status' => 'nullable|integer|min:0|max:1',
        ]);

        $corporateColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
        ]);
        if ($request->corporate_id) {
            $corporateColEquals = array_merge($corporateColEquals, [
                'id' => 'nullable|integer',
            ]);
        }

        $individualColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
        ]);
        if ($request->individual_id) {
            $individualColEquals = array_merge($individualColEquals, [
                'id' => 'nullable|integer',
            ]);
        }

        try {

            // query filters
            $corporateQuery = [];
            $individualQuery = [];
            $invoiceQuery = [];

            foreach ($invoiceColEquals as $safeTableCol => $userInput) {
                if ($userInput === null) continue;
                $invoiceQuery = array_merge($invoiceQuery, [
                    ['invoices.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($corporateColEquals as $safeTableCol => $userInput) {
                if ($userInput === null) continue;
                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }

            if ($request->corporate_id) {
                $corporateQuery = [
                    ['corporate_id', '=', $request->corporate_id],
                ];
            }
            foreach ($individualColEquals as $safeTableCol => $userInput) {
                if ($userInput === null) continue;
                $individualQuery = array_merge($individualQuery, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }

            // date filter
            $dateQuery = [];
            if ($request->start_date && $request->end_date) {
                $dateStart = Carbon::parse($request->start_date)->startOfDay()->format('Y-m-d H:m:s');
                $dateEnd = Carbon::parse($request->end_date)->endOfDay()->format('Y-m-d H:m:s');
                $dateQuery = [
                    ['invoices.updated_at', '>=', $dateStart],
                    ['invoices.updated_at', '<=', $dateEnd],
                ];
            }

            // get data

            if ($user->actingForIndividual()) {
                $invoices = Invoice::where([
                    'individual_id' => $user->individual_id,
                ])
                    ->where($invoiceQuery)
                    ->where($dateQuery);
            } else {
                $invoices = DB::table('invoices')
                    ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                    ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
                    ->where($dateQuery)
                    ->where($invoiceQuery)
                    ->where(function ($query) use ($corporateQuery, $individualQuery) {
                        $query->where($corporateQuery)
                            ->orWhere($individualQuery);
                    })
                    ->select('invoices.*');
            }

            if ($request->per_page) {
                $invoices = $invoices->paginate((int)$request->per_page);
                $responseData = $invoices;
            } else {
                $invoices = $invoices->get();
                $responseData = [];
                $responseData['data'] = $invoices;
            }
            $status = true;
            $responseMessage = 'Query OK.';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Invoices'));

        return response()->json($res);
    }

    /**
     * get PAYE payments for a corporate
     */
    public function payePayments(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for this user type, get only information for their organization
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
            ]);
        }

        // validations

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        $corporate = Corporate::find($request->corporate_id);

        try {

            if (!$user->hasRole('revenue_super_admin') && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {
                $invoices = DB::table('payments')
                    ->leftJoin('invoices', 'payments.invoice_id', '=', 'invoices.id')
                    ->leftJoin('monthly_assessments', 'monthly_assessments.id', '=', 'invoices.assessment_id')
                    ->where([
                        'invoices.corporate_id' => $request->corporate_id,
                    ])
                    ->select(
                        'payments.invoice_id',
                        'invoices.updated_at as payment_date',
                        'monthly_assessments.due_date',
                        'invoices.amount_paid',
                        'invoices.amount_due'
                    );

                if ($request->per_page) {
                    $invoices = $invoices->paginate((int)$request->per_page);
                    $responseData = $invoices;
                } else {
                    $invoices = $invoices->get();
                    $responseData = [];
                    $responseData['data'] = $invoices;
                }
                $status = true;
                $responseMessage = 'Query OK.';
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get PAYE payments'));

        return response()->json($res);
    }

    /**
     *
     * get the resource matching the id in the request
     */
    public function show(Request $request, $id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());


        if ($user->role->reference_id == 8) {
            $request->merge([
                'individual_id' => $user->individual_id
            ]);

            $request->validate([
                'individual_id' => 'required|integer|exists:individuals,id',
            ]);
        } else {
            if ($user->actingForCorporate()) {
                $request->merge([
                    'corporate_id' => $user->corporate_id
                ]);
            }

            $request->validate([
                'corporate_id' => 'required|integer|exists:corporates,id',
            ]);
        }

        try {

            $corporate = Corporate::find($request->corporate_id);
            $individual = Individual::find($request->individual_id);

            if (!$corporate && !$individual) {
                $responseMessage = 'Malformed request.';
            } elseif (!$user->actingForRevenue() && (
                ($corporate && $user->corporate_id != $corporate->id) ||
                ($individual && $user->individual_id != $individual->id)
            )) {
                $responseMessage = 'You can only have access to your data.';
            } else {

                $invoice = null;
                if ($corporate) {
                    $invoice = Invoice::where([
                        'id' => $id,
                        'corporate_id' => $request->corporate_id,
                    ])->first();
                } elseif ($individual) {
                    $invoice = Invoice::where([
                        'id' => $id,
                        'individual_id' => $request->individual_id,
                    ])->first();
                }

                if (!$invoice) {
                    $responseMessage = 'No such invoice for your organization';
                } else {
                    $responseData = $invoice;
                    $responseMessage = 'Invoice found';
                    $status = true;
                }
            }
        } catch (Throwable $e) {

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get an invoice'));

        return response()->json($res);
    }

    /**
     *
     * get the resource matching the id in the request
     */
    public function showOldInvoice(Request $request, $id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if ($user->role->reference_id == 8) {
            $request->merge([
                'individual_id' => $user->individual_id
            ]);

            $request->validate([
                'individual_id' => 'required|integer|exists:individuals,id',
            ]);
        } else {
            if ($user->actingForCorporate()) {
                $request->merge([
                    'corporate_id' => $user->corporate_id
                ]);
            }

            $request->validate([
                'corporate_id' => 'required|integer|exists:corporates,id',
            ]);
        }

        try {

            $corporate = Corporate::find($request->corporate_id);
            $individual = Individual::find($request->individual_id);

            if (!$corporate && !$individual) {
                $responseMessage = 'Malformed request.';
            } elseif (!$user->actingForRevenue() && (
                ($corporate && $user->corporate_id != $corporate->id) ||
                ($individual && $user->individual_id != $individual->id)
            )) {
                $responseMessage = 'You can only have access to your data.';
            } else {

                $invoice = null;
                if ($corporate) {
                    $invoice = OldInvoice::where([
                        'id' => $id,
                        'corporate_id' => $request->corporate_id,
                    ])->first();
                } elseif ($individual) {
                    $invoice = OldInvoice::where([
                        'id' => $id,
                        'individual_id' => $request->individual_id,
                    ])->first();
                }

                if (!$invoice) {
                    $responseMessage = 'No such invoice for your organization';
                } else {
                    $responseData = $invoice;
                    $responseMessage = 'Invoice found';
                    $status = true;
                }
            }
        } catch (Throwable $e) {

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get an invoice'));

        return response()->json($res);
    }

    /**
     *
     * get the resource matching the id in the request
     */
    public function search(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'invoice_number' => 'required|string',
        ]);

        try {

            $invoice = Invoice::where([['invoice_number', 'LIKE', '%' . $request->invoice_number . '%']])->select('invoice_number', 'invoice_preview_url', 'payment_url', 'payment_status', 'amount_due')->first();

            if (!$invoice) {
                $responseMessage = 'No invoice found for the search term.';
            } elseif ($invoice && $invoice->payment_status == Invoice::PAID) {
                $responseMessage = 'Payment already made against this invoice.';
            } else {
                //START PROCESS INVOICE ON CBS
                $invoice = $invoice;
                $request->merge([
                    'invoice_number' => $invoice->invoice_number,
                    'amount' => $invoice->amount_due,
                ]);
                $response = (new PaymentController)->processPaymentOnCBS($request);
                if (is_array($response) && $response['status']) {
                    $invoice->payment_url = $response['response']->redirection_url;
                    $invoice->invoice_preview_url = $invoice->payment_url; //TODO: replace with invoice preview url when invoice preview is implemented on CBS.
                }
                //END PROCESS INVOICE ON CBS

                $responseData = $invoice;
                $responseMessage = 'Invoice found';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Search Invoice'));

        return response()->json($res);
    }

    // public function sendInvoiceDataToCBS(Request $request)
    // {
    //     $newInvoiceService = new NewInvoiceServce();
    //     return $newInvoiceService->sendInvoiceDataToCBS($request);
    // }
    
    public function getAssessmentDetailsForPaymentSelection(Request $request)
    {
            $newInvoiceService = new NewInvoiceServce();
            return $newInvoiceService->getAssessmentDetailsForPaymentSelection($request);
            
        }
        
    public function searchInvoiceFromListOfInputs(Request $request)
    {
        $newInvoiceService = new NewInvoiceServce();
        return $newInvoiceService->searchInvoiceFromListOfInputs($request);
    }
   
    public function getMultipleAssessmentsDetailsForPaymentSelection(Request $request)
    {
        $newInvoiceService = new NewInvoiceServce();
        return $newInvoiceService->getMultipleAssessmentsDetailsForPaymentSelection($request);
    }
    
    public function remittaSearchInvoiceFromListOfInputs(Request $request)
    {
        $newInvoiceService = new NewInvoiceServce();
        return $newInvoiceService->remittaSearchInvoiceFromListOfInputs($request);
    }
    
    public function getTaxpayerDetails(Request $request)
    {
        $newInvoiceService = new NewInvoiceServce();
        return $newInvoiceService->getTaxpayerDetails($request);
    }


    public function getInvoicesForPaymentSplitting(Request $request)
    {
        $newInvoiceService = new NewInvoiceServce();
        return $newInvoiceService->getInvoicesForPaymentSplitting($request);
    }

    /** For web interface multiple payment selection*/
    public function getMultipleAssessmentsDetailsForWebPaymentSelection(Request $request)
    {
        $newInvoiceService = new NewInvoiceServce();
        return $newInvoiceService->getMultipleAssessmentsDetailsForWebPaymentSelection($request);
    }

    /** For web interface multiple payment selection*/
    public function sendMultipleInvoiceDataToCBSUpdated(Request $request)
    {
        $newInvoiceService = new NewInvoiceServce();
        return $newInvoiceService->sendMultipleInvoiceDataToCBSUpdated($request);
    }
}

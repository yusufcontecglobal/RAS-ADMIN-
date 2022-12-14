<?php

namespace App\Services;

use App\Http\Controllers\Auth\AuthController;
use App\Models\Assessment;
use App\Models\AssessmentRecord;
use App\Models\AttachmentFromHtml;
use App\Models\BusinessPremissAssessment;
use App\Models\BusinessPremissAssessmentRecord;
use App\Models\CapitalGainAssessment;
use App\Models\Corporate;
use App\Models\DARecord;
use App\Models\DirectAssessment;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\LandUseChargeAssessment;
use App\Models\LandUseChargeAssessmentRecord;
use App\Models\ListOfAttachmentFromHtml;
use App\Models\MDAAssessmentRecord;
use App\Models\MDAAssessment;
use App\Models\Reassessment;
use App\Models\StampDutyAssessment;
use App\Models\StampDutyAssessmentRecord;
use App\Models\TaxpayerType;
use App\Models\WHTAssessment;
use App\Models\WhtAssessmentRecord;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Redirect;
use stdClass;
use Throwable;

class NewInvoiceServce
{
    public static function createPAYEAssessmentInvoicePayload($reqReference, $request)
    {
        $taxpayerData = null;
        $taxpayer = null;
        $status = false;
        $existingInvoice = null;
        $invoiceDescription = $reqReference;
        $assessmentAmount = 0;
        $assessment = DB::table('monthly_assessments')->where(['id' => $request->assessment_id])->first();
        if ($assessment) {
            $existingInvoice = Invoice::where('assessment_id', $assessment->id)->first();
            $taxpayer = Corporate::find($assessment->corporate_id);
            $assessmentAmount = $assessment->monthly_tax_due;
            $reqReference .= '-rasmonthlyassessment'  . $taxpayer->taxpayer_id . $assessment->id;
            $invoiceDescription = 'Monthly Assessment for ' . Carbon::parse($assessment->due_date)->format('F Y') . '.';
            $taxpayerData['Receipient'] = $taxpayer->company_name;
            $taxpayerData['Email'] = $taxpayer->email;
            $taxpayerData['PhoneNumber'] = $taxpayer->phone;
            $taxpayerData['TaxPayerIdentificationNumber'] = $taxpayer->tin;
            $taxpayerData['Address'] = $taxpayer->contact_address;
            $status = true;
        }

        return [
            'description' => $invoiceDescription,
            'assessment_amount' => $assessmentAmount,
            "taxpayer_data" => $taxpayerData,
            'taxpayer' => $taxpayer,
            "assessment_data" => $assessment,
            "status" => $status,
            "existing_invoice" => $existingInvoice
        ];
    }

    public static function createReassessmentInvoicePayload($reqReference, $request)
    {
        $taxpayerData = null;
        $taxpayer = null;
        $status = false;
        $existingInvoice = null;
        $invoiceDescription = $reqReference;
        $assessmentAmount = 0;
        $assessment = DB::table('reassessments')->where(['id' => $request->reassessment_id])->first();

        if ($assessment) {
            $taxpayer = Corporate::find($assessment->corporate_id);
            $existingInvoice = Invoice::where('reassessment_id', $assessment->id)->first();
            $assessmentAmount = $assessment->amount;
            $reqReference .= '-rasreassessment'  . $taxpayer->taxpayer_id . $assessment->id;
            // use due_date else, use created_at
            $dateInfo = $assessment->created_at;
            // if ($assessment->annualReturn) {
            //     $dateInfo = $assessment->annualReturn->due_date;
            // }

            $invoiceDescription = 'Reassessment for ' . Carbon::parse($dateInfo)->format('Y') . '.';
            $taxpayerData['Receipient'] = $taxpayer->company_name;
            $taxpayerData['Email'] = $taxpayer->email;
            $taxpayerData['PhoneNumber'] = $taxpayer->phone;
            $taxpayerData['TaxPayerIdentificationNumber'] = $taxpayer->tin;
            $taxpayerData['Address'] = $taxpayer->contact_address;
            $status = true;
        }

        return [
            'description' => $invoiceDescription,
            'assessment_amount' => $assessmentAmount,
            "taxpayer_data" => $taxpayerData,
            'taxpayer' => $taxpayer,
            "assessment_data" => $assessment,
            "status" => $status,
            "existing_invoice" => $existingInvoice
        ];
    }


    /**Get and format all the assessments in the system */
    public static function getAssessmentsInvoicePayload(
        $tableOrModelName,
        $request,
        string $assessmentAmountKey,
        string $assessmentIDKey,
        $invoiceDescription,
        $referenceTaxpayerId
    ) {
        $taxpayerData = null;
        $status = false;
        $assessment = DB::table($tableOrModelName)->where(['id' => $request->{$assessmentIDKey}])->first();
        $existingInvoice = null;
        if ($assessment) {
            if ($request->filled('direct_assessment_id')) {
                $dueDate = $assessment->due_date;
            } else {
                $dueDate = $assessment->date_generated;
            }
            $taxpayer_id = $assessment->{$referenceTaxpayerId};
            $existingInvoice = Invoice::where($assessmentIDKey, $assessment->id)->first();
            $assessmentAmount = $assessment->{$assessmentAmountKey};
            $description = $invoiceDescription . " for " . Carbon::parse($dueDate)->format('Y-m-d') . '.';
            $taxpayerData = self::formatTaxpayerdata($taxpayer_id, $request)['data'];
            $taxpayer = self::formatTaxpayerdata($taxpayer_id, $request)['taxpayer'];
            $status = true;
        }
        return [
            'description' => $description,
            'assessment_amount' => $assessmentAmount,
            "taxpayer_data" => $taxpayerData,
            'taxpayer' => $taxpayer,
            "assessment_data" => $assessment,
            'existing_invoice' => $existingInvoice,
            "status" => $status
        ];
    }

    public static function formatTaxpayerdata($taxpayer_id, $request)
    {
        // individual and corporates have access to this revenue streams
        $taxpayerData = null;

        if (substr($taxpayer_id, 0, 3) == TaxpayerType::IND) {
            $taxpayer = Individual::where(['taxpayer_id' => $taxpayer_id])->first();
            $taxpayerData['Receipient'] = $taxpayer->first_name . ' ' . $taxpayer->surname;
            $taxpayerData['Email'] = $taxpayer->email;
            $taxpayerData['PhoneNumber'] = $taxpayer->phone;
            $taxpayerData['TaxPayerIdentificationNumber'] = $taxpayer->tin;
            $taxpayerData['Address'] = $taxpayer->home_address;
            $taxpayerData['TaxpayerID'] = $taxpayer->taxpayer_id;
            $request->merge(['individual_id' => $taxpayer->id]);
        } elseif (substr($taxpayer_id, 0, 3) == TaxpayerType::CMP) {
            $taxpayer = Corporate::where(['taxpayer_id' => $taxpayer_id])->first();
            $taxpayerData['Receipient'] = $taxpayer->company_name;
            $taxpayerData['Email'] = $taxpayer->email;
            $taxpayerData['PhoneNumber'] = $taxpayer->phone;
            $taxpayerData['TaxPayerIdentificationNumber'] = $taxpayer->tin;
            $taxpayerData['Address'] = $taxpayer->contact_address;
            $taxpayerData['TaxpayerID'] = $taxpayer->taxpayer_id;
            $request->merge(['corporate_id' => $taxpayer->id]);
        }
        return ["data" => $taxpayerData, "taxpayer" => $taxpayer];
    }

    public static function createPayload($request, $data)
    {
        return  $request->merge([
            "payment_url" => url('api/payments'),
            "callback_url" => url('api/payments'),
            "amount_due" => $data['assessment_amount'],
            "invoice_number" => $data['invoice_number'],
            "description" => $data['description'],
            "payer_id" => $data['taxpayer']['taxpayer_id'],
            "customer_id" => $data['taxpayer']['taxpayer_id'],
            "recipient" => $data['taxpayer_data']['Receipient'],
            "phone_number" => $data['taxpayer_data']['PhoneNumber'],
            "email" => $data['taxpayer_data']['Email'],
            "tin" => $data['taxpayer_data']['TaxPayerIdentificationNumber'],
            "customer_primary_contact_id" => $data['taxpayer_data']['Address'],
            "request_reference" => TokenGenerator::randInt(12) . " " . $data['description'],
        ]);
    }

    /**
     * send  assessment to taxpayer to taxpayer on invoice generation
     */
    public static function sendAssessmentEmail($assessment, $invoice, $taxpayer, $amountDue)
    {

        $listOfAttachmentFromHtml = new ListOfAttachmentFromHtml();
        $html = NewInvoiceServce::getGeneralAssessmentEmailAttachHtml($assessment, $amountDue, $taxpayer);

        $sendEmail = null;
        $name = $taxpayer['Receipient'];
        $email = $taxpayer['Email'];

        if ($html) {

            $listOfAttachmentFromHtml->appendAttachment(new AttachmentFromHtml(
                $html,
                'ras_assessment_' . Carbon::parse($assessment->date_generated)->format('F Y') . '.pdf',
                'application/pdf'
            ));

            // notify of assessment via email
            $sendEmail = EmailUtils::sendEmail(
                config('mail.from.address'),
                $email,
                'assessment_invoice', //this is not the right template. Change it later
                [
                    'name' => $name,
                    'due_date' => Carbon::parse($assessment->date_generated)->format('F Y'),
                    'created_at' => Carbon::parse($assessment->created_at)->format('d F Y'),
                    'payment_url' => $invoice->payment_url,
                    'link_login' => config('const.appHomeUrl'),
                    'image_1' => 'images/email/logo.jpg',
                    'image_2' => 'images/email/banner.jpg',
                    'image_3' => 'images/email/visit-portal.png'
                ],
                $listOfAttachmentFromHtml
            );
        }

        return $sendEmail;
    }

    public static function getGeneralAssessmentEmailAttachHtml($assessment, $assessmentAmountDue, $taxpayer)
    {
        if (!$taxpayer) {
            return null;
        } else {

            $taxpayer_name = $taxpayer['Receipient'];
            $address = $taxpayer['Address'];
            $taxpayer_id = $taxpayer['TaxpayerID'];
            $phone = $taxpayer['PhoneNumber'];

            $html = "<table border='0' width='100%' cellpadding='10' style='background: #f0f0f0;'><tr><td width='40%'><img src='" . public_path('images/email/logo.jpg') . "' width='100%'></td><td width='60%' align='right' style='font-size: 18px;'><strong>REVENUE AUTOMATION SYSTEM</strong><br> <span style='font-size: 12px;'>2. Lafia Zonal Office, Kasuwa Tomatoes, Lafia</span></td></tr></table> <br><table width='100%' border='0' ><tr><td align='center' colspan='2' style='font-size: 18px;'> <strong>Taxpayer Information</strong></td></tr></table> <br><br><table width='100%' border='0' style='border-collapse: collapse;'><tr><td><table width='100%' border='1' style='border-collapse: collapse; font-size: 10px;' cellpadding='6'><tr><td>Taxpayer Name</td><td> $taxpayer_name </td></tr><tr><td>Date Generated</td><td> " . Carbon::parse($assessment->created_at)->format('F Y') . "</td></tr><tr><td>Address</td><td>$address</td></tr></table></td><td><table width='100%' border='1' style='border-collapse: collapse; font-size: 10px;' cellpadding='6'><tr><td>Taxpayer ID</td><td>$taxpayer_id</td></tr><tr><td>Amount to Pay(NGN)</td><td>$assessmentAmountDue</td></tr><tr><td>Phone Number</td><td>$phone</td></tr></table></td></tr></table> <br><br><table border='0' cellpadding='0' width='100%' ><tr><td align='center' style='font-size: 18px;'><strong>" . Carbon::parse($assessment->date_generated)->format('F Y') . " PAYE Tax Analysis</strong></td></tr></table><table border='0' width='100%' style='border: 1px solid #eee;'><tr style='background-color: #eee;font-size: 10px;'><td>Sn.</td><td>Taxpayer ID</td><td>First Name</td><td>Surname</td>";
        }
        $html .= "<tr style='background-color: #fff;font-size: 12px;'><td colspan='13'>&nbsp;</td></tr><tr style='background-color: #fff;font-size: 12px;'><td colspan='12' align='right'><strong>Total (NGN)</strong></td><td colspan='12' ><strong>$assessmentAmountDue</strong></td></tr></table>";

        return $html;
    }

    public function sendInvoiceDataToCBS(Request $request,$assessmentItems)
    {
        $responseData = null;
        $responseMessage = "";
        $error = null;
        $status = false;
        $auth = new AuthController;
        $baseAPIURL = config("const.nownowcbs_api_url");
        $url = $baseAPIURL . "receive/invoice/data";
        $bearerToken = $auth->getTokenFromCache($request);
        $itemPayments =[];
        $amountDue=0;
        $amountPerItem=0;

        $taxpayerName = "";
        try {
            $invoiceNumber = $request->invoice_number;
            $invoiceData = Invoice::where(['invoice_number' => $invoiceNumber])->first();
            
            if ($invoiceData) {               
                //   Now check if all items are to be paid or a few was selected
                if($assessmentItems ){
                    foreach($assessmentItems as $items){
                        $amountPerItem = $items['amount'];
                        if($amountPerItem <=0){//incase of zero value
                            continue;
                        }
                       $checkForMaxAmountDue = $this->checkForMaxAmountDue($invoiceData,$items['item_id'],$amountPerItem);
                    //    Don't send more the amount due to cbs
                       if($checkForMaxAmountDue['error']==true){
                        $responseMessage = $checkForMaxAmountDue['message'];
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@sendInvoiceDataToCBS'));
                            return $res;
                       }

                        array_push($itemPayments,
                            [
                            'amount'=>$amountPerItem,"item_id"=>$items['item_id']
                            ]
                        ); 
                        $amountDue += $amountPerItem;
                    }
                }
                // Don't send less than N50 to CBS
                if($amountDue < 50){
                    $responseMessage = "Amount to pay must not be less than ₦50";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@sendInvoiceDataToCBS'));
                    return $res;
                }

                $payerID = $invoiceData->payer_id;
                if (substr($payerID, 0, 3) == TaxpayerType::CMP) {
                    $taxpayerRecords = Corporate::where(['taxpayer_id' => $payerID])->first();
                    $taxpayerName = $taxpayerRecords->company_name;
                }
                if (substr($payerID, 0, 3) == TaxpayerType::IND) {
                    $taxpayerRecords = Individual::where(['taxpayer_id' => $payerID])->first();
                    $taxpayerName = $taxpayerRecords->first_name . " " . $taxpayerRecords->surname;
                }
                $phone = $taxpayerRecords->phone;
                $email = $taxpayerRecords->email;
                $data = [
                    "requestID" => TokenGenerator::randInt(8),
                    "emailAddress" => $email,
                    "nameAssociatedToInvoice" => $taxpayerName,
                    "marchantID" => config('const.nownowcbs_marchant_id'),
                    "phoneNumber" => $phone,
                    "amount" => $amountDue,
                    "invoiceNumber" => $invoiceNumber,
                    "itemPayments" => $itemPayments,
                    "splitingDetails" =>self::getInvoicesForPaymentSplittingOnTheWeb([$invoiceNumber])
                ];
                
                $sendingData = Http::withHeaders(['Authorization' => "Bearer $bearerToken"])
                    ->post($url, $data);
                if ($sendingData->status() == Response::HTTP_OK) {
                    if ($sendingData->object() != null && $sendingData->object()->status === true) {
                        $status = true;
                        $responseData = $sendingData->object()->response;
                        
                        $responseMessage = $sendingData->object()->message;
                    } else {
                        $responseMessage =  $sendingData->object()->message;
                    }
                } else {
                    $responseMessage = "Could not send data to CBS ";
                }
            } else {
                $responseMessage = "No record found for the provided invoice number";
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@sendInvoiceDataToCBS'));
        return $res;
    }


    /** This is the newly updated implementation to send multiple invoices to CBS and it will also return the payment redirection URL Where payment will be made */
    public function sendMultipleInvoiceDataToCBSUpdated(Request $request)
    {
        $responseData = null;
        $responseMessage = "";
        $error = null;
        $status = false;
        $auth = new AuthController;
        $baseAPIURL = config("const.nownowcbs_api_url");
        $url = $baseAPIURL . "receive/multiple/invoice/data";
        $baseWebURL = config("const.nownowcbs_web_url");
        $bearerToken = $auth->getTokenFromCache($request);
        $requestPayload = null;
        
        try {
            $assessments =$request->assessments;

            $requestID = TokenGenerator::randInt(5).time();
            
            $invoiceNumbers = [];
            foreach($assessments as $data){
                $itemsArray =[];
                $invoiceNumbers[] = $data['invoiceNumber'];
               
                $assessmentItems = $data['assessmentItems'];

                foreach($assessmentItems as $itemsDetails){
                    $itemsArray[]= [
                    "itemAmountToPay"=> $itemsDetails['itemAmountToPay'],
                    "itemId"=> $itemsDetails['itemId']
                    ]; 
                }

                $requestPayload[] = 
                    [
                        "invoiceNumber"=>$data['invoiceNumber'],
                        "emailAddress"=> $data['emailAddress'],
                        "phoneNumber"=> $data['phoneNumber'],
                        "nameOnInvoice"=> $data['nameOnInvoice'],
                        "assessmentItems"=> $itemsArray
                    ];
            }

            $itemsSplitingDetails = self::getInvoicesForPaymentSplittingOnTheWeb($invoiceNumbers);
            
            // Now send the payload to cbs
            $payload = 
            [
                "assessments"=> $requestPayload,
                "requestId" => $requestID,
                "splitingDetails" => $itemsSplitingDetails,
                "marchantID" => config('const.nownowcbs_marchant_id'),
            ];
            
            $sendingData = Http::withHeaders(['Authorization' => "Bearer $bearerToken"])
                ->post($url, $payload);

            if ($sendingData->status() == Response::HTTP_OK) {
                if ($sendingData->object() != null && $sendingData->object()->status === true) {
                    $status = true;
                    $responseData = $sendingData->object()->response;
                    $responseMessage = $sendingData->object()->message;
                    $redirectURL = $baseWebURL . "get/payment_view/for/multiple/invoices?request_id=$requestID";
                    $responseData->redirection_url = $redirectURL;
                } else {
                    $responseMessage =  $sendingData->object()->message;
                }
            } else {
                 $responseMessage =  $sendingData->object()->message;
            }

                    // $responseData['redirection_url'] = $redirectURL;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@sendInvoiceDataToCBS'));
        return $res;
    }

    public function getAssessmentDetailsForPaymentSelection(Request $request)
    {

        $responseData = null;
        $responseMessage = "";
        $error = null;
        $status = false;
        $request->validate(['invoice_number'=>['required',"string",'exists:invoices,invoice_number']]);
        try {
            $invoiceNumber = $request->invoice_number;
            $invoiceData = Invoice::where(['invoice_number' => $invoiceNumber])->first();
            
            if ($invoiceData) {
                
                // Only on revenue stream should have a value for every invocie Id
                if ($invoiceData->wht_assessment_id !==0 && $invoiceData->wht_assessment_id !==null) {
                    $revenueStream = WHTAssessment::find($invoiceData->wht_assessment_id);
                    $revenueStreamItem = DB::table('wht_assessment_records')->where([
                      "wht_assessment_id" => $revenueStream->wht_assessment_id
                    ])->select(
                        DB::raw("Round(wht_assessment_records.amount_to_pay - wht_assessment_records."),
                        "wht_assessment_records.payment_type as item_name",
                        "wht_assessment_records.id",
                        "wht_assessment_records.amount_paid"
                    )->get();
                  }

                if ($invoiceData->direct_assessment_id !==0 && $invoiceData->direct_assessment_id !==null) {
                    $revenueStream = DirectAssessment::find($invoiceData->direct_assessment_id);
                    $revenueStreamItem = DB::table("direct_assessments")->where([
                      "direct_assessments.id" => $revenueStream->id
                    ])->leftJoin("individuals","individuals.taxpayer_id","direct_assessments.taxpayer_id")
                    ->select(
                        DB::raw("Round(direct_assessments.amount_due - direct_assessments.amount_paid,2) as amount_due"),
                        "direct_assessments.amount_paid",
                        "direct_assessments.id",
                        "individuals.first_name as item_name"
                    )->get();
                  }
                
                  if ($invoiceData->capital_gain_assessment_id !==0 && $invoiceData->capital_gain_assessment_id !==null) {
                    $revenueStream = CapitalGainAssessment::find($invoiceData->capital_gain_assessment_id);
                    $tableToJionWith = "";
                    $itemName="";
                    if(substr($revenueStream->taxpayer_id,0,3)=="IND"){
                        $tableToJionWith = "individuals";
                        $itemName = "first_name";
                    }
                    if(substr($revenueStream->taxpayer_id,0,3)=="CMP"){
                        $tableToJionWith = "corporates";
                        $itemName = "company_name";
                    }
                    $revenueStreamItem = DB::table("capital_gain_assessments")
                    ->where(['capital_gain_assessments.id'=>$invoiceData->capital_gain_assessment_id])
                    ->leftJoin($tableToJionWith,$tableToJionWith.".taxpayer_id","capital_gain_assessments.taxpayer_id")
                    ->select(
                        "$tableToJionWith.$itemName as item_name",
                        "capital_gain_assessments.amount_paid",
                        DB::raw("capital_gain_assessments.amount_to_pay_as_tax - capital_gain_assessments.amount_paid  as amount_due"),
                        "capital_gain_assessments.id"
                    )->get();
                  }

                if ($invoiceData->business_premise_assessment_id !==0 && $invoiceData->business_premise_assessment_id !==null) {
                    $revenueStream = BusinessPremissAssessment::find($invoiceData->business_premise_assessment_id);                    
                    $revenueStreamItem = DB::table("business_premiss_assessments")
                    ->where([
                      "business_premise_assessment_id" => $revenueStream->business_premise_assessment_id
                    ])
                    ->leftJoin("businesses","businesses.id","business_premiss_assessments.business_id")
                    ->select(
                        "businesses.business_name as item_name",
                       DB::raw("Round(business_premiss_assessments.amount_to_pay_as_tax - business_premiss_assessments.amount_paid,2) as amount_due"),
                        "business_premiss_assessments.id",
                        "business_premiss_assessments.amount_paid",
                    )->get();
                  }

                if ($invoiceData->assessment_id !==0 && $invoiceData->assessment_id !==null) {
                   
                    $revenueStream = Assessment::find($invoiceData->assessment_id);
                   
                    $revenueStreamItem = DB::table("monthly_assessments")->where([
                      "assessment_id" => $revenueStream->assessment_id
                    ])
                    ->leftJoin("businesses","businesses.id","monthly_assessments.business_id")
                    ->select(
                        "businesses.business_name as item_name",
                       DB::raw("Round(monthly_assessments.monthly_tax_due - monthly_assessments.amount_paid,2)  as amount_due"),
                        "monthly_assessments.id",
                        "monthly_assessments.amount_paid",
                    )->get();//to have uniform data format
                  }
                if ($invoiceData->reassessment_id !==0 && $invoiceData->reassessment_id !==null) {
                   
                    $revenueStream = Reassessment::find($invoiceData->reassessment_id);
                   
                    $revenueStreamItem = DB::table("reassessments")->where([
                      "reassessments.id" => $invoiceData->reassessment_id
                    ])
                    ->leftJoin("businesses","businesses.id","reassessments.business_id")
                    ->select(
                        "businesses.business_name as item_name",
                       DB::raw("Round(reassessments.amount - reassessments.amount_paid,2) as amount_due"),
                        "reassessments.id",
                        "reassessments.amount_paid",
                    )->get();//to have uniform data format
                  }

                if ($invoiceData->stamp_duty_assessment_id !==0 && $invoiceData->stamp_duty_assessment_id !==null) {
                    $revenueStream = StampDutyAssessment::find($invoiceData->stamp_duty_assessment_id);
                    $revenueStreamItem = DB::table("stamp_duty_assessment_records")
                    ->where([
                      "stamp_duty_assessment_id" => $revenueStream->stamp_duty_assessment_id
                    ])
                    ->leftJoin("stamp_duty_instrument_types","stamp_duty_instrument_types.id","stamp_duty_assessment_records.stamp_duty_instrument_type_id")
                    ->select(
                       DB::raw("Round(stamp_duty_assessment_records.tax_due - stamp_duty_assessment_records.amount_paid,2) as amount_due"),
                        "stamp_duty_assessment_records.amount_paid",
                        "stamp_duty_assessment_records.id",
                        "stamp_duty_instrument_types.instrument_type as item_name"
                    )->get();
                    }
                
                if ($invoiceData->mda_assessment_id !==0 && $invoiceData->mda_assessment_id !==null) {
                    $revenueStream = MDAAssessment::find($invoiceData->mda_assessment_id);
                    $revenueStreamItem = DB::table("m_d_a_assessment_records")->where([
                        "m_d_a_assessment_records.mda_assessment_id" => $revenueStream->mda_assessment_id
                        ])
                        ->leftJoin('m_d_a_revenue_subhead_items','m_d_a_revenue_subhead_items.id','m_d_a_assessment_records.mda_assessment_type_id')
                        
                        ->leftJoin('m_d_a_revenue_sub_heads','m_d_a_revenue_sub_heads.id','m_d_a_revenue_subhead_items.mda_revenue_subhead_id')
                        
                        ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')
                        
                        ->leftJoin('m_d_a_item_mappings','m_d_a_item_mappings.subhead_item_id','m_d_a_revenue_subhead_items.id')
                
                        ->leftJoin('m_d_a_frequencies','m_d_a_frequencies.id','m_d_a_item_mappings.frequency_id')

                        ->leftJoin('m_d_a_computations','m_d_a_computations.id','m_d_a_item_mappings.computation_id')
                        
                        ->leftJoin('m_d_a_assessments','m_d_a_assessments.mda_assessment_id','m_d_a_assessment_records.mda_assessment_id')
                        ->select(
                            DB::raw("Round(m_d_a_assessment_records.tax_base_amount - m_d_a_assessment_records.amount_paid,2) as amount_due"),
                            "m_d_a_assessment_records.amount_paid",
                            "m_d_a_assessment_records.id",
                            "m_d_a_revenue_subhead_items.mda_revenue_subhead_item_name as item_name",
                        )->get();
                  }

                if ($invoiceData->land_use_charge_assessment_id !==0 && $invoiceData->land_use_charge_assessment_id !==null) {
                    $revenueStream = LandUseChargeAssessment::find($invoiceData->land_use_charge_assessment_id);
                    $revenueStreamItem = DB::table("land_use_charge_assessment_records")->where([
                        "land_use_charge_assessment_id" => $revenueStream->land_use_charge_assessment_id
                    ])
                    ->leftJoin("land_use_charge_assessment_types","land_use_charge_assessment_types.id","land_use_charge_assessment_records.land_use_charge_assessment_type_id")
                        ->select(
                           DB::raw("Round(land_use_charge_assessment_records.tax_base_amount - land_use_charge_assessment_records.amount_paid,2) as amount_due"),
                            "land_use_charge_assessment_records.amount_paid",
                            "land_use_charge_assessment_records.id",
                            "land_use_charge_assessment_types.land_rate_type as item_name"
                        )->get();
                  }                
                
                  //   Now check if all items are to be paid or a few was selected 
                if($revenueStream && $revenueStreamItem){
                    $status = true;
                    $responseMessage = "Assessment and Assessment Record found";
                }else{
                    $responseMessage = "No Assessment or Assessment record was found for the provided invoice number";
                }           
               
            } else {
                $responseMessage = "No record found for the provided invoice number";
            }
            $revenueStream->items = $revenueStreamItem;
            $responseData = $revenueStream;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@getAssessmentDetailsForPaymentSelection'));
        return $res;
    }
   

    /**This is to get the invoices base on a search parameters */
    public function searchInvoiceFromListOfInputs(Request $request)
    {
        $IND = "IND";
        $CMP = "CMP";
        $INDAppID = 3;
        $CMPAppID = 1;
        $responseData = null;
        $responseMessage = "";
        $error = null;
        $status = false;
        $request->validate([
            'phone'=>['nullable',"string","exists:users,phone"],
            'taxpayer_id'=>['nullable',"string"],
            'assessment_id'=>['nullable',"string"],
            'invoice_number'=>['nullable',"string","exists:invoices,invoice_number"],
            "per_page" => ['nullable',"integer"]
        ],
        [
            "phone.exists" => "Invalid phone number provided",
            "invoice_number.exists" => "Invalid invoice number provided"
        ]
        );
        try {
            $taxpayerData =null;
            $invoiceData =null;
            $taxpayerSubString ='';
            $taxpayerData =null;
            $taxpayerDataFromPhone =null;
            $whtAssessment=null;
            $monthlyAssessment =null;
            $mdaAssessment =null;
            $capitalGainAssessment =null;
            $businessPremiseAssessment =null;
            $landuseChargeAssessment = null;
            $directAssessment =null;
            $stampdutyAssessment =null;
           
            // The logic is to get taxpayer data and use same to check the invoices table and return all invoices related to that taxpayer that still has pending payments
                if($request->filled("invoice_number")){
                    $invoiceData = DB::table("invoices")->where(['invoice_number' => $request->invoice_number])->whereRaw("amount_due > amount_paid")
                    ->leftJoin("corporates","corporates.taxpayer_id","invoices.payer_id")
                    ->leftJoin("individuals","individuals.taxpayer_id","invoices.payer_id")
                    ->select(
                    "invoices.invoice_number",
                    'invoices.amount_paid',
                    DB::raw('invoices.amount_due - invoices.amount_paid as amount_due'),
                    'invoices.payment_status',
                    'invoices.description',
                    'invoices.payer_id as taxpayer_id',
                    'invoices.phone_number',
                    'invoices.email',
                    DB::raw($this->cases()), 
                    DB::raw($this->corporatesAndIndividualsCase()),
                );
            }
            elseif($request->filled("assessment_id")){//we need to go through all the assessments tables to know which will have a matching id
                $assessmentID = $request->assessment_id;
                $assessmentIDKeyToBereturned="";
                $primaryKeyId ="";
                $tableToJionWith="";
                $whtAssessment = WHTAssessment::where(['wht_assessment_id' =>$assessmentID])->first();
                $stampdutyAssessment = StampDutyAssessment::where(['stamp_duty_assessment_id' =>$assessmentID])->first();
                $businessPremiseAssessment = BusinessPremissAssessment::where(['business_premise_assessment_id' =>$assessmentID])->first();
                $landuseChargeAssessment = LandUseChargeAssessment::where(['land_use_charge_assessment_id' =>$assessmentID])->first();
                $capitalGainAssessment = CapitalGainAssessment::where(['capital_gain_assessment_id' =>$assessmentID])->first();
                $directAssessment = DirectAssessment::where(['assessment_id' =>$assessmentID])->first();
                $monthlyAssessment = Assessment::where(['assessment_id' =>$assessmentID])->first();
                $mdaAssessment = MDAAssessment::where(['mda_assessment_id' =>$assessmentID])->first();
                // Note: Reassessment can not be searched using assessment id
            

                // Check which assessment will return data and use same to get the taxpayer information
                if(!is_null($landuseChargeAssessment))
                {
                    $invoiceData = DB::table("invoices")->where(['land_use_charge_assessment_id' => $landuseChargeAssessment->id])->whereRaw("amount_due > amount_paid");
                    $assessmentIDKeyToBereturned = "land_use_charge_assessment_id";
                    $tableToJionWith = "land_use_charge_assessments";
                    // land_use_charge_assessment_id
                }
                else if(!is_null($businessPremiseAssessment))
                {
                    $invoiceData = DB::table("invoices")->where(['business_premise_assessment_id' => $businessPremiseAssessment->id])->whereRaw("amount_due > amount_paid");
                    $assessmentIDKeyToBereturned = "business_premise_assessment_id";
                    
                }
            
                else if(!is_null($mdaAssessment))
                {
                    $invoiceData = DB::table("invoices")->where(['mda_assessment_id' => $mdaAssessment->id])->whereRaw("amount_due > amount_paid");
                    $assessmentIDKeyToBereturned = "mda_assessment_id";
                    
                }
               elseif(!is_null($monthlyAssessment))
                {
                    $invoiceData = DB::table("invoices")->where(['assessment_id' => $monthlyAssessment->id])->whereRaw("amount_due > amount_paid");
                    $assessmentIDKeyToBereturned = "assessment_id";
                }
                else if(!is_null($directAssessment))
                {
                    $invoiceData = DB::table("invoices")->where(['direct_assessment_id' => $directAssessment->id])->whereRaw("amount_due > amount_paid");
                    $assessmentIDKeyToBereturned = "direct_assessment_id";
                }
                else if(!is_null($whtAssessment))
                {
                    $invoiceData = DB::table("invoices")->where(['wht_assessment_id' => $whtAssessment->id])->whereRaw("amount_due > amount_paid");
                    $assessmentIDKeyToBereturned = "wht_assessment_id";
                }
                
                elseif(!is_null($stampdutyAssessment))
                {
                    $invoiceData = DB::table("invoices")->where(['stamp_duty_assessment_id' => $stampdutyAssessment->id])->whereRaw("amount_due > amount_paid");
                    $assessmentIDKeyToBereturned = "stamp_duty_assessment_id";
                }

                elseif(!is_null($capitalGainAssessment))
                {
                    $invoiceData = DB::table("invoices")->where(['capital_gain_assessment_id' => $capitalGainAssessment->id])->whereRaw("amount_due > amount_paid");
                    $assessmentIDKeyToBereturned = "capital_gain_assessment_id";
                }
                else{
                    $responseMessage = "Invalid assessment id provided";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@searchInvoiceFromListOfInputs'));
                    return $res;
                }

                $invoiceData = $invoiceData
                ->leftJoin("corporates","corporates.taxpayer_id","invoices.payer_id")
                ->leftJoin("individuals","individuals.taxpayer_id","invoices.payer_id")
                ->select(
                "invoices.invoice_number",
                'invoices.amount_paid',
                DB::raw('invoices.amount_due - invoices.amount_paid as amount_due'),
                'invoices.payment_status',
                'invoices.description',
                'invoices.payer_id as taxpayer_id',
                'invoices.phone_number',
                'invoices.email',
                "invoices.$assessmentIDKeyToBereturned as assessment_id",
                DB::raw($this->corporatesAndIndividualsCase()),
                );
                
            }
            else{ 
                
                // If the user wants to search with taxpayer id
                if($request->filled("taxpayer_id")){
                    $taxpayerSubString = substr($request->taxpayer_id,0,3);
                    if($taxpayerSubString == $IND){
                        $taxpayerData = Individual::where(['taxpayer_id' => $request->taxpayer_id])->first();
                    }elseif($taxpayerSubString == $CMP){
                        $taxpayerData = Corporate::where(['taxpayer_id' => $request->taxpayer_id])->first();
                    }
                }
                // If the use wants to search with phone
                if($request->filled("phone")){
                    $user = User::where(['phone' => $request->phone])->first();
                    if($user->application_id==$INDAppID){//this is an individual taxpayer
                        $taxpayerDataFromPhone = Individual::find($user->individual_id);
                    }elseif($user->application_id== $CMPAppID){//this is a corporate taxpayer
                        $taxpayerDataFromPhone = Corporate::find($user->corporate_id);
                    }
                }
                // Check which between phone and taxpayer ID returns data
                if($taxpayerDataFromPhone && !is_null($taxpayerDataFromPhone)){
                    $taxpayerData = $taxpayerDataFromPhone;
                }
                // We nees to be sure that the search ruturned a value before proceeding
                if(!is_null($taxpayerData)){
                // Now using the taxpayerData above check the invoices table and fetch the corrensponding records
                    $invoiceData = DB::table("invoices")->where(['payer_id' => $taxpayerData->taxpayer_id])->whereRaw("invoices.amount_due > invoices.amount_paid")
                    ->leftJoin("corporates","corporates.taxpayer_id","invoices.payer_id")
                    ->leftJoin("individuals","individuals.taxpayer_id","invoices.payer_id")
                    
                    ->select(
                        "invoices.invoice_number",
                        'invoices.amount_paid',
                         DB::raw('invoices.amount_due - invoices.amount_paid as amount_due'),
                        'invoices.payment_status',
                        'invoices.description',
                        'invoices.payer_id as taxpayer_id',
                        'invoices.phone_number',
                        'invoices.email',
                        DB::raw($this->cases()),
                        DB::raw($this->corporatesAndIndividualsCase()),
                    )->orderBy("invoices.created_at",'DESC');
                }else{

                    $responseMessage = "Invalid taxpayer id provided";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@searchInvoiceFromListOfInputs'));
                    return $res;
                }
                // Check if there is pagination and paginate accordingly
            }

            if($request->filled("per_page")){
                $invoiceData =  $invoiceData->paginate((int) $request->per_page);
            }else{
                $invoiceData =  $invoiceData->get();
            }

            if(!is_null($invoiceData) && count($invoiceData) > 0){
                $status = true;
                $responseData = $invoiceData;
                $responseMessage = "Invoices found";
            }else{
                $responseMessage= "No data found";
            }

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@searchInvoiceFromListOfInputs'));
        return $res;
    }

    private function cases()
    {
        return '(
            CASE
             WHEN invoices.assessment_id is not null THEN invoices.assessment_id
             WHEN  invoices.reassessment_id is NOT null THEN invoices.reassessment_id 
             WHEN  invoices.wht_assessment_id is NOT null THEN invoices.wht_assessment_id
             WHEN  invoices.land_use_charge_assessment_id is NOT null THEN invoices. land_use_charge_assessment_id
             WHEN  invoices.business_premise_assessment_id is NOT null THEN invoices.business_premise_assessment_id
             WHEN  invoices.capital_gain_assessment_id is NOT null THEN invoices.capital_gain_assessment_id
             WHEN  invoices.stamp_duty_assessment_id is NOT null THEN invoices.stamp_duty_assessment_id
             WHEN  invoices.mda_assessment_id is NOT null THEN invoices.mda_assessment_id
             WHEN  invoices.direct_assessment_id is NOT null THEN invoices.direct_assessment_id
            END
        ) AS assessment_id';
    }

    /**This function is meant to return cases for all assessments so we can dynamicaly get their name */
    private function corporatesAndIndividualsCase()
    {
        return '(
            CASE
             WHEN corporates.taxpayer_id is not null THEN corporates.company_name
             WHEN individuals.taxpayer_id is not null THEN individuals.first_name
            END
        ) AS assessment_name';
    }
    /**This function is meant to return cases for all assessments so we can dynamicaly get their name */
    private function remittaCorporatesAndIndividualsCase()
    {
        return '(
            CASE
             WHEN corporates.taxpayer_id is not null THEN corporates.company_name
             WHEN individuals.taxpayer_id is not null THEN individuals.first_name
            END
        ) AS taxpayerName';
    }

    private function checkForMaxAmountDue($invoice,$itemId,$amount):array
    {
        $errorMessage ="";
        $error=false;
        $itemAmount=0;
        if(!is_null($invoice->mda_assessment_id) && $invoice->mda_assessment_id > 0){//mda assessment records will be used tax_base_amount
            $assessmentRecord = MDAAssessmentRecord::find($itemId);
            $itemAmount = $assessmentRecord->tax_base_amount - $assessmentRecord->amount_paid;
        }
       
        elseif(!is_null($invoice->business_premise_assessment_id) && $invoice->business_premise_assessment_id > 0){
            $assessmentRecord = BusinessPremissAssessment::find($itemId);
            $itemAmount = $assessmentRecord->amount_to_pay_as_tax -$assessmentRecord->amount_paid;
        }
        
        elseif(!is_null($invoice->capital_gain_assessment_id) && $invoice->capital_gain_assessment_id > 0){//BP assessment records will be used capital_gain_assessment_id
            $assessmentRecord = CapitalGainAssessment::find($itemId);
            $itemAmount = $assessmentRecord->amount_to_pay_as_tax - $assessmentRecord->amount_paid;
        }
        elseif(!is_null($invoice->stamp_duty_assessment_id) && $invoice->stamp_duty_assessment_id > 0){
            $assessmentRecord = StampDutyAssessmentRecord::find($itemId);
            $itemAmount = $assessmentRecord->tax_due - $assessmentRecord->amount_paid;
        }
        elseif(!is_null($invoice->wht_assessment_id) && $invoice->wht_assessment_id > 0){
            $assessmentRecord = WhtAssessmentRecord::find($itemId);
            $itemAmount = $assessmentRecord->amount_to_pay - $assessmentRecord->amount_paid;
        }
        elseif(!is_null($invoice->land_use_charge_assessment_id) && $invoice->land_use_charge_assessment_id > 0){
            $assessmentRecord = LandUseChargeAssessmentRecord::find($itemId);
            $itemAmount = $assessmentRecord->tax_base_amount - $assessmentRecord->amount_paid;
        }
        elseif(!is_null($invoice->direct_assessment_id) && $invoice->direct_assessment_id > 0){
            $assessmentRecord = DirectAssessment::find($itemId);
            $itemAmount = $assessmentRecord->amount_due - $assessmentRecord->amount_paid;
        }
        elseif(!is_null($invoice->assessment_id) && $invoice->assessment_id > 0){
            $assessmentRecord = Assessment::find($itemId);
            $itemAmount = $assessmentRecord->monthly_tax_due - $assessmentRecord->amount_paid;
        }
        elseif(!is_null($invoice->reassessment_id) && $invoice->reassessment_id > 0){
            $assessmentRecord = Reassessment::find($itemId);
            $itemAmount = $assessmentRecord->amount - $assessmentRecord->amount_paid;
        }

        if($amount > $itemAmount){
            $errorMessage = "The amount to pay of ₦$amount must not be greater than the assessment amount of ₦$itemAmount";
            $error=true;
        }
        return ['error'=> $error, "message"=> $errorMessage];
    }

    public function getMultipleAssessmentsDetailsForPaymentSelection(Request $request)
    {

        $responseData = null;
        $responseMessage = "";
        $error = null;
        $status = false;
        
        $request->validate([
            'phone'=>['nullable',"string","exists:users,phone"],
            'taxpayer_id'=>['nullable',"string"],
            'assessment_id'=>['nullable',"string"],
            'invoice_number'=>['nullable',"string","exists:invoices,invoice_number"],
            "per_page" => ['nullable',"integer"]
        ],
        [
            "phone.exists" => "Invalid phone number provided",
            "invoice_number.exists" => "Invalid invoice number provided"
        ]
       );
        try {
            
            
            $invoiceNumbersStatus = self::getInvoicesFromListOfInputs($request);

            if($invoiceNumbersStatus['status'] ==false){
                $responseMessage = $invoiceNumbersStatus['message'];
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@getAssessmentDetailsForPaymentSelection'));
                return $res;
            }

            $invoiceNumbers =[];
            foreach($invoiceNumbersStatus['data'] as $number){
                $invoiceNumbers[] = $number->invoiceNumber;
            }
            
            $invoiceRecords = DB::table("invoices")->whereIn('invoice_number',$invoiceNumbers)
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

            $revenueStreamData =[];
            $merchantId =config('const.nownowcbs_marchant_id');
            $ciphering = "AES-128-CTR";
            $options = 0;
            $encryption_iv = '1234567891011121';
            $encryption_key = "ras";
            $encryption = openssl_encrypt($merchantId, $ciphering,
            $encryption_key, $options, $encryption_iv);
  
  

            if ($invoiceRecords) {
               foreach($invoiceRecords as $invoiceData){
                
                // Except for MDA revenue stream, according to product developers, all other streams will have a revenueTypeId of 1
                
                $invoiceData->merchantId= $encryption;//for data retrieval from CBS

                $payerID = $invoiceData->taxpayerID;
                if (substr($payerID, 0, 3) == TaxpayerType::CMP) {
                    $taxpayerRecords = Corporate::where(['taxpayer_id' => $payerID])->first();
                    $taxpayerName = $taxpayerRecords->company_name;
                    $invoiceData->nameOnInvoice = $taxpayerName;
                }
                if (substr($payerID, 0, 3) == TaxpayerType::IND) {
                    $taxpayerRecords = Individual::where(['taxpayer_id' => $payerID])->first();
                    $taxpayerName = $taxpayerRecords->first_name . " " . $taxpayerRecords->surname;
                    $invoiceData->nameOnInvoice = $taxpayerName;
                }

                   if ($invoiceData->wht_assessment_id !==0 && $invoiceData->wht_assessment_id !==null) {
                       $revenueStream = WHTAssessment::find($invoiceData->wht_assessment_id);
                       $revenueStreamItem = DB::table('wht_assessment_records')->where([
                         "wht_assessment_id" => $revenueStream->wht_assessment_id
                       ])->select(
                           DB::raw("Round(wht_assessment_records.amount_to_pay - wht_assessment_records.amount_paid,2) as itemAmountDue"),
                           "wht_assessment_records.payment_type as itemName",
                           "wht_assessment_records.id as itemId",
                           "wht_assessment_records.amount_paid as itemAmountPaid"
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();

                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                     }
    
                   if ($invoiceData->direct_assessment_id !==0 && $invoiceData->direct_assessment_id !==null) {
                       $revenueStream = DirectAssessment::find($invoiceData->direct_assessment_id);
                       $revenueStreamItem = DB::table("direct_assessments")->where([
                         "direct_assessments.id" => $revenueStream->id
                       ])->leftJoin("individuals","individuals.taxpayer_id","direct_assessments.taxpayer_id")
                       ->select(
                           DB::raw("Round(direct_assessments.amount_due - direct_assessments.amount_paid,2) as itemAmoutnDue"),
                           "direct_assessments.amount_paid as itemAmountPaid",
                           "direct_assessments.id as itemId",
                           "individuals.first_name as itemName"
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                   
                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                     }
                   
                     if ($invoiceData->capital_gain_assessment_id !==0 && $invoiceData->capital_gain_assessment_id !==null) {
                       $revenueStream = CapitalGainAssessment::find($invoiceData->capital_gain_assessment_id);
                       $tableToJionWith = "";
                       $itemName="";
                       if(substr($revenueStream->taxpayer_id,0,3)=="IND"){
                           $tableToJionWith = "individuals";
                           $itemName = "first_name";
                       }
                       if(substr($revenueStream->taxpayer_id,0,3)=="CMP"){
                           $tableToJionWith = "corporates";
                           $itemName = "company_name";
                       }
                       $revenueStreamItem = DB::table("capital_gain_assessments")
                       ->where(['capital_gain_assessments.id'=>$invoiceData->capital_gain_assessment_id])
                       ->leftJoin($tableToJionWith,$tableToJionWith.".taxpayer_id","capital_gain_assessments.taxpayer_id")
                       ->select(
                           "$tableToJionWith.$itemName as itemName",
                           "capital_gain_assessments.amount_paid as itemAmountPaid",
                           DB::raw("capital_gain_assessments.amount_to_pay_as_tax - capital_gain_assessments.amount_paid  as itemAmountDue"),
                           "capital_gain_assessments.id as itemId"
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();

                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                    }
    
                   if ($invoiceData->business_premise_assessment_id !==0 && $invoiceData->business_premise_assessment_id !==null) {
                       $revenueStream = BusinessPremissAssessment::find($invoiceData->business_premise_assessment_id);                    
                       $revenueStreamItem = DB::table("business_premiss_assessments")
                       ->where([
                         "business_premise_assessment_id" => $revenueStream->business_premise_assessment_id
                       ])
                       ->leftJoin("businesses","businesses.id","business_premiss_assessments.business_id")
                       ->select(
                           "businesses.business_name as itemName",
                          DB::raw("Round(business_premiss_assessments.amount_to_pay_as_tax - business_premiss_assessments.amount_paid,2) as itemAmountDue"),
                           "business_premiss_assessments.id itemId",
                           "business_premiss_assessments.amount_paid as itemAmountPaid",
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                     }
    
                   if ($invoiceData->assessment_id !==0 && $invoiceData->assessment_id !==null) {
                      
                       $revenueStream = Assessment::find($invoiceData->assessment_id);
                      
                       $revenueStreamItem = DB::table("monthly_assessments")->where([
                         "assessment_id" => $revenueStream->assessment_id
                       ])
                       ->leftJoin("businesses","businesses.id","monthly_assessments.business_id")
                       ->select(
                           "businesses.business_name as itemName",
                          DB::raw("Round(monthly_assessments.monthly_tax_due - monthly_assessments.amount_paid,2)  as itemAmountDue"),
                           "monthly_assessments.id as itemId",
                           "monthly_assessments.amount_paid as itemAmountPaid"
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                       
                       $invoiceData->items = $revenueStreamItem;
                    //    $invoiceData->revenueTypeId =1;
                       array_push($revenueStreamData,$invoiceData);
                     }
                   if ($invoiceData->reassessment_id !==0 && $invoiceData->reassessment_id !==null) {
                      
                       $revenueStream = Reassessment::find($invoiceData->reassessment_id);
                      
                       $revenueStreamItem = DB::table("reassessments")->where([
                         "reassessments.id" => $invoiceData->reassessment_id
                       ])
                       ->leftJoin("businesses","businesses.id","reassessments.business_id")
                       ->select(
                           "businesses.business_name as itemName",
                           DB::raw("Round(reassessments.amount - reassessments.amount_paid,2) as itemAmountDue"),
                           "reassessments.id as itemId",
                           "reassessments.amount_paid as itemAmountPaid",
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                    }
    
                   if ($invoiceData->stamp_duty_assessment_id !==0 && $invoiceData->stamp_duty_assessment_id !==null) {
                    
                       $revenueStream = StampDutyAssessment::find($invoiceData->stamp_duty_assessment_id);
                       $revenueStreamItem = DB::table("stamp_duty_assessment_records")
                       ->where([
                         "stamp_duty_assessment_id" => $revenueStream->stamp_duty_assessment_id
                       ])
                       ->leftJoin("stamp_duty_instrument_types","stamp_duty_instrument_types.id","stamp_duty_assessment_records.stamp_duty_instrument_type_id")
                       ->select(
                        DB::raw("Round(stamp_duty_assessment_records.tax_due - stamp_duty_assessment_records.amount_paid,2) as itemAmountDue"),
                           "stamp_duty_assessment_records.amount_paid as itemAmountPaid",
                           "stamp_duty_assessment_records.id as itemId",
                           "stamp_duty_instrument_types.instrument_type as itemName"
                        )->addSelect(DB::raw("'1' as revenueTypeId"))
                        ->addSelect(DB::raw("'false' as isMDA"))->get();

                        
                        $invoiceData->items = $revenueStreamItem;
                        array_push($revenueStreamData,$invoiceData);

                    }
                   
                   if ($invoiceData->mda_assessment_id !==0 && $invoiceData->mda_assessment_id !==null) {
                       $revenueStream = MDAAssessment::find($invoiceData->mda_assessment_id);
                       $revenueStreamItem = DB::table("m_d_a_assessment_records")->where([
                           "m_d_a_assessment_records.mda_assessment_id" => $revenueStream->mda_assessment_id
                           ])
                           ->leftJoin('m_d_a_revenue_subhead_items','m_d_a_revenue_subhead_items.id','m_d_a_assessment_records.mda_assessment_type_id')
                           
                           ->leftJoin('m_d_a_revenue_sub_heads','m_d_a_revenue_sub_heads.id','m_d_a_revenue_subhead_items.mda_revenue_subhead_id')
                           
                           ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')
                           
                           ->leftJoin('m_d_a_assessments','m_d_a_assessments.mda_assessment_id','m_d_a_assessment_records.mda_assessment_id')
                           ->select(
                            DB::raw("Round(m_d_a_assessment_records.tax_base_amount - m_d_a_assessment_records.amount_paid,2) as itemAmountDue"),
                               "m_d_a_assessment_records.amount_paid as itemAmountPaid",
                               "m_d_a_assessment_records.id as itemId",
                               "m_d_a_revenue_subhead_items.mda_revenue_subhead_item_name as itemName",
                               "m_d_a_assessment_records.revenue_type_id as revenueTypeId"
                           )->addSelect(DB::raw("'true' as isMDA"))->get();

                        $invoiceData->items = $revenueStreamItem;
                            array_push($revenueStreamData,$invoiceData);
                     }
    
                   if ($invoiceData->land_use_charge_assessment_id !==0 && $invoiceData->land_use_charge_assessment_id !==null) {
                   
                       $revenueStream = LandUseChargeAssessment::find($invoiceData->land_use_charge_assessment_id);
                       $revenueStreamItem = DB::table("land_use_charge_assessment_records")->where([
                           "land_use_charge_assessment_id" => $revenueStream->land_use_charge_assessment_id
                       ])
                       ->leftJoin("land_use_charge_assessment_types","land_use_charge_assessment_types.id","land_use_charge_assessment_records.land_use_charge_assessment_type_id")
                           ->select(
                            DB::raw("Round(land_use_charge_assessment_records.tax_base_amount - land_use_charge_assessment_records.amount_paid,2) as itemAmountDue"),
                               "land_use_charge_assessment_records.amount_paid as itemAmountPaid",
                               "land_use_charge_assessment_records.id as itemId",
                               "land_use_charge_assessment_types.land_rate_type as itemName"
                           )
                           ->addSelect(DB::raw("'1' as revenueTypeId"))->get()
                           ->addSelect(DB::raw("'false' as isMDA"))->get();

                           
                           $invoiceData->items = $revenueStreamItem;

                            array_push($revenueStreamData,$invoiceData);
                     } 
                     
                    //  we don't need to send this information to Remitta
                     unset($invoiceData->direct_assessment_id);
                     unset($invoiceData->land_use_charge_assessment_id);
                     unset($invoiceData->capital_gain_assessment_id);
                     unset($invoiceData->business_premise_assessment_id);
                     unset($invoiceData->stamp_duty_assessment_id);
                     unset($invoiceData->mda_assessment_id);
                     unset($invoiceData->wht_assessment_id);
                     unset($invoiceData->reassessment_id);
                     unset($invoiceData->assessment_id);
               }
                
                  //   Now check if all items are to be paid or a few was selected 
                if(count($revenueStreamData) > 0 && $revenueStreamItem){
                    $status = true;
                    $responseMessage = "Assessment and Assessment Record found";
                }else{
                    $responseMessage = "No Assessment or Assessment record was found for the provided invoice number";
                }           
               
            } else {
                $responseMessage = "No record found for the provided invoice number";
            }
            
            $responseData = $revenueStreamData;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@getAssessmentDetailsForPaymentSelection'));
        return $res;
    }
   
     /**This is to get the invoices base on a search parameters */
     public function remittaSearchInvoiceFromListOfInputs(Request $request)
     {
         $IND = "IND";
         $CMP = "CMP";
         $INDAppID = 3;
         $CMPAppID = 1;
         $responseData = null;
         $responseMessage = "";
         $error = null;
         $status = false;
         $request->validate([
             'phone'=>['nullable',"string","exists:users,phone"],
             'taxpayer_id'=>['nullable',"string"],
             'assessment_id'=>['nullable',"string"],
             'invoice_number'=>['nullable',"string","exists:invoices,invoice_number"],
             "per_page" => ['nullable',"integer"]
         ],
         [
             "phone.exists" => "Invalid phone number provided",
             "invoice_number.exists" => "Invalid invoice number provided"
         ]
        );
         try {
             $taxpayerData =null;
             $invoiceData =null;
             $taxpayerSubString ='';
             $taxpayerData =null;
             $taxpayerDataFromPhone =null;
             $whtAssessment=null;
             $monthlyAssessment =null;
             $mdaAssessment =null;
             $capitalGainAssessment =null;
             $businessPremiseAssessment =null;
             $landuseChargeAssessment = null;
             $directAssessment =null;
             $stampdutyAssessment =null;
            
             // The logic is to get taxpayer data and use same to check the invoices table and return all invoices related to that taxpayer that still has pending payments
                 if($request->filled("invoice_number")){
                     $invoiceData = DB::table("invoices")->where(['invoice_number' => $request->invoice_number])->whereRaw("amount_due > amount_paid")
                     ->leftJoin("corporates","corporates.taxpayer_id","invoices.payer_id")
                     ->leftJoin("individuals","individuals.taxpayer_id","invoices.payer_id")
                     ->select(
                     "invoices.invoice_number as invoiceNumber",
                     'invoices.amount_paid as amountPaid',
                     DB::raw('invoices.amount_due - invoices.amount_paid as amountDue'),
                     'invoices.payment_status as paymentStatus',
                     'invoices.description',
                     'invoices.payer_id as taxpayerId',
                     'invoices.phone_number as phoneNumber',
                     'invoices.email as emailAddress',
                     DB::raw($this->cases()), 
                     DB::raw($this->remittaCorporatesAndIndividualsCase()),
                 );
             }
             elseif($request->filled("assessment_id")){//we need to go through all the assessments tables to know which will have a matching id
                 $assessmentID = $request->assessment_id;
                 $assessmentIDKeyToBereturned="";
                 
                 $whtAssessment = WHTAssessment::where(['wht_assessment_id' =>$assessmentID])->first();
                 $stampdutyAssessment = StampDutyAssessment::where(['stamp_duty_assessment_id' =>$assessmentID])->first();
                 $businessPremiseAssessment = BusinessPremissAssessment::where(['business_premise_assessment_id' =>$assessmentID])->first();
                 $landuseChargeAssessment = LandUseChargeAssessment::where(['land_use_charge_assessment_id' =>$assessmentID])->first();
                 $capitalGainAssessment = CapitalGainAssessment::where(['capital_gain_assessment_id' =>$assessmentID])->first();
                 $directAssessment = DirectAssessment::where(['assessment_id' =>$assessmentID])->first();
                 $monthlyAssessment = Assessment::where(['assessment_id' =>$assessmentID])->first();
                 $mdaAssessment = MDAAssessment::where(['mda_assessment_id' =>$assessmentID])->first();
                 // Note: Reassessment can not be searched using assessment id
             
 
                 // Check which assessment will return data and use same to get the taxpayer information
                 if(!is_null($landuseChargeAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['land_use_charge_assessment_id' => $landuseChargeAssessment->id])->whereRaw("amount_due > amount_paid");
                     $assessmentIDKeyToBereturned = "land_use_charge_assessment_id";
                 }
                 else if(!is_null($businessPremiseAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['business_premise_assessment_id' => $businessPremiseAssessment->id])->whereRaw("amount_due > amount_paid");
                     $assessmentIDKeyToBereturned = "business_premise_assessment_id";
                     
                 }
             
                 else if(!is_null($mdaAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['mda_assessment_id' => $mdaAssessment->id])->whereRaw("amount_due > amount_paid");
                     $assessmentIDKeyToBereturned = "mda_assessment_id";
                     
                 }
                elseif(!is_null($monthlyAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['assessment_id' => $monthlyAssessment->id])->whereRaw("amount_due > amount_paid");
                     $assessmentIDKeyToBereturned = "assessment_id";
                 }
                 else if(!is_null($directAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['direct_assessment_id' => $directAssessment->id])->whereRaw("amount_due > amount_paid");
                     $assessmentIDKeyToBereturned = "direct_assessment_id";
                 }
                 else if(!is_null($whtAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['wht_assessment_id' => $whtAssessment->id])->whereRaw("amount_due > amount_paid");
                     $assessmentIDKeyToBereturned = "wht_assessment_id";
                 }
                 
                 elseif(!is_null($stampdutyAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['stamp_duty_assessment_id' => $stampdutyAssessment->id])->whereRaw("amount_due > amount_paid");
                     $assessmentIDKeyToBereturned = "stamp_duty_assessment_id";
                 }
 
                 elseif(!is_null($capitalGainAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['capital_gain_assessment_id' => $capitalGainAssessment->id])->whereRaw("amount_due > amount_paid");
                     $assessmentIDKeyToBereturned = "capital_gain_assessment_id";
                 }
                 else{
                     $responseMessage = "Invalid assessment id provided";
                     $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                     write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@searchInvoiceFromListOfInputs'));
                     return $res;
                 }
 
                 $invoiceData = $invoiceData
                 ->leftJoin("corporates","corporates.taxpayer_id","invoices.payer_id")
                 ->leftJoin("individuals","individuals.taxpayer_id","invoices.payer_id")
                 ->select(
                 "invoices.invoice_number as invoiceNumber",
                 'invoices.amount_paid as amountPaid',
                 DB::raw('invoices.amount_due - invoices.amount_paid as amountDue'),
                 'invoices.payment_status as paymentStatus',
                 'invoices.description',
                 'invoices.payer_id as taxpayerId',
                 'invoices.phone_number as phoneNumber',
                 'invoices.email as emailAddress',
                 "invoices.$assessmentIDKeyToBereturned as assessment_id",
                 DB::raw($this->remittaCorporatesAndIndividualsCase()),
                 );
                 
             }
             else{ 
                 
                 // If the user wants to search with taxpayer id
                 if($request->filled("taxpayer_id")){
                     $taxpayerSubString = substr($request->taxpayer_id,0,3);
                     if($taxpayerSubString == $IND){
                         $taxpayerData = Individual::where(['taxpayer_id' => $request->taxpayer_id])->first();
                     }elseif($taxpayerSubString == $CMP){
                         $taxpayerData = Corporate::where(['taxpayer_id' => $request->taxpayer_id])->first();
                     }
                 }
                 // If the use wants to search with phone
                 if($request->filled("phone")){
                     $user = User::where(['phone' => $request->phone])->first();
                     if($user->application_id==$INDAppID){//this is an individual taxpayer
                         $taxpayerDataFromPhone = Individual::find($user->individual_id);
                     }elseif($user->application_id== $CMPAppID){//this is a corporate taxpayer
                         $taxpayerDataFromPhone = Corporate::find($user->corporate_id);
                     }
                 }
                 // Check which between phone and taxpayer ID returns data
                 if($taxpayerDataFromPhone && !is_null($taxpayerDataFromPhone)){
                     $taxpayerData = $taxpayerDataFromPhone;
                 }
                 // We nees to be sure that the search ruturned a value before proceeding
                 if(!is_null($taxpayerData)){
                 // Now using the taxpayerData above check the invoices table and fetch the corrensponding records
                     $invoiceData = DB::table("invoices")->where(['invoices.phone_number' => $taxpayerData->phone])->whereRaw("invoices.amount_due > invoices.amount_paid")
                     ->leftJoin("corporates","corporates.taxpayer_id","invoices.payer_id")
                     ->leftJoin("individuals","individuals.taxpayer_id","invoices.payer_id")
                     
                     ->select(
                        "invoices.invoice_number as invoiceNumber",
                        'invoices.amount_paid as amountPaid',
                        DB::raw('invoices.amount_due - invoices.amount_paid as amountDue'),
                        'invoices.payment_status as paymentStatus',
                        'invoices.description',
                        'invoices.payer_id as taxpayerId',
                        'invoices.phone_number as phoneNumber',
                        'invoices.email as emailAddress',
                         DB::raw($this->cases()),
                         DB::raw($this->remittaCorporatesAndIndividualsCase()),
                     )->orderBy("invoices.created_at",'DESC');
                 }else{
 
                     $responseMessage = "Invalid taxpayer id provided";
                     $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                     write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@searchInvoiceFromListOfInputs'));
                     return $res;
                 }
                 // Check if there is pagination and paginate accordingly
             }
 
             if($request->filled("per_page")){
                 $invoiceData =  $invoiceData->paginate((int) $request->per_page);
             }else{
                 $invoiceData =  $invoiceData->get();
             }
 
             if(!is_null($invoiceData) && count($invoiceData) > 0){
                 $status = true;
                 $responseData = $invoiceData;
                 $responseMessage = "Invoices found";
             }else{
                 $responseMessage= "No data found";
             }
 
         } catch (Throwable $e) {
             $responseMessage = 'Error has occured.';
             $error = LogUtils::errorLog($e);
         }
 
         $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
         write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@searchInvoiceFromListOfInputs'));
         return $res;
     }
     

     /**This is to get the invoices base on a search parameters */
     public static function getInvoicesFromListOfInputs(Request $request)
     {
         $IND = "IND";
         $CMP = "CMP";
         $INDAppID = 3;
         $CMPAppID = 1;
         $responseData = null;
         $responseMessage = "";
         $error = null;
         $status = false;
         
         try {
             $taxpayerData =null;
             $invoiceData =null;
             $taxpayerSubString ='';
             $taxpayerData =null;
             $taxpayerDataFromPhone =null;
             $whtAssessment=null;
             $monthlyAssessment =null;
             $mdaAssessment =null;
             $capitalGainAssessment =null;
             $businessPremiseAssessment =null;
             $landuseChargeAssessment = null;
             $directAssessment =null;
             $stampdutyAssessment =null;
            
             // The logic is to get taxpayer data and use same to check the invoices table and return all invoices related to that taxpayer that still has pending payments
                 if($request->filled("invoice_number")){
                     $invoiceData = DB::table("invoices")->where(['invoice_number' => $request->invoice_number])->whereRaw("amount_due > amount_paid")
                     ->select(
                     "invoices.invoice_number as invoiceNumber",                     
                 );
             }
             elseif($request->filled("assessment_id")){//we need to go through all the assessments tables to know which will have a matching id
                 $assessmentID = $request->assessment_id;
                 
                 $whtAssessment = WHTAssessment::where(['wht_assessment_id' =>$assessmentID])->first();
                 $stampdutyAssessment = StampDutyAssessment::where(['stamp_duty_assessment_id' =>$assessmentID])->first();
                 $businessPremiseAssessment = BusinessPremissAssessment::where(['business_premise_assessment_id' =>$assessmentID])->first();
                 $landuseChargeAssessment = LandUseChargeAssessment::where(['land_use_charge_assessment_id' =>$assessmentID])->first();
                 $capitalGainAssessment = CapitalGainAssessment::where(['capital_gain_assessment_id' =>$assessmentID])->first();
                 $directAssessment = DirectAssessment::where(['assessment_id' =>$assessmentID])->first();
                 $monthlyAssessment = Assessment::where(['assessment_id' =>$assessmentID])->first();
                 $mdaAssessment = MDAAssessment::where(['mda_assessment_id' =>$assessmentID])->first();
                 // Note: Reassessment can not be searched using assessment id
             
 
                 // Check which assessment will return data and use same to get the taxpayer information
                 if(!is_null($landuseChargeAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['land_use_charge_assessment_id' => $landuseChargeAssessment->id])->whereRaw("amount_due > amount_paid");
                 }
                 else if(!is_null($businessPremiseAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['business_premise_assessment_id' => $businessPremiseAssessment->id])->whereRaw("amount_due > amount_paid");
                     
                 }
             
                 else if(!is_null($mdaAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['mda_assessment_id' => $mdaAssessment->id])->whereRaw("amount_due > amount_paid");
                     
                 }
                elseif(!is_null($monthlyAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['assessment_id' => $monthlyAssessment->id])->whereRaw("amount_due > amount_paid");
                 }
                 else if(!is_null($directAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['direct_assessment_id' => $directAssessment->id])->whereRaw("amount_due > amount_paid");
                 }
                 else if(!is_null($whtAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['wht_assessment_id' => $whtAssessment->id])->whereRaw("amount_due > amount_paid");
                 }
                 
                 elseif(!is_null($stampdutyAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['stamp_duty_assessment_id' => $stampdutyAssessment->id])->whereRaw("amount_due > amount_paid");
                 }
 
                 elseif(!is_null($capitalGainAssessment))
                 {
                     $invoiceData = DB::table("invoices")->where(['capital_gain_assessment_id' => $capitalGainAssessment->id])->whereRaw("amount_due > amount_paid");
                 }
                 else{
                     $responseMessage = "Invalid assessment id provided";
                     $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                     write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@searchInvoiceFromListOfInputs'));
                     return $res;
                 }
 
                 $invoiceData = $invoiceData->select(
                 "invoices.invoice_number as invoiceNumber"
                 );
                 
             }
             else{ 
                 
                 // If the user wants to search with taxpayer id
                 if($request->filled("taxpayer_id")){
                     $taxpayerSubString = substr($request->taxpayer_id,0,3);
                     if($taxpayerSubString == $IND){
                         $taxpayerData = Individual::where(['taxpayer_id' => $request->taxpayer_id])->first();
                     }elseif($taxpayerSubString == $CMP){
                         $taxpayerData = Corporate::where(['taxpayer_id' => $request->taxpayer_id])->first();
                     }
                 }
                 // If the use wants to search with phone
                 if($request->filled("phone")){
                    
                     $user = User::where(['phone' => $request->phone])->first();
                     if($user->application_id==$INDAppID){//this is an individual taxpayer
                         $taxpayerDataFromPhone = Individual::find($user->individual_id);
                     }elseif($user->application_id== $CMPAppID){//this is a corporate taxpayer
                         $taxpayerDataFromPhone = Corporate::find($user->corporate_id);
                     }
                 }
                 // Check which between phone and taxpayer ID returns data
                 if($taxpayerDataFromPhone && !is_null($taxpayerDataFromPhone)){
                     $taxpayerData = $taxpayerDataFromPhone;
                 }
                 // We nees to be sure that the search ruturned a value before proceeding
                 if(!is_null($taxpayerData)){
                 // Now using the taxpayerData above check the invoices table and fetch the corrensponding records
                     $invoiceData = DB::table("invoices")->where(['phone_number' => $taxpayerData->phone])->whereRaw("invoices.amount_due > invoices.amount_paid")

                     ->select(
                        "invoices.invoice_number as invoiceNumber"
                     )->orderBy("invoices.created_at",'DESC');
                 }else{
 
                     $responseMessage = "Invalid taxpayer Id or phone number provided";
                     $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                     write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@searchInvoiceFromListOfInputs'));
                     return $res;
                 }
                 // Check if there is pagination and paginate accordingly
             }
 
             if($request->filled("per_page")){
                 $invoiceData =  $invoiceData->paginate((int) $request->per_page);
             }else{
                 $invoiceData =  $invoiceData->get();
             }
 
             if(!is_null($invoiceData) && count($invoiceData) > 0){
                 $status = true;
                 $responseData = $invoiceData;
                 $responseMessage = "Invoices found";
             }else{
                 $responseMessage= "No data found";
             }
 
         } catch (Throwable $e) {
             $responseMessage = 'Error has occured.';
             $error = LogUtils::errorLog($e);
         }

         return ['status' => $status, "data" => $responseData,"message"=>$responseMessage];
         
     }

     public function getTaxpayerDetails(Request $request)
     {
        $IND = "IND";
        $CMP = "CMP";
        $INDAppID = 3;
        $CMPAppID = 1;
        $responseData = null;
        $responseMessage = "";
        $error = null;
        $status = false;
        $request->validate([
            'taxpayer_id'=>['nullable', "string", "required_without:phone",],
            'phone'=>['nullable', "required_without:taxpayer_id",],
        ]);
        try{
            $taxpayerData =null;
            
            // If the user wants to search with taxpayer id
            if($request->filled("taxpayer_id")){
                $taxpayerSubString = substr($request->taxpayer_id,0,3);
                if($taxpayerSubString == $IND){
                    $taxpayerData = DB::table("individuals")->where(['taxpayer_id' => $request->taxpayer_id]) 
                    ->select(
                        "email as emailaddress",
                        "phone as phoneNumber",
                        "taxpayer_id as taxpayerId",
                        "surname as userName",
                        "home_address as userAddress"
                    )->first();
                }elseif($taxpayerSubString == $CMP){
                    $taxpayerData = DB::table("corporates")->where(['taxpayer_id' => $request->taxpayer_id]) 
                    ->select(
                        "email as emailaddress",
                        "phone as phoneNumber",
                        "taxpayer_id as taxpayerId",
                        "company_name as userName",
                        "contact_address as userAddress"
                    )->first();
                }
            }
            // If the use wants to search with phone
            if($request->filled("phone")){
                $user = User::where(['phone' => $request->phone])->first();
                $taxpayerDataFromPhone = null;
                if($user->application_id==$INDAppID){//this is an individual taxpayer
                    $taxpayerDataFromPhone = DB::table("individuals")->where("id",$user->individual_id)
                    ->select(
                        "email as emailaddress",
                        "phone as phoneNumber",
                        "taxpayer_id as taxpayerId",
                        "surname as userName",
                        "home_address as userAddress"
                    )->first();
                }elseif($user->application_id== $CMPAppID){//this is a corporate taxpayer
                    $taxpayerDataFromPhone = DB::table("corporates")->where("id",$user->corporate_id)
                    ->select(
                        "email as emailaddress",
                        "phone as phoneNumber",
                        "taxpayer_id as taxpayerId",
                        "company_name as userName",
                        "contact_address as userAddress"
                    )->first();
                }

                $taxpayerData = $taxpayerDataFromPhone;
            }

            if(!is_null($taxpayerData)){
                $status = true;
                $responseMessage = "User data found";
            }else{
                $responseMessage = "No user data was found";
            }
            $responseData = $taxpayerData;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
         write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@getTaxpayerDetails'));
         return $res;
     }

     public function getInvoicesForPaymentSplitting(Request $request)
     {
 
         $responseData = null;
         $responseMessage = "";
         $error = null;
         $status = false;
         
         $request->validate(['invoice_number'=>['required',"array",'min:1']]);
         try {
 
             $invoiceNumber = $request->invoice_number;
             $invoiceRecords = DB::table("invoices")->whereIn('invoice_number',$invoiceNumber)
             ->select(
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
             )->get();
 
             $revenueStreamData =[];
             
 
             if ($invoiceRecords) {
                foreach($invoiceRecords as $invoiceData){
                
                    if ($invoiceData->wht_assessment_id !==0 && $invoiceData->wht_assessment_id !==null) {
                        $revenueStream = WHTAssessment::find($invoiceData->wht_assessment_id);
                        $revenueStreamItem = DB::table('wht_assessment_records')->where([
                          "wht_assessment_records.wht_assessment_id" => $revenueStream->wht_assessment_id
                        ])
                        ->leftJoin("wht_assessments","wht_assessments.wht_assessment_id","wht_assessment_records.wht_assessment_id")
                        ->leftJoin("invoices","invoices.wht_assessment_id","wht_assessments.id")
                        ->select(
                            "wht_assessment_records.id as itemId",
                            "invoices.invoice_number as invoiceNumber"
                        )
                        ->addSelect(DB::raw("'0' as isMDA"))
                        ->addSelect(DB::raw("'0' as mdaId"))
                        ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
 
                        
                        $invoiceData->items = $revenueStreamItem;
                        array_push($revenueStreamData,$invoiceData);
                      }
     
                    if ($invoiceData->direct_assessment_id !==0 && $invoiceData->direct_assessment_id !==null) {
                        $revenueStream = DirectAssessment::find($invoiceData->direct_assessment_id);
                        $revenueStreamItem = DB::table("direct_assessments")->where([
                          "direct_assessments.id" => $revenueStream->id
                        ])
                        ->leftJoin("invoices","invoices.direct_assessment_id","direct_assessments.id")
                        ->select(
                            "direct_assessments.id as itemId",
                            "invoices.invoice_number as invoiceNumber"
                        ) ->addSelect(DB::raw("'0' as isMDA"))
                        ->addSelect(DB::raw("'0' as mdaId"))
                        ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                    
                        
                        $invoiceData->items = $revenueStreamItem;
                        array_push($revenueStreamData,$invoiceData);
                      }
                    
                      if ($invoiceData->capital_gain_assessment_id !==0 && $invoiceData->capital_gain_assessment_id !==null) {
                        $revenueStream = CapitalGainAssessment::find($invoiceData->capital_gain_assessment_id);
                        
                        $revenueStreamItem = DB::table("capital_gain_assessments")
                        ->where(['capital_gain_assessments.id'=>$invoiceData->capital_gain_assessment_id])
                        ->leftJoin("invoices","invoices.capital_gain_assessment_id","capital_gain_assessments.id")
                        ->select(
                            "capital_gain_assessments.id as itemId",
                            "invoices.invoice_number as invoiceNumber"
                        ) ->addSelect(DB::raw("'0' as isMDA"))
                        ->addSelect(DB::raw("'0' as mdaId"))
                        ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
 
                        
                        $invoiceData->items = $revenueStreamItem;
                        array_push($revenueStreamData,$invoiceData);
                     }
     
                    if ($invoiceData->business_premise_assessment_id !==0 && $invoiceData->business_premise_assessment_id !==null) {
                        $revenueStream = BusinessPremissAssessment::find($invoiceData->business_premise_assessment_id);                    
                        $revenueStreamItem = DB::table("business_premiss_assessment_records")
                        ->where([
                          "business_premise_assessment_id" => $revenueStream->business_premise_assessment_id
                        ])
                        ->leftJoin("business_premiss_assessments","business_premiss_assessments.business_premise_assessment_id","business_premiss_assessment_records.business_premise_assessment_type_id")
                        ->leftJoin("invoices","invoices.business_premise_assessment_id","business_premiss_assessments.id")
                        ->select(
                            "business_premiss_assessments.id itemId",
                            "invoices.invoice_number as invoiceNumber"
                        ) ->addSelect(DB::raw("'0' as isMDA"))
                        ->addSelect(DB::raw("'0' as mdaId"))
                        ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                        
                        $invoiceData->items = $revenueStreamItem;
                        array_push($revenueStreamData,$invoiceData);
                      }
     
                    if ($invoiceData->assessment_id !==0 && $invoiceData->assessment_id !==null) {
                       
                        $revenueStream = Assessment::find($invoiceData->assessment_id);
                       
                        $revenueStreamItem = DB::table("monthly_assessments")->where([
                          "assessment_id" => $revenueStream->assessment_id
                        ])
                        ->leftJoin("invoices","invoices.assessment_id","monthly_assessments.id")
                        ->select(
                          
                            "monthly_assessments.id as itemId",
                            "invoices.invoice_number as invoiceNumber"
                        ) ->addSelect(DB::raw("'0' as isMDA"))
                        ->addSelect(DB::raw("'0' as mdaId"))
                        ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                        
                        $invoiceData->items = $revenueStreamItem;
                     //    $invoiceData->revenueTypeId =1;
                        array_push($revenueStreamData,$invoiceData);
                      }
                    if ($invoiceData->reassessment_id !==0 && $invoiceData->reassessment_id !==null) {
                       
                        $revenueStream = Reassessment::find($invoiceData->reassessment_id);
                       
                        $revenueStreamItem = DB::table("reassessments")->where([
                          "reassessments.id" => $invoiceData->reassessment_id
                        ])
                        ->leftJoin("invoices","invoices.reassessment_id","reassessments.id")
                        ->select(
                            "reassessments.id as itemId",
                            "invoices.invoice_number as invoiceNumber"
                        ) ->addSelect(DB::raw("'0' as isMDA"))
                        ->addSelect(DB::raw("'0' as mdaId"))
                        ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                        
                        $invoiceData->items = $revenueStreamItem;
                        array_push($revenueStreamData,$invoiceData);
                     }
     
                    if ($invoiceData->stamp_duty_assessment_id !==0 && $invoiceData->stamp_duty_assessment_id !==null) {
                     
                        $revenueStream = StampDutyAssessment::find($invoiceData->stamp_duty_assessment_id);
                        $revenueStreamItem = DB::table("stamp_duty_assessment_records")
                        ->where([
                          "stamp_duty_assessment_records.stamp_duty_assessment_id" => $revenueStream->stamp_duty_assessment_id
                        ])
                        ->leftJoin("stamp_duty_assessments","stamp_duty_assessments.stamp_duty_assessment_id","stamp_duty_assessment_records.stamp_duty_assessment_id")
                        ->leftJoin("invoices","invoices.stamp_duty_assessment_id","stamp_duty_assessments.id")
                        ->select(
                            "stamp_duty_assessment_records.id as itemId",
                            "invoices.invoice_number as invoiceNumber"
                         )->addSelect(DB::raw("'1' as revenueTypeId"))
                         ->addSelect(DB::raw("'0' as mdaId"))
                         ->addSelect(DB::raw("'0' as isMDA"))->get();
 
                         
                         $invoiceData->items = $revenueStreamItem;
                         array_push($revenueStreamData,$invoiceData);
 
                     }
                    
                    if ($invoiceData->mda_assessment_id !==0 && $invoiceData->mda_assessment_id !==null) {
                        $revenueStream = MDAAssessment::find($invoiceData->mda_assessment_id);
                        $revenueStreamItem = DB::table("m_d_a_assessment_records")->where([
                            "m_d_a_assessment_records.mda_assessment_id" => $revenueStream->mda_assessment_id
                            ])
                          
                            
                            ->leftJoin('m_d_a_assessments','m_d_a_assessments.mda_assessment_id','m_d_a_assessment_records.mda_assessment_id')
                            ->leftJoin('invoices','invoices.mda_assessment_id','m_d_a_assessments.id')
                            ->select(                                
                                "m_d_a_assessment_records.id as itemId",
                                "m_d_a_assessment_records.revenue_type_id as revenueTypeId",
                                "m_d_a_assessments.mda_id as mdaId",
                                "invoices.invoice_number as invoiceNumber"
                            )->addSelect(DB::raw("'1' as isMDA"))->get();
 
                         $invoiceData->items = $revenueStreamItem;
                             array_push($revenueStreamData,$invoiceData);
                      }
     
                    if ($invoiceData->land_use_charge_assessment_id !==0 && $invoiceData->land_use_charge_assessment_id !==null) {
                    
                        $revenueStream = LandUseChargeAssessment::find($invoiceData->land_use_charge_assessment_id);
                        $revenueStreamItem = DB::table("land_use_charge_assessment_records")->where([
                            "land_use_charge_assessment_records.land_use_charge_assessment_id" => $revenueStream->land_use_charge_assessment_id
                        ])
                        ->leftJoin("land_use_charge_assessments","land_use_charge_assessments.land_use_charge_assessment_id","land_use_charge_assessment_records.land_use_charge_assessment_id")
                        ->leftJoin("invoices","invoices.land_use_charge_assessment_id","land_use_charge_assessments.id")
                            ->select(
                            
                                "land_use_charge_assessment_records.id as itemId",
                                "invoices.invoice_number as invoiceNumber"
                            )
                            ->addSelect(DB::raw("'1' as revenueTypeId"))
                            ->addSelect(DB::raw("'0' as mdaId"))
                            ->addSelect(DB::raw("'0' as isMDA"))->get();
 
                            
                            $invoiceData->items = $revenueStreamItem;
 
                             array_push($revenueStreamData,$invoiceData);
                      } 
                      
                     //  we don't need to send this information to Remitta
                      unset($invoiceData->direct_assessment_id);
                      unset($invoiceData->land_use_charge_assessment_id);
                      unset($invoiceData->capital_gain_assessment_id);
                      unset($invoiceData->business_premise_assessment_id);
                      unset($invoiceData->stamp_duty_assessment_id);
                      unset($invoiceData->mda_assessment_id);
                      unset($invoiceData->wht_assessment_id);
                      unset($invoiceData->reassessment_id);
                      unset($invoiceData->assessment_id);
                }
                 
                   //   Now check if all items are to be paid or a few was selected 
                 if(count($revenueStreamData) > 0 && $revenueStreamItem){
                     $status = true;
                     $responseMessage = "Assessment and Assessment Record found";
                 }else{
                     $responseMessage = "No Assessment or Assessment record was found for the provided invoice number";
                 }           
                
             } else {
                 $responseMessage = "No record found for the provided invoice number";
             }
             
             $responseData = $revenueStreamData;
         } catch (Throwable $e) {
             $responseMessage = 'Error has occured.';
             $error = LogUtils::errorLog($e);
         }
 
         $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
         write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@getAssessmentDetailsForPaymentSelection'));
         return $res;
     }


     public static function getInvoicesForPaymentSplittingOnTheWeb($invoiceNumber)
     {
    
        $invoiceRecords = DB::table("invoices")->whereIn('invoice_number',$invoiceNumber)
        ->select(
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
        )->get();

        $revenueStreamData =[];
            

        if ($invoiceRecords) {
            foreach($invoiceRecords as $invoiceData){
            
                if ($invoiceData->wht_assessment_id !==0 && $invoiceData->wht_assessment_id !==null) {
                    $revenueStream = WHTAssessment::find($invoiceData->wht_assessment_id);
                    $revenueStreamItem = DB::table('wht_assessment_records')->where([
                        "wht_assessment_records.wht_assessment_id" => $revenueStream->wht_assessment_id
                    ])
                    ->leftJoin("wht_assessments","wht_assessments.wht_assessment_id","wht_assessment_records.wht_assessment_id")
                    ->leftJoin("invoices","invoices.wht_assessment_id","wht_assessments.id")
                    ->select(
                        "wht_assessment_records.id as itemId",
                        "invoices.invoice_number as invoiceNumber"
                    )
                    ->addSelect(DB::raw("'0' as isMDA"))
                    ->addSelect(DB::raw("'0' as mdaId"))
                    ->addSelect(DB::raw("'1' as revenueTypeId"))->get();

                    
                    $invoiceData->items = $revenueStreamItem;
                    array_push($revenueStreamData,$invoiceData);
                    }
    
                if ($invoiceData->direct_assessment_id !==0 && $invoiceData->direct_assessment_id !==null) {
                    $revenueStream = DirectAssessment::find($invoiceData->direct_assessment_id);
                    $revenueStreamItem = DB::table("direct_assessments")->where([
                        "direct_assessments.id" => $revenueStream->id
                    ])
                    ->leftJoin("invoices","invoices.direct_assessment_id","direct_assessments.id")
                    ->select(
                        "direct_assessments.id as itemId",
                        "invoices.invoice_number as invoiceNumber"
                    ) ->addSelect(DB::raw("'0' as isMDA"))
                    ->addSelect(DB::raw("'0' as mdaId"))
                    ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                
                    
                    $invoiceData->items = $revenueStreamItem;
                    array_push($revenueStreamData,$invoiceData);
                    }
                
                    if ($invoiceData->capital_gain_assessment_id !==0 && $invoiceData->capital_gain_assessment_id !==null) {
                    $revenueStream = CapitalGainAssessment::find($invoiceData->capital_gain_assessment_id);
                    
                    $revenueStreamItem = DB::table("capital_gain_assessments")
                    ->where(['capital_gain_assessments.id'=>$invoiceData->capital_gain_assessment_id])
                    ->leftJoin("invoices","invoices.capital_gain_assessment_id","capital_gain_assessments.id")
                    ->select(
                        "capital_gain_assessments.id as itemId",
                        "invoices.invoice_number as invoiceNumber"
                    ) ->addSelect(DB::raw("'0' as isMDA"))
                    ->addSelect(DB::raw("'0' as mdaId"))
                    ->addSelect(DB::raw("'1' as revenueTypeId"))->get();

                    
                    $invoiceData->items = $revenueStreamItem;
                    array_push($revenueStreamData,$invoiceData);
                    }
    
                if ($invoiceData->business_premise_assessment_id !==0 && $invoiceData->business_premise_assessment_id !==null) {
                    $revenueStream = BusinessPremissAssessment::find($invoiceData->business_premise_assessment_id);                    
                    $revenueStreamItem = DB::table("business_premiss_assessment_records")
                    ->where([
                        "business_premise_assessment_id" => $revenueStream->business_premise_assessment_id
                    ])
                    ->leftJoin("business_premiss_assessments","business_premiss_assessments.business_premise_assessment_id","business_premiss_assessment_records.business_premise_assessment_type_id")
                    ->leftJoin("invoices","invoices.business_premise_assessment_id","business_premiss_assessments.id")
                    ->select(
                        "business_premiss_assessments.id itemId",
                        "invoices.invoice_number as invoiceNumber"
                    ) ->addSelect(DB::raw("'0' as isMDA"))
                    ->addSelect(DB::raw("'0' as mdaId"))
                    ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                    
                    $invoiceData->items = $revenueStreamItem;
                    array_push($revenueStreamData,$invoiceData);
                    }
    
                if ($invoiceData->assessment_id !==0 && $invoiceData->assessment_id !==null) {
                    
                    $revenueStream = Assessment::find($invoiceData->assessment_id);
                    
                    $revenueStreamItem = DB::table("monthly_assessments")->where([
                        "monthly_assessments.assessment_id" => $revenueStream->assessment_id
                    ])
                    ->leftJoin("invoices","invoices.assessment_id","monthly_assessments.id")
                    ->select(
                        
                        "monthly_assessments.id as itemId",
                        "invoices.invoice_number as invoiceNumber"
                    ) ->addSelect(DB::raw("'0' as isMDA"))
                    ->addSelect(DB::raw("'0' as mdaId"))
                    ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                    
                    $invoiceData->items = $revenueStreamItem;
                    //    $invoiceData->revenueTypeId =1;
                    array_push($revenueStreamData,$invoiceData);
                    }
                if ($invoiceData->reassessment_id !==0 && $invoiceData->reassessment_id !==null) {
                    
                    $revenueStream = Reassessment::find($invoiceData->reassessment_id);
                    
                    $revenueStreamItem = DB::table("reassessments")->where([
                        "reassessments.id" => $invoiceData->reassessment_id
                    ])
                    ->leftJoin("invoices","invoices.reassessment_id","reassessments.id")
                    ->select(
                        "reassessments.id as itemId",
                        "invoices.invoice_number as invoiceNumber"
                    ) ->addSelect(DB::raw("'0' as isMDA"))
                    ->addSelect(DB::raw("'0' as mdaId"))
                    ->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                    
                    $invoiceData->items = $revenueStreamItem;
                    array_push($revenueStreamData,$invoiceData);
                    }
    
                if ($invoiceData->stamp_duty_assessment_id !==0 && $invoiceData->stamp_duty_assessment_id !==null) {
                    
                    $revenueStream = StampDutyAssessment::find($invoiceData->stamp_duty_assessment_id);
                    $revenueStreamItem = DB::table("stamp_duty_assessment_records")
                    ->where([
                        "stamp_duty_assessment_records.stamp_duty_assessment_id" => $revenueStream->stamp_duty_assessment_id
                    ])
                    ->leftJoin("stamp_duty_assessments","stamp_duty_assessments.stamp_duty_assessment_id","stamp_duty_assessment_records.stamp_duty_assessment_id")
                    ->leftJoin("invoices","invoices.stamp_duty_assessment_id","stamp_duty_assessments.id")
                    ->select(
                        "stamp_duty_assessment_records.id as itemId",
                        "invoices.invoice_number as invoiceNumber"
                        )->addSelect(DB::raw("'1' as revenueTypeId"))
                        ->addSelect(DB::raw("'0' as mdaId"))
                        ->addSelect(DB::raw("'0' as isMDA"))->get();

                        
                        $invoiceData->items = $revenueStreamItem;
                        array_push($revenueStreamData,$invoiceData);

                    }
                
                if ($invoiceData->mda_assessment_id !==0 && $invoiceData->mda_assessment_id !==null) {
                    $revenueStream = MDAAssessment::find($invoiceData->mda_assessment_id);
                    $revenueStreamItem = DB::table("m_d_a_assessment_records")->where([
                        "m_d_a_assessment_records.mda_assessment_id" => $revenueStream->mda_assessment_id
                        ])
                        
                        
                        ->leftJoin('m_d_a_assessments','m_d_a_assessments.mda_assessment_id','m_d_a_assessment_records.mda_assessment_id')
                        ->leftJoin('invoices','invoices.mda_assessment_id','m_d_a_assessments.id')
                        ->select(                                
                            "m_d_a_assessment_records.id as itemId",
                            "m_d_a_assessment_records.revenue_type_id as revenueTypeId",
                            "m_d_a_assessments.mda_id as mdaId",
                            "invoices.invoice_number as invoiceNumber"
                        )->addSelect(DB::raw("'1' as isMDA"))->get();

                        $invoiceData->items = $revenueStreamItem;
                            array_push($revenueStreamData,$invoiceData);
                    }
    
                if ($invoiceData->land_use_charge_assessment_id !==0 && $invoiceData->land_use_charge_assessment_id !==null) {
                
                    $revenueStream = LandUseChargeAssessment::find($invoiceData->land_use_charge_assessment_id);
                    $revenueStreamItem = DB::table("land_use_charge_assessment_records")->where([
                        "land_use_charge_assessment_records.land_use_charge_assessment_id" => $revenueStream->land_use_charge_assessment_id
                    ])
                    ->leftJoin("land_use_charge_assessments","land_use_charge_assessments.land_use_charge_assessment_id","land_use_charge_assessment_records.land_use_charge_assessment_id")
                    ->leftJoin("invoices","invoices.land_use_charge_assessment_id","land_use_charge_assessments.id")
                        ->select(
                        
                            "land_use_charge_assessment_records.id as itemId",
                            "invoices.invoice_number as invoiceNumber"
                        )
                        ->addSelect(DB::raw("'1' as revenueTypeId"))
                        ->addSelect(DB::raw("'0' as mdaId"))
                        ->addSelect(DB::raw("'0' as isMDA"))->get();

                        
                        $invoiceData->items = $revenueStreamItem;

                            array_push($revenueStreamData,$invoiceData);
                    } 
                    
                    //  we don't need to send this information to Remitta
                    unset($invoiceData->direct_assessment_id);
                    unset($invoiceData->land_use_charge_assessment_id);
                    unset($invoiceData->capital_gain_assessment_id);
                    unset($invoiceData->business_premise_assessment_id);
                    unset($invoiceData->stamp_duty_assessment_id);
                    unset($invoiceData->mda_assessment_id);
                    unset($invoiceData->wht_assessment_id);
                    unset($invoiceData->reassessment_id);
                    unset($invoiceData->assessment_id);
            }
            
        }
        return $revenueStreamData;

    }

     public function getMultipleAssessmentsDetailsForWebPaymentSelection(Request $request)
    {

        $responseData = null;
        $responseMessage = "";
        $error = null;
        $status = false;
        
        $request->validate([

            'invoiceNumber'=>['required',"array","exists:invoices,invoice_number","min:1"],
        ],
       );
        try {
            
            $invoiceRecords = DB::table("invoices")->whereIn('invoice_number',$request->invoiceNumber)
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

            $revenueStreamData =[];
            $merchantId =config('const.nownowcbs_marchant_id');
            $ciphering = "AES-128-CTR";
            $options = 0;
            $encryption_iv = '1234567891011121';
            $encryption_key = "ras";
            $encryption = openssl_encrypt($merchantId, $ciphering,
            $encryption_key, $options, $encryption_iv);
  
  

            if ($invoiceRecords) {
               foreach($invoiceRecords as $invoiceData){
                
                // Except for MDA revenue stream, according to product developers, all other streams will have a revenueTypeId of 1
                
                $invoiceData->merchantId= $encryption;//for data retrieval from CBS

                $payerID = $invoiceData->taxpayerID;
                if (substr($payerID, 0, 3) == TaxpayerType::CMP) {
                    $taxpayerRecords = Corporate::where(['taxpayer_id' => $payerID])->first();
                    $taxpayerName = $taxpayerRecords->company_name;
                    $invoiceData->nameOnInvoice = $taxpayerName;
                }
                if (substr($payerID, 0, 3) == TaxpayerType::IND) {
                    $taxpayerRecords = Individual::where(['taxpayer_id' => $payerID])->first();
                    $taxpayerName = $taxpayerRecords->first_name . " " . $taxpayerRecords->surname;
                    $invoiceData->nameOnInvoice = $taxpayerName;
                }

                   if ($invoiceData->wht_assessment_id !==0 && $invoiceData->wht_assessment_id !==null) {
                       $revenueStream = WHTAssessment::find($invoiceData->wht_assessment_id);
                       $revenueStreamItem = DB::table('wht_assessment_records')->where([
                         "wht_assessment_id" => $revenueStream->wht_assessment_id
                       ])->select(
                           DB::raw("Round(wht_assessment_records.amount_to_pay - wht_assessment_records.amount_paid,2) as itemAmountDue"),
                           "wht_assessment_records.payment_type as itemName",
                           "wht_assessment_records.id as itemId",
                           "wht_assessment_records.amount_paid as itemAmountPaid"
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();

                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                     }
    
                   if ($invoiceData->direct_assessment_id !==0 && $invoiceData->direct_assessment_id !==null) {
                       $revenueStream = DirectAssessment::find($invoiceData->direct_assessment_id);
                       $revenueStreamItem = DB::table("direct_assessments")->where([
                         "direct_assessments.id" => $revenueStream->id
                       ])->leftJoin("individuals","individuals.taxpayer_id","direct_assessments.taxpayer_id")
                       ->select(
                           DB::raw("Round(direct_assessments.amount_due - direct_assessments.amount_paid,2) as itemAmoutnDue"),
                           "direct_assessments.amount_paid as itemAmountPaid",
                           "direct_assessments.id as itemId",
                           "individuals.first_name as itemName"
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                   
                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                     }
                   
                     if ($invoiceData->capital_gain_assessment_id !==0 && $invoiceData->capital_gain_assessment_id !==null) {
                       $revenueStream = CapitalGainAssessment::find($invoiceData->capital_gain_assessment_id);
                       $tableToJionWith = "";
                       $itemName="";
                       if(substr($revenueStream->taxpayer_id,0,3)=="IND"){
                           $tableToJionWith = "individuals";
                           $itemName = "first_name";
                       }
                       if(substr($revenueStream->taxpayer_id,0,3)=="CMP"){
                           $tableToJionWith = "corporates";
                           $itemName = "company_name";
                       }
                       $revenueStreamItem = DB::table("capital_gain_assessments")
                       ->where(['capital_gain_assessments.id'=>$invoiceData->capital_gain_assessment_id])
                       ->leftJoin($tableToJionWith,$tableToJionWith.".taxpayer_id","capital_gain_assessments.taxpayer_id")
                       ->select(
                           "$tableToJionWith.$itemName as itemName",
                           "capital_gain_assessments.amount_paid as itemAmountPaid",
                           DB::raw("capital_gain_assessments.amount_to_pay_as_tax - capital_gain_assessments.amount_paid  as itemAmountDue"),
                           "capital_gain_assessments.id as itemId"
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();

                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                    }
    
                   if ($invoiceData->business_premise_assessment_id !==0 && $invoiceData->business_premise_assessment_id !==null) {
                       $revenueStream = BusinessPremissAssessment::find($invoiceData->business_premise_assessment_id);                    
                       $revenueStreamItem = DB::table("business_premiss_assessments")
                       ->where([
                         "business_premise_assessment_id" => $revenueStream->business_premise_assessment_id
                       ])
                       ->leftJoin("businesses","businesses.id","business_premiss_assessments.business_id")
                       ->select(
                           "businesses.business_name as itemName",
                          DB::raw("Round(business_premiss_assessments.amount_to_pay_as_tax - business_premiss_assessments.amount_paid,2) as itemAmountDue"),
                           "business_premiss_assessments.id itemId",
                           "business_premiss_assessments.amount_paid as itemAmountPaid",
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                     }
    
                   if ($invoiceData->assessment_id !==0 && $invoiceData->assessment_id !==null) {
                      
                       $revenueStream = Assessment::find($invoiceData->assessment_id);
                      
                       $revenueStreamItem = DB::table("monthly_assessments")->where([
                         "assessment_id" => $revenueStream->assessment_id
                       ])
                       ->leftJoin("businesses","businesses.id","monthly_assessments.business_id")
                       ->select(
                           "businesses.business_name as itemName",
                          DB::raw("Round(monthly_assessments.monthly_tax_due - monthly_assessments.amount_paid,2)  as itemAmountDue"),
                           "monthly_assessments.id as itemId",
                           "monthly_assessments.amount_paid as itemAmountPaid"
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                       
                       $invoiceData->items = $revenueStreamItem;
                    //    $invoiceData->revenueTypeId =1;
                       array_push($revenueStreamData,$invoiceData);
                     }
                   if ($invoiceData->reassessment_id !==0 && $invoiceData->reassessment_id !==null) {
                      
                       $revenueStream = Reassessment::find($invoiceData->reassessment_id);
                      
                       $revenueStreamItem = DB::table("reassessments")->where([
                         "reassessments.id" => $invoiceData->reassessment_id
                       ])
                       ->leftJoin("businesses","businesses.id","reassessments.business_id")
                       ->select(
                           "businesses.business_name as itemName",
                           DB::raw("Round(reassessments.amount - reassessments.amount_paid,2) as itemAmountDue"),
                           "reassessments.id as itemId",
                           "reassessments.amount_paid as itemAmountPaid",
                       )->addSelect(DB::raw("'1' as revenueTypeId"))->get();
                       
                       $invoiceData->items = $revenueStreamItem;
                       array_push($revenueStreamData,$invoiceData);
                    }
    
                   if ($invoiceData->stamp_duty_assessment_id !==0 && $invoiceData->stamp_duty_assessment_id !==null) {
                    
                       $revenueStream = StampDutyAssessment::find($invoiceData->stamp_duty_assessment_id);
                       $revenueStreamItem = DB::table("stamp_duty_assessment_records")
                       ->where([
                         "stamp_duty_assessment_id" => $revenueStream->stamp_duty_assessment_id
                       ])
                       ->leftJoin("stamp_duty_instrument_types","stamp_duty_instrument_types.id","stamp_duty_assessment_records.stamp_duty_instrument_type_id")
                       ->select(
                        DB::raw("Round(stamp_duty_assessment_records.tax_due - stamp_duty_assessment_records.amount_paid,2) as itemAmountDue"),
                           "stamp_duty_assessment_records.amount_paid as itemAmountPaid",
                           "stamp_duty_assessment_records.id as itemId",
                           "stamp_duty_instrument_types.instrument_type as itemName"
                        )->addSelect(DB::raw("'1' as revenueTypeId"))
                        ->addSelect(DB::raw("'false' as isMDA"))->get();

                        
                        $invoiceData->items = $revenueStreamItem;
                        array_push($revenueStreamData,$invoiceData);

                    }
                   
                   if ($invoiceData->mda_assessment_id !==0 && $invoiceData->mda_assessment_id !==null) {
                       $revenueStream = MDAAssessment::find($invoiceData->mda_assessment_id);
                       $revenueStreamItem = DB::table("m_d_a_assessment_records")->where([
                           "m_d_a_assessment_records.mda_assessment_id" => $revenueStream->mda_assessment_id
                           ])
                           ->leftJoin('m_d_a_revenue_subhead_items','m_d_a_revenue_subhead_items.id','m_d_a_assessment_records.mda_assessment_type_id')
                           
                           ->leftJoin('m_d_a_revenue_sub_heads','m_d_a_revenue_sub_heads.id','m_d_a_revenue_subhead_items.mda_revenue_subhead_id')
                           
                           ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')
                           
                           ->leftJoin('m_d_a_assessments','m_d_a_assessments.mda_assessment_id','m_d_a_assessment_records.mda_assessment_id')
                           ->select(
                            DB::raw("Round(m_d_a_assessment_records.tax_base_amount - m_d_a_assessment_records.amount_paid,2) as itemAmountDue"),
                               "m_d_a_assessment_records.amount_paid as itemAmountPaid",
                               "m_d_a_assessment_records.id as itemId",
                               "m_d_a_revenue_subhead_items.mda_revenue_subhead_item_name as itemName",
                               "m_d_a_assessment_records.revenue_type_id as revenueTypeId"
                           )->addSelect(DB::raw("'true' as isMDA"))->get();

                        $invoiceData->items = $revenueStreamItem;
                            array_push($revenueStreamData,$invoiceData);
                     }
    
                   if ($invoiceData->land_use_charge_assessment_id !==0 && $invoiceData->land_use_charge_assessment_id !==null) {
                   
                       $revenueStream = LandUseChargeAssessment::find($invoiceData->land_use_charge_assessment_id);
                       $revenueStreamItem = DB::table("land_use_charge_assessment_records")->where([
                           "land_use_charge_assessment_id" => $revenueStream->land_use_charge_assessment_id
                       ])
                       ->leftJoin("land_use_charge_assessment_types","land_use_charge_assessment_types.id","land_use_charge_assessment_records.land_use_charge_assessment_type_id")
                           ->select(
                            DB::raw("Round(land_use_charge_assessment_records.tax_base_amount - land_use_charge_assessment_records.amount_paid,2) as itemAmountDue"),
                               "land_use_charge_assessment_records.amount_paid as itemAmountPaid",
                               "land_use_charge_assessment_records.id as itemId",
                               "land_use_charge_assessment_types.land_rate_type as itemName"
                           )
                           ->addSelect(DB::raw("'1' as revenueTypeId"))->get()
                           ->addSelect(DB::raw("'false' as isMDA"))->get();

                           
                           $invoiceData->items = $revenueStreamItem;

                            array_push($revenueStreamData,$invoiceData);
                     } 
                     
                    //  we don't need to send this information to Remitta
                     unset($invoiceData->direct_assessment_id);
                     unset($invoiceData->land_use_charge_assessment_id);
                     unset($invoiceData->capital_gain_assessment_id);
                     unset($invoiceData->business_premise_assessment_id);
                     unset($invoiceData->stamp_duty_assessment_id);
                     unset($invoiceData->mda_assessment_id);
                     unset($invoiceData->wht_assessment_id);
                     unset($invoiceData->reassessment_id);
                     unset($invoiceData->assessment_id);
               }
                
                  //   Now check if all items are to be paid or a few was selected 
                if(count($revenueStreamData) > 0 && $revenueStreamItem){
                    $status = true;
                    $responseMessage = "Assessment and Assessment Record found";
                }else{
                    $responseMessage = "No Assessment or Assessment record was found for the provided invoice number";
                }           
               
            } else {
                $responseMessage = "No record found for the provided invoice number";
            }
            
            $responseData = $revenueStreamData;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'InvoiceController@getMultipleAssessmentsDetailsForWebPaymentSelection'));
        return $res;
    }
}




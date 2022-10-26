<?php


namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentRecord;
use App\Models\AssessmentType;
use App\Models\AssessmentUpdate;
use App\Models\AttachmentFromHtml;
use App\Models\Corporate;
use App\Models\DirectAssessment;
use App\Models\Employee;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\ListOfAttachmentFromHtml;
use App\Models\OldInvoice;
use App\Models\Role;
use App\Models\Timeline;
use App\Models\Wallet;
use App\Models\WalletLog;
use App\Models\WHTAssessment;
use App\Models\WhtAssessmentRecord;
use App\User;
use Carbon\Carbon;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

final class InvoiceUtils {

    /**
     * 
     * automativally generate PAYE assessment invoice
     */
    public static function autoGeneratePayeAssessmentInvoice() {

        $role = Role::where('name', 'system')->first();
        if(!$role) return false;

        $user = User::where('role_id', $role->id)->first();
        if(!$user) return false;
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // set the due date
        $firstDayofPreviousMonth = Carbon::now()->startOfMonth()->subMonth()->toDateString();
        $lastDayofPreviousMonth = Carbon::now()->subMonth()->endOfMonth()->toDateString();

        $assessments = Assessment::where([
            ['due_date', '>=', $firstDayofPreviousMonth],
            ['due_date', '<=', $lastDayofPreviousMonth]
        ])->get();
        
        if($assessments->count() < 1) {
            $responseMessage = $assessments->count() . ' Assessment IDs supplied.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto Generate Invoice'));

            return true;
        }

        //////////////////////////////////////////////////////////////
        $invoiceCount = 0;

        foreach ($assessments as $assessment) {

            try {

                // invoice already exist?
                $invoice = Invoice::where('assessment_id', $assessment->id)->first();
                if($invoice) {
                    continue;
                }

                // corporate data is required
                $corporate = Corporate::find($assessment->corporate_id);
                if(!$corporate) {
                    continue;
                }

                /*------------------- generate invoice -------------------- */

                $reqReference = TokenGenerator::randStr(8) . '-rasmonthlyassessment'  . $corporate->taxpayer_id . $assessment->id;
                
                // append timestamp to request reference to further ensure uniqueness
                $date = new DateTime();
                $reqReference .= '-' . $date->getTimestamp();

                $revenueHeadId = config('const.cbsRevenueHeads.payeAssessment');
                $invoiceCreateHeader = [
                    "ClientId" => config('const.cbsClientId'),
                    "Signature" => AuthUitls::getCbsHmacSecret($revenueHeadId, $assessment->monthly_tax_due),
                ];

                $callbackUrl = url('api/payments');

                $invoiceCreateData = InvoiceUtils::invoicePayload($assessment, null, null, null, $corporate,null,null);

                // call invoice api
                $response = Http::withHeaders($invoiceCreateHeader)->post(config('const.cbsInvoiceUrl'), $invoiceCreateData);

                if (!$response->successful()) {
                    if ($response->clientError()) {
                        $responseMessage = 'Failed to generate invoice. Client error';
                    } elseif ($response->serverError()) {
                        $responseMessage = 'Failed to generate invoice. External server error';
                    } else $responseMessage = 'Failed to generate invoice.';
                } else {
                    
                    $invoiceUtils = new InvoiceUtils();
                    $invoiceResponseHandled = $invoiceUtils->handleInvoiceResponse(
                        $response,
                        $assessment,
                        null, 
                        null, 
                        null, 
                        $corporate, 
                        $callbackUrl,
                        null,
                        null,
                        true
                    );
                
                    $newInvoice = $invoiceResponseHandled['invoice'];
                    $responseData = $newInvoice;

                    $error = $invoiceResponseHandled['error'];
                    $status = $invoiceResponseHandled['status'];
                    $responseMessage = $invoiceResponseHandled['responseMessage'];
                    
                    $sendEmail = null;

                    if ($status && $newInvoice) {
                        $invoiceCount++;    
                        $sendEmail = InvoiceUtils::sendMonthlyAssessmentEmail($assessment, $newInvoice, $corporate);
                    }

                    if (!$sendEmail || !$sendEmail['status']) {
                        $responseMessage .= ' Failed to send notification email.';
                        if(isset($sendEmail['message'])) {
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
        }

        $responseMessage = $invoiceCount . ' Invoices generated.';
        $status = true;
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);

        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Auto Generate Invoice'));

        return $status;
    }

    /**
     * auto-generate direct asssessment
     */
    public static function autoGenerateDirectAssessmentInvoice() {

        $role = Role::where('name', 'system')->first();
        if(!$role) return false;
        
        $user = User::where('role_id', $role->id)->first();
        if(!$user) return false;
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        
        // set the due date
        $lastYearStart = Carbon::now()->subYear()->startOfYear();
        $lastYearEnd = Carbon::now()->subYear()->endOfYear();
        
        $jan27th = Carbon::now()->startOfYear()->addDays(26);
        $jan31st = Carbon::now()->startOfYear()->addDays(30);
        $today = Carbon::now();
        
        if($today->lt($jan27th)) {
            $responseMessage = 'Date not up to the jan 27th.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto Generate Invoice'));
        
            return true;
        }
        
        if($today->gt($jan31st)) {
            $responseMessage = 'Date greater than the jan 31st.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto Generate Invoice'));
        
            return true;
        }
        
        $assessments = DirectAssessment::where([
            ['due_date', '>=', $lastYearStart],
            ['due_date', '<=', $lastYearEnd]
        ])->get();
        
        if($assessments->count() < 1) {
            $responseMessage = $assessments->count() . ' DirectAssessment IDs supplied.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto Generate Invoice'));
        
            return true;
        }
        
        //////////////////////////////////////////////////////////////
        
        $assessmentCount = 0;
        $invoiceCount = 0;
        $responseData = [];
    
        foreach ($assessments as $assessment) {
            try {
    
                // invoice already exist?
                $invoice = Invoice::where('direct_assessment_id', $assessment->id)->first();
                if($invoice) continue;
        
                // individual data is required
                $individual = Individual::find($assessment->individual_id);
                if(!$individual) continue;
        
                $responseData[] = [
                    'company_name' => $individual->company_name,
                    'assessment' => $assessment->direct_assessment_id,
                ];
        
                /*------------------- generate invoice -------------------- */

                $revenueHeadId = config('const.cbsRevenueHeads.payeAssessment');
                $callbackUrl = url('api/payments');
        
                $invoiceCreateHeader = [
                    "ClientId" => config('const.cbsClientId'),
                    "Signature" => AuthUitls::getCbsHmacSecret($revenueHeadId, $assessment->monthly_tax_due),
                ];
        
                $invoiceCreateData = InvoiceUtils::invoicePayload(
                    null,
                    null,
                    $assessment,
                    $individual,
                    null,
                    null,
                    null
                );
        
                // call invoice api
                $response = Http::withHeaders($invoiceCreateHeader)->post(config('const.cbsInvoiceUrl'), $invoiceCreateData);
        
                // handle the invoice API response
                $invoiceUtils = new InvoiceUtils();
                $invoiceResponseHandled = $invoiceUtils->handleInvoiceResponse(
                    $response, 
                    null, 
                    null, 
                    $assessment, 
                    $individual, 
                    null, 
                    $callbackUrl,
                    null,
                    true
                );
        
                $newInvoice = $invoiceResponseHandled['invoice'];
                $responseData = $newInvoice;

                $error = $invoiceResponseHandled['error'];
                $status = $invoiceResponseHandled['status'];
                $responseMessage = $invoiceResponseHandled['responseMessage'];
        
                $sendEmail = null;

                if ($status && $newInvoice) {
                    $invoiceCount++;
                    $sendEmail = InvoiceUtils::sendDirectAssessmentEmail($assessment, $newInvoice, $individual);
                }

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send notification email.';
                    if(isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }

                } else {
                    $responseMessage .= ' Email notification sent.';
                } 

            } catch (Throwable $e) {
                $responseMessage = 'Error has occured.';
                $error = LogUtils::errorLog($e);
            }
        }
                    
        $responseMessage = $invoiceCount . ' Invoices created for ' . $assessmentCount . 'Direct  Assessments';
        $status = true;
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Auto Generate Invoice'));
        
        return $status;
    }

    /**
     * get the request body for creating invoice
     */
    public static function invoicePayload($monthlyAssessment, $reassessment, $directAssessment, $individual, $corporate,$whtAssessment,$stampDutyAssessment) {

        $reqReference = TokenGenerator::randStr(8);

        if ($monthlyAssessment) {
            // for grnerating invoice
            $assessmentAmount = $monthlyAssessment->monthly_tax_due;
            $reqReference .= '-rasmonthlyassessment'  . $corporate->taxpayer_id . $monthlyAssessment->id;
            $myDecription = 'Monthly Assessment for ' . Carbon::parse($monthlyAssessment->due_date)->format('F Y') . '.';
        } elseif ($reassessment) {
            // for grnerating invoice
            $assessmentAmount = $reassessment->amount;
            $reqReference .= '-rasreassessment'  . $corporate->taxpayer_id . $reassessment->id;
            // use due_date else, use created_at
            $dateInfo = $reassessment->created_at;
            if ($reassessment->annualReturn) {
                $dateInfo = $reassessment->annualReturn->due_date;
            }
            $myDecription = 'Reassessment for ' . Carbon::parse($dateInfo)->format('Y') . '.';
        } elseif ($directAssessment) {
            // for grnerating invoice
            $assessmentAmount = $directAssessment->amount_due;
            $reqReference .= '-rasdirectassessment'  . $individual->taxpayer_id . $directAssessment->id;
            $myDecription = 'Direct Assessment for ' . Carbon::parse($directAssessment->due_date)->format('Y') . '.';
        } elseif ($whtAssessment) {
            // for grnerating invoice
            $taxpayer_id =null;
            if($individual){
                $taxpayer_id = $individual->taxpayer_id;
            }if($corporate){
                $taxpayer_id= $corporate->taxpayer_id;
            }
            $assessmentAmount = $whtAssessment->amount_to_pay;
            $reqReference .= '-raswitholdingtaxassessment'  . $taxpayer_id . $whtAssessment->id;
            $myDecription = 'Withholding tax Assessment for ' . Carbon::parse($whtAssessment->date_generated)->format('Y-m-d') . '.';

        } elseif ($stampDutyAssessment) {
            // for grnerating invoice
            $taxpayer_id =null;
            if($individual){
                $taxpayer_id = $individual->taxpayer_id;
            }if($corporate){
                $taxpayer_id= $corporate->taxpayer_id;
            }
            $assessmentAmount = $stampDutyAssessment->amount_to_pay_as_tax;
            $reqReference .= '-rastampdutyassessment'  . $taxpayer_id . $stampDutyAssessment->id;
            $myDecription = 'Stam Duty Assessment for ' . Carbon::parse($stampDutyAssessment->date_generated)->format('Y-m-d') . '.';
        }

        // append timestamp to request reference to further ensure uniqueness
        $date = new DateTime();
        $reqReference .= ('-' . $date->getTimestamp());

         // for generating invoice
         $revenueHeadId = config('const.cbsRevenueHeads.payeAssessment');
         $categoryId = config('const.taxCategoryIds.payeAssessment');

         $callbackUrl = url('api/payments');
         
         //reformat this invoice create data to suite the other revenue streams
         $taxpayer = null;
         if($directAssessment){
             $taxpayer['Receipient'] = $individual->first_name .' '. $individual->surname;
             $taxpayer['Email'] = $individual->email;
             $taxpayer['PhoneNumber'] = $individual->phone;
             $taxpayer['TaxPayerIdentificationNumber'] = $individual->tin;
             $taxpayer['Address'] = $individual->home_address;
         }
         elseif($whtAssessment){//this check is neccessary because both individual and corporates have access to this revenue streams
             if(substr($whtAssessment->collector_taxpayer_id,0,3) =="IND"){
                $taxpayer['Receipient'] = $individual->first_name .' '. $individual->surname;
                $taxpayer['Email'] = $individual->email;
                $taxpayer['PhoneNumber'] = $individual->phone;
                $taxpayer['TaxPayerIdentificationNumber'] = $individual->tin;
                $taxpayer['Address'] = $individual->home_address;
            }elseif(substr($whtAssessment->collector_taxpayer_id,0,3) =="CMP"){
                $taxpayer['Receipient'] = $corporate->company_name;
                $taxpayer['Email'] = $corporate->email;
                $taxpayer['PhoneNumber'] = $corporate->phone;
                $taxpayer['TaxPayerIdentificationNumber'] = $corporate->tin;
                $taxpayer['Address'] = $corporate->contact_address;
            }
        }
         elseif($stampDutyAssessment){//this check is neccessary because both individual and corporates have access to this revenue streams
             if(substr($stampDutyAssessment->taxpayer_id,0,3) == "IND"){
                $taxpayer['Receipient'] = $individual->first_name .' '. $individual->surname;
                $taxpayer['Email'] = $individual->email;
                $taxpayer['PhoneNumber'] = $individual->phone;
                $taxpayer['TaxPayerIdentificationNumber'] = $individual->tin;
                $taxpayer['Address'] = $individual->home_address;
            }elseif(substr($stampDutyAssessment->taxpayer_id,0,3) == "CMP"){
                $taxpayer['Receipient'] = $corporate->company_name;
                $taxpayer['Email'] = $corporate->email;
                $taxpayer['PhoneNumber'] = $corporate->phone;
                $taxpayer['TaxPayerIdentificationNumber'] = $corporate->tin;
                $taxpayer['Address'] = $corporate->contact_address;
            }
        }
        else{//other revenue streams are for corporate taxpayers alone so we can get their records using the $corporate object
            $taxpayer['Receipient'] = $corporate->company_name;
            $taxpayer['Email'] = $corporate->email;
            $taxpayer['PhoneNumber'] = $corporate->phone;
            $taxpayer['TaxPayerIdentificationNumber'] = $corporate->tin;
            $taxpayer['Address'] = $corporate->contact_address;
         }

         // payload for invoice API
         $invoiceCreateData = [
             'RevenueHeadId' => $revenueHeadId,
             'TaxEntityInvoice' => [
                 'TaxEntity' => [
                     'Recipient' => $taxpayer['Receipient'],
                     'Email' =>$taxpayer['Email'],
                     'Address' => $taxpayer['Address'],
                     'PhoneNumber' => $taxpayer['PhoneNumber'],
                     'TaxPayerIdentificationNumber' => $taxpayer['TaxPayerIdentificationNumber'],
                     'RCNumber' => NULL,
                     'PayerId' => NULL,
                 ],
                 'Amount' => FormatUtils::numDecimal($assessmentAmount, 2),
                 'InvoiceDescription' => $myDecription,
                 'AdditionalDetails' => NULL,
                 'CategoryId' => $categoryId,
             ],
             'ExternalRefNumber' => NULL,
             'RequestReference' => $reqReference,
             'CallBackURL' => $callbackUrl,
         ];

         return $invoiceCreateData;
    }

    /**
     * 
     * Handle response from Invoice generation API
     */
    public function handleInvoiceResponse(
        $response, 
        $monthlyAssessment, 
        $reassessment, 
        $directAssessment, 
        $individual, 
        $corporate, 
        $callbackUrl,
        $whtAssessment,
        $stampDutyAssessment, 
        $isSystemtUser = false) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $latestInvoice = null;

        $user = null;

        if($isSystemtUser) {
            $role = Role::where('name', 'system')->first();
            if(!$role) return false;

            $user = User::where('role_id', $role->id)->first();
            if(!$user) return false;            
        } else {
            $user = User::find(auth()->id());
        }

        if(!$user) {
            $responseMessage = 'Error. User not found!';
            
            return [
                'responseData' => $responseData,
                'error' => $error,
                'status' => $status,
                'responseMessage' => $responseMessage,
            ];
        }

        $invoice = null;
        

        if (!$response->successful()) {
            if ($response->clientError()) {
                $responseMessage = 'Failed to generate invoice. Client error.';
            } elseif ($response->serverError()) {
                $responseMessage = 'Failed to generate invoice. External server error.';
            } else $responseMessage = 'Failed to generate invoice.';
        } else {
            
            // get the response data
            $externalData = $response->json();

            if ($externalData['Error']) {
                $responseMessage = 'Failed to generate invoice. Communication error.';
                $error = $externalData['ResponseObject'];
            } elseif ($externalData['ResponseObject']) { 

                $ResponseObject = $externalData['ResponseObject'];

                // for creating invoice
                $invoiceData = [
                    'payment_status' => 0, // 0: not paid, 1: paid, 2: payment attempt failed, ???: others...
                    'user_id' => $user->id, // user that generated this invoice

                    "amount_due" => $ResponseObject['AmountDue'],
                    "invoice_number" => $ResponseObject['InvoiceNumber'],
                    "description" => $ResponseObject['Description'],
                    'invoice_preview_url' => $ResponseObject['InvoicePreviewUrl'],
                    'payment_url' => $ResponseObject['PaymentURL'],
                    "payer_id" => $ResponseObject['PayerId'],
                    "customer_id" => $ResponseObject['CustomerId'],

                    "customer_primary_contact_id" => $ResponseObject['CustomerPrimaryContactId'],
                    "recipient" => $ResponseObject['Recipient'],
                    "email" => $ResponseObject['Email'],
                    "phone_number" => $ResponseObject['PhoneNumber'],
                    "tin" => $ResponseObject['TIN'],
                    "mda_name" => $ResponseObject['MDAName'],
                    "revenue_head_name" => $ResponseObject['RevenueHeadName'],
                    "external_ref_number" => $ResponseObject['ExternalRefNumber'],
                    "request_reference" => $ResponseObject['RequestReference'],
                    "is_duplicate_request_reference" => $ResponseObject['IsDuplicateRequestReference'],

                    'callback_url' => $callbackUrl,
                ];

                $existingInvoice = null;

                // for creating invoice
                if($directAssessment) {
                    $invoiceData['individual_id'] = $individual->id;
                } elseif($monthlyAssessment || $reassessment) {
                    $invoiceData['corporate_id'] = $corporate->id;
                }elseif($stampDutyAssessment || $whtAssessment){
                    if(substr($whtAssessment->collector_taxpayer_id,0,3) =="IND" || substr($stampDutyAssessment->taxpayer_id,0,3) == "IND"){
                        $invoiceData['individual_id'] = $individual->id;
                        
                    }elseif(substr($whtAssessment->collector_taxpayer_id,0,3) =="CMP" || substr($stampDutyAssessment->taxpayer_id,0,3) == "CMP"){
                        $invoiceData['corporate_id'] = $corporate->id;
                    }
                }

                // for creating invoice
                if ($monthlyAssessment) {
                    $existingInvoice = Invoice::where('assessment_id', $monthlyAssessment->id)->first();
                    $invoiceData['assessment_id'] = $monthlyAssessment->id;
                } elseif ($reassessment) {
                    $existingInvoice = Invoice::where('reassessment_id', $reassessment->id)->first();
                    $invoiceData['reassessment_id'] = $reassessment->id;
                } elseif ($directAssessment) {
                    $existingInvoice = Invoice::where('direct_assessment_id', $directAssessment->id)->first();
                    $invoiceData['direct_assessment_id'] = $directAssessment->id;
                } elseif ($whtAssessment) {
                    $existingInvoice = Invoice::where('wht_assessment_id', $whtAssessment->id)->first();
                    $invoiceData['wht_assessment_id'] = $whtAssessment->id;
                
                } elseif ($stampDutyAssessment) {
                    $existingInvoice = Invoice::where('stamp_duty_assessment_id', $stampDutyAssessment->id)->first();
                    $invoiceData['stamp_duty_assessment_id'] = $stampDutyAssessment->id;
                }
                
                try {
                
                    // create the invoice
                    $invoice = new Invoice($invoiceData);

                    // update original invoice if exists
                    // create new invoice if no invoice prior
                    // so there is only ONE invoice per assessment
                    if($existingInvoice) {
                        $invoiceId = $existingInvoice->id;
                        $existingInvoice = $invoice;
                        $existingInvoice->id = $invoiceId;
                        $existingInvoice->save();

                        $latestInvoice = $existingInvoice;
                    }
                    else {
                        $invoice->save();
                        $latestInvoice = $invoice;
                    }

                    // archived invoice
                    $oldInvoice = new OldInvoice($invoiceData);
                    $oldInvoice->save();

                    // deduct wallet balance from Invoice
                    $invoice = $this->deductWalletBalanceFromInvoice($invoice);

                    $responseMessage = 'Invoice generated successfully.';

                    $timelineData = [
                        'title' => $user->name . ' generated invoice',
                        'user_id' => $user->id,
                        'tax_office_id' => $user->tax_office_id,
                        'role_id' => $user->role_id,
                        'application_id' => $user->application_id,
                    ];

                    if($directAssessment) {
                        $timelineData['individual_id'] = $individual->id;
                    }elseif($whtAssessment){
                      if($corporate){
                          $timelineData['coporate_id'] = $corporate->id;
                      }else if($individual){
                          $timelineData['individual_id'] = $individual->id;
                      }
                    } else {
                        $timelineData['corporate_id'] = $corporate->id;
                    }

                    Timeline::create($timelineData);

                    $status = true;

                } catch (Throwable $e) {
                    $responseMessage = 'Error has occured.';
                    $error = LogUtils::errorLog($e);
                }
            } else {
                $responseMessage = 'Unknown response';
            }
        }

        return [
            'invoice' => $latestInvoice,
            'error' => $error,
            'status' => $status,
            'responseMessage' => $responseMessage,
        ];   
    }

    public function deductWalletBalanceFromInvoice(Invoice $invoice) {
        $wallet = null;

        if($invoice->corporate_id) {
            $wallet = Wallet::where('corporate_id', $invoice->corporate_id)->first();
        } elseif($invoice->individual_id) {
            $wallet = Wallet::where('individual_id', $invoice->individual_id)->first();
        }

        if(!$wallet) {
            if($invoice->corporate_id) {
                $wallet = Wallet::create([
                    'corporate_id' => $invoice->corporate_id
                ]);
            } elseif($invoice->individual_id) {
                $wallet = Wallet::create([
                    'individual_id' => $invoice->individual_id
                ]);
            }
        }

        DB::beginTransaction();
        try {
            $invoiceBalance = $invoice->amount_paid - $invoice->amount_due;
            $walletSubtractAmount = 0;

            if($wallet->balance > $invoiceBalance) {
                $walletSubtractAmount = $invoiceBalance;
            } else {
                $walletSubtractAmount = $wallet->balance;
            }

            $wallet->balance = $wallet->balance - $walletSubtractAmount;
            $invoice->amount_paid = $invoice->amount_paid + $walletSubtractAmount;

            // check if invoice is fully paid now
            if($invoice->amount_paid >= $invoice->amount_due) {
                $invoice->payment_status = Invoice::PAID;
            }

            $invoice->save();
            $wallet->save();

            WalletLog::create([
                'amount' => $walletSubtractAmount,
                'purpose' => 'Add wallet balance to Invoice amount paid.',
                'status' => WalletLog::SETTLEMENT,
                'invoice_id' => $invoice->id,
            ]);

            DB::commit();
        } catch(Throwable $e) {
            DB::rollBack();
        }

        return $invoice;
    }

    public static function updateWallet(Invoice $invoice): Wallet {
        $wallet = null;

        if($invoice->corporate_id) {
            $wallet = Wallet::where('corporate_id', $invoice->corporate_id)->first();
        } elseif($invoice->individual_id) {
            $wallet = Wallet::where('individual_id', $invoice->individual_id)->first();
        }

        if(!$wallet) {
            if($invoice->corporate_id) {
                $wallet = Wallet::create([
                    'corporate_id' => $invoice->corporate_id
                ]);
            } elseif($invoice->individual_id) {
                $wallet = Wallet::create([
                    'individual_id' => $invoice->individual_id
                ]);
            }
        }

        $invoiceBalance = $invoice->amount_paid - $invoice->amount_due;
        if ($invoiceBalance > 0) {
            DB::beginTransaction();
            try {
                $wallet->balance = $wallet->balance + $invoiceBalance;
                $wallet->save();

                $invoice->amount_paid = $invoice->amount_due;
                $invoice->save();

                WalletLog::create([
                    'amount' => $invoiceBalance,
                    'purpose' => 'Amount paid exceeds amount due.',
                    'status' => WalletLog::TAX_CREDIT,
                    'wallet_id' => $wallet->id,
                ]);

                DB::commit();
            } catch(Throwable $e) {
                DB::rollBack();
            }
        }

        return $wallet;
    }


    
    public static function sendMonthlyAssessmentEmail($assessment, $invoice, $taxpayer) {
        $isForMonthlyAssessment =false;
        // email attachment
        $listOfAttachmentFromHtml = new ListOfAttachmentFromHtml();
        $request = new  Request();
        $dueDate=null;
        $taxDue=0;
        if($request->filled('reassessment_id')){
            $dueDate = $assessment->date_forwarded;
            $taxDue = $assessment->monthly_tax_due;
        }elseif($request->filled('assessment_id')){
            $dueDate = $assessment->due_date;
            $taxDue = $assessment->amount;
            $isForMonthlyAssessment = true;
        }
        $html = AssessmentUtils::getAssessmentEmailAttachHtml($assessment,$taxDue,$dueDate,$isForMonthlyAssessment); 

        $sendEmail = null;

        if($html) {

            $listOfAttachmentFromHtml->appendAttachment(new AttachmentFromHtml(
                $html,
                'ras_monthly_assessment_' . Carbon::parse($dueDate)->format('F Y') .'.pdf',
                'application/pdf'
            )); 

            // notify of assessment via email
            $sendEmail = EmailUtils::sendEmail(
                config('mail.from.address'),
                $taxpayer['Email'],
                'assessment_invoice',
                [
                    'name' => $taxpayer['Receipient'],
                    'due_date' => Carbon::parse($dueDate)->format('F Y'),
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

    /**
     * Send direct assessment to taxpayer
     */
    public static function sendDirectAssessmentEmail($directAssessment, $invoice, $taxpayer) {
        $listOfAttachmentFromHtml = new ListOfAttachmentFromHtml();
        $html = AssessmentUtils::getDirectAssessmentEmailAttachHtml($directAssessment);

        $sendEmail = null;

        if($html) {
            $listOfAttachmentFromHtml->appendAttachment(new AttachmentFromHtml(
                $html,
                'ras_direct_assessment_' . Carbon::parse($directAssessment->due_date)->format('Y') .'.pdf',
                'application/pdf'
            ));

            // notify of assessment via email
            $sendEmail = EmailUtils::sendEmail(
                config('mail.from.address'),
                $taxpayer['Email'],
                'direct_assessment_invoice',
                [
                    'name' => $taxpayer['Receipient'],
                    'due_date' => Carbon::parse($directAssessment->due_date)->format('Y'),
                    'payment_url' => $invoice->payment_url,
                    'created_at' => Carbon::parse($directAssessment->created_at)->format('d F Y'),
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

    public static function getWHTAssessmentRecordsForEmail($assessment_id)
    {  
        $whtAssessment  = WHTAssessment::where(['wht_assessment_id'=>$assessment_id])->first();
        if(!$whtAssessment) $mail_receipeints = null;
        $wht_assessment_id = $whtAssessment->wht_assessment_id;
        $wht_assessment_records = WhtAssessmentRecord::where(['wht_assessment_id'=>$wht_assessment_id])
        ->groupBy('contributor_id')->get('contributor_taxpayer_id');
        if(count($wht_assessment_records) < 0 || count($wht_assessment_records) ==0) $mail_receipeints= null;
        return $wht_assessment_records;
    }

    public function getEmailReceipients($id)
    {
      $receipient = null;
      $contributorTaxpayerID =  self::getWHTAssessmentRecordsForEmail($id);
       if(count($contributorTaxpayerID) < 1) return null;
       foreach($contributorTaxpayerID as $taxpayer_id){
        if(substr($taxpayer_id['contributor_taxpayer_id'],0,3) =='IND'){
            $individualReceipeint = Individual::where(['taxpayer_id' => $taxpayer_id['contributor_taxpayer_id']])->first('email');
            $receipient['individual'] = $individualReceipeint;
        }
        if(substr($taxpayer_id['contributor_taxpayer_id'],0,3) =='CMP'){
            $corporateReceipeint = Corporate::where(['taxpayer_id' => $taxpayer_id['contributor_taxpayer_id']])->first('email');
            $receipient['corporate'] = $corporateReceipeint;
           } 
       }
        return $receipient;
    }
}


<?php

namespace App\Http\Controllers;

use App\Jobs\SendPaymentNotifEmail;
use App\Models\Assessment;
use App\Models\BusinessPremissAssessment;
use App\Models\CapitalGainAssessment;
use App\Models\Corporate;
use App\Models\DirectAssessment;
use App\Models\EloquentDummyModel;
use App\Models\Employee;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\LandUseChargeAssessment;
use App\Models\LandUseChargeAssessmentRecord;
use App\Models\MDAAssessment;
use App\Models\MDAAssessmentRecord;
use App\Models\Payment;
use App\Models\PaymentRecord;
use App\Models\Reassessment;
use App\Models\RevenueStream;
use App\Models\StampDutyAssessment;
use App\Models\StampDutyAssessmentRecord;
use App\Models\Transaction;
use App\Models\WHTAssessment;
use App\Models\WhtAssessmentRecord;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\AuthUitls;
use App\Services\InvoiceUtils;
use App\Services\LogUtils;
use App\Services\NewInvoiceServce;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PaymentController extends Controller
{
    const STAMPDUTYREVENUETYPE = "stamp_duty";
    const CAPITALGAINREVENUETYPE = "capital_gain";
    const PAIDCOMPLETELY =1;
    const PARTIALLYPAID =2;
    public function simulatePaymentData(Request $request)
    {
        return view("payments.payment_simulation");
    }
    public function simulatePayment(Request $request)
    {
        $data = $request->all();

        return  redirect('http://127.0.0.1:8400/api/get_payment_data', 302, ['data' => $data]);
    }
    /**
     *
     * validate and save payment record
     */
    public function makePayment(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $shouldSendEmail = false;
        $validRequest = false;

        $request->validate([
            'InvoiceNumber' => 'required|string',
            'PaymentRef' => 'required|string',
            'AmountPaid' => 'required|numeric',
            'RequestReference' => 'required|string'
        ]);

        DB::beginTransaction();
        try {

            $invoice = Invoice::where('invoice_number', $request->InvoiceNumber)->first();

            if (!$invoice) {
                $responseMessage = 'Invoice not found';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Payment Notification Handler'));
                http_response_code(Response::HTTP_BAD_REQUEST);
                return $res;
            }

            $dueDate = null;
            $assessment = $invoice->assessment;
            $reassessment = $invoice->reassessment;
            $whtAssessment = $invoice->whtAssessment;
            $mdaAssessment = $invoice->mdaAssessment;
            $directAssessment = $invoice->directAssessment;
            $stampdutyAssessment = $invoice->stampdutyAssessment;
            $capitalGainAssessment = $invoice->capitalGainAssessment;
            $landuseChargeAssessment = $invoice->landuseChargeAssessment;
            $businessPremiseAssessment = $invoice->businessPremiseAssessment;

            $revenueStream = $this->revenueStream(
                $assessment,
                $directAssessment,
                $reassessment,
                $whtAssessment,
                $stampdutyAssessment,
                $capitalGainAssessment,
                $businessPremiseAssessment,
                $landuseChargeAssessment,
                $mdaAssessment
            );

            if ($reassessment) {
                $dueDate = $reassessment->annualReturn ? $reassessment->annualReturn->due_date : null;
            } elseif ($assessment) $dueDate = $assessment->due_date;
            elseif ($directAssessment) $dueDate = $directAssessment->due_date;
            elseif ($whtAssessment) $dueDate = $whtAssessment->date_generated;
            elseif ($mdaAssessment) $dueDate = $mdaAssessment->date_generated;
            elseif ($stampdutyAssessment) $dueDate = $stampdutyAssessment->date_generated;
            elseif ($businessPremiseAssessment) $dueDate = $businessPremiseAssessment->date_generated;
            elseif ($landuseChargeAssessment) $dueDate = $landuseChargeAssessment->date_generated;
            elseif ($capitalGainAssessment) $dueDate = $capitalGainAssessment->date_generated;

            $payment = Payment::where('payment_ref', $request->PaymentRef)->first();

            // This payment already exists and this is not a reversal
            //-------------------------------------------------------------------------------------------
            if ($payment && !$request->IsReversal) {
                $responseMessage = "Duplicate event.";
            }
            // Requests for reversal but no such payment to reverse
            //-------------------------------------------------------------------------------------------
            elseif (!$payment && $request->IsReversal) {
                $responseMessage = "No such payment prior. Cannot reverse a non-existent payment.";
            }
            // Requests for reversal but the payment was previosuly reversed
            //-------------------------------------------------------------------------------------------
            elseif ($payment && $request->IsReversal && $payment->is_reversal) {
                $responseMessage = "Duplicate event for a payment reversal.";
            }
            // Reversal for existing payment but invalid amount
            //-------------------------------------------------------------------------------------------
            elseif ($payment && $request->IsReversal && !$payment->is_reversal && $payment->amount_paid != $request->AmountPaid) {
                $responseMessage = "Invalid amount for reversal.";
            }
            // Reversal for existing payment (that was not previously reversed)
            //-------------------------------------------------------------------------------------------
            elseif ($payment && $request->IsReversal && !$payment->is_reversal) {

                // update invoice
                $invoice->amount_paid = $invoice->amount_paid - $request->AmountPaid;

                if ($invoice->amount_paid >= $invoice->amount_due) {
                    $invoice->payment_status = Invoice::PAID;
                    $invoice->paid_at = now();

                    // update wallet with any balance left
                    InvoiceUtils::updateWallet($invoice);
                } else {
                    $invoice->payment_status = Invoice::NOT_PAID;
                }
                $invoice->merchant_commission = config('const.merchantCommission') * $invoice->amount_paid;
                $invoice->save();

                // update payment
                $payment->amount_paid = $payment->amount_paid - $request->AmountPaid;
                $payment->is_reversal = $request->IsReversal;
                $payment->save();

                $this->updatedEloquentInstance(
                    $request,
                    $assessment,
                    $directAssessment,
                    $reassessment,
                    $whtAssessment,
                    $stampdutyAssessment,
                    $capitalGainAssessment,
                    $landuseChargeAssessment,
                    $businessPremiseAssessment,
                    $mdaAssessment
                )->save();

                $this->transactionInstance(
                    $invoice,
                    $payment,
                    $request,
                    $revenueStream,
                    $dueDate,
                    $directAssessment != null ? true : false
                )->save();

                $responseMessage = 'Payment amount reversed.';
                $validRequest = true;
            } elseif (!$payment && !$request->IsReversal) {

                // update invoice
                $invoice->amount_paid = $invoice->amount_paid + $request->AmountPaid;
                if ($invoice->amount_paid >= $invoice->amount_due) {
                    $invoice->payment_status = 1;
                    $invoice->paid_at = now();
                    $shouldSendEmail = true;

                    // update wallet with any balance left
                    InvoiceUtils::updateWallet($invoice);
                }
                $invoice->merchant_commission = config('const.merchantCommission') * $invoice->amount_paid;
                $invoice->save();

                $payment = $this->paymentInstance($invoice, $request, $directAssessment != null);
                $payment->save();

                $this->updatedEloquentInstance($request, $assessment, $directAssessment, $reassessment, $whtAssessment)->save();

                $this->transactionInstance(
                    $invoice,
                    $payment,
                    $request,
                    $revenueStream,
                    $dueDate,
                    $directAssessment != null
                )->save();

                $responseMessage = 'New payment created';
                $validRequest = true;
            }

            // commit DB transaction
            DB::commit();

            $status = true;
            $responseData = $payment;
        } catch (Throwable $e) {
            DB::rollback();
            $error = LogUtils::errorLog($e);
            http_response_code(500);
        }

        // reply client (event source) as early as possible
        if ($validRequest) {
            http_response_code(Response::HTTP_OK);
        } else {
            http_response_code(Response::HTTP_BAD_REQUEST);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Payment Notification Handler'));

        if ($shouldSendEmail && $status === true) {
            dispatch(new SendPaymentNotifEmail($invoice, $request->PaymentRef));
        }

        if (!$validRequest) {
            http_response_code(Response::HTTP_BAD_REQUEST);
        }
    }

    public function processPaymentOnCBS(Request $request)
    {

        $responseMessage = '';
        $responseData = null;
        $status = false;
        $error = null;
        $proceed = true;

        $request->validate([
            "invoice_number" => ['required', 'exists:invoices,invoice_number'],
            // "amount" => ['nullable', 'numeric', 'min:10'],
            // "request_id" => ['nullable'],
            "extras" => ['nullable'], //object, array, any
            "assessment_items" => ['required',"array","min:1"],
            "assessment_items.*.amount"=>[ "required","numeric", "min:0"]
        ]);

        try {
            $assessmentItemsData = $request->assessment_items;
            $baseWebURL = config("const.nownowcbs_web_url");
            if (!$baseWebURL) {
                $proceed = false;
                $responseMessage = "Could not proceed to payment";
            }

            if ($proceed) {
                $newInvoiceService = (new NewInvoiceServce)->sendInvoiceDataToCBS($request,$assessmentItemsData);
               
                $status = $newInvoiceService['status'];
                $responseMessage = $newInvoiceService['message'];
                $responseData = $newInvoiceService['response'];
                
                if ($newInvoiceService['status'] == true) {
                    $invoiceNumber = $request->invoice_number;
                    // $requestID = $request->request_id;
                    $requestID = $responseData->request_id;
                    // $baseWebURL = config("const.nownowcbs_web_url");
                    $redirectURL = $baseWebURL . "get/payment_view?invoice_number=$invoiceNumber&request_id=$requestID";
                    // $responseData['redirection_url'] = $redirectURL;
                    $responseData->redirection_url = $redirectURL;
                    $responseMessage = "Processing payment";
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'PaymentController@processPaymentOnCBS'));
        return $res;
    }


    public function handleCbsPaymentNotification(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $shouldSendEmail = false;
        $validRequest = false;

        // $payments = $request->toArray();

        // $payload = [
        //     "transaction_status" => $transactionStatus,
        //     "Paid" => $paid,
        //     "response_message" => $transactionMessage,
        //     "AmountPaid" => $amount,
        //     "transaction_id" => $transactionId,
        //     "RequestReference" => $requestId,
        //     "transaction_reference" => $transactionId,
        //     "PaymentRef" => $payment->payment_ref,
        //     "TransactionDate" => $transactionDate,
        //     "PaymentDate" => $transactionDate,
        //     "Channel" => is_null($paymentChannel) ? null : $paymentChannel->channel_name,
        //     "PaymentProvider" => is_null($paymentChannel) ? null : $paymentChannel->channel_name,
        //     "MerchantId" => $payment->merchant_id,
        //     "CallbackUrl" => $payment->callback_url,
        //     "IsReversal" => $payment->is_reversal,
        //     "BankCode" => $payment->bank_code,
        //     "BankName" => $payment->bank_name,
        //     "BankBranch" => $payment->bank_branch,
        //     "ResponseCode" => $payment->response_code,
        //     "ItemListPaidFor" => $payment->item_payments,
        //     "InvoiceNumber"=>$payment->invoice_id,
        //     "isCronOperation" => true,
        // ];

        $request->validate([
            'InvoiceNumber' => 'required|string',
            'PaymentRef' => 'required|string',
            'AmountPaid' => 'required|numeric',
            'RequestReference' => 'required|string',
            'TransactionDate' => 'required|string',
            'PaymentDate' => 'required|string',
            'MerchantId' => 'required|string',
            'Paid' => 'required|boolean',
            'response_message' => 'nullable|string',
            'transaction_id' => 'nullable|string',
            'Channel' => 'nullable|string',
            "ItemListPaidFor" =>"nullable"
        ]);

        
        
        DB::beginTransaction();
        try {
            $assessmentID ="";//the string assessment DI
            $invoice = Invoice::where('invoice_number', $request->InvoiceNumber)->first();
            if (!$invoice || is_null($invoice) ) {
                $responseMessage = 'Invoice not found';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'PaymentController@handleCbsPaymentNotification'));
                http_response_code(Response::HTTP_BAD_REQUEST);
                exit();
            }

            //-------------------------------------------------------------------------------------------
            if ($request->Paid) {
                $dueDate = null;
            // foreach($invoices as $key => $invoice){

                $assessment = $invoice->assessment;
                $reassessment = $invoice->reassessment;
                $whtAssessment = $invoice->whtAssessment;
                $directAssessment = $invoice->directAssessment;

                $stampdutyAssessment = $invoice->stampdutyAssessment;
                $capitalGainAssessment = $invoice->capitalGainAssessment;
                $landuseChargeAssessment = $invoice->landuseChargeAssessment;
                $businessPremiseAssessment = $invoice->businessPremiseAssessment;
                $mdaAssessment = $invoice->mdaAssessment;

                if ($assessment) {
                    $dueDate = $assessment->due_date;
                    $assessmentID = $assessment->assessment_id;
                } elseif ($reassessment) {
                    $dueDate = $reassessment->annualReturn ? $reassessment->annualReturn->due_date : null;
                    $assessmentID = null;
                } elseif ($directAssessment) {
                    $dueDate = $directAssessment->due_date;
                    $assessmentID = $directAssessment->assessment_id;
                } elseif ($whtAssessment) {
                    $dueDate = $whtAssessment->date_generated;
                    $assessmentID = $whtAssessment->wht_assessment_id;
                } elseif ($stampdutyAssessment) {
                    $dueDate = $stampdutyAssessment->date_generated;
                    $assessmentID = $stampdutyAssessment->stamp_duty_assessment_id;
                } elseif ($capitalGainAssessment) {
                    $dueDate = $capitalGainAssessment->date_generated;
                    $assessmentID = $capitalGainAssessment->assessment_id;
                } elseif ($landuseChargeAssessment) {
                    $dueDate = $landuseChargeAssessment->date_generated;
                    $assessmentID = $landuseChargeAssessment->land_use_charge_assessment_id;
                } elseif ($businessPremiseAssessment) {
                    $dueDate = $businessPremiseAssessment->date_generated;
                    $assessmentID = $businessPremiseAssessment->business_premise_assessment_id;
                } elseif ($mdaAssessment) {
                    $dueDate = $mdaAssessment->date_generated;
                    $assessmentID = $mdaAssessment->mda_assessment_id;
                }
                $payment = Payment::where('payment_ref', $request->PaymentRef)->first();
                // This payment already exists and this is not a reversal
                //-------------------------------------------------------------------------------------------
                if ($payment && !$request->IsReversal && !$request->isCronOperation) {
                    $responseMessage = "Duplicate event.";
                }
                // Requests for reversal but no such payment to reverse
                //-------------------------------------------------------------------------------------------
                elseif (!$payment && $request->IsReversal) {
                    $responseMessage = "No such payment prior. Cannot reverse a non-existent payment.";
                }
                // Requests for reversal but the payment was previosuly reversed
                //-------------------------------------------------------------------------------------------
                elseif ($payment && $request->IsReversal && $payment->is_reversal) {
                    $responseMessage = "Duplicate event for a payment reversal.";
                }
                // Reversal for existing payment but invalid amount
                //-------------------------------------------------------------------------------------------
                elseif ($payment && $request->IsReversal && !$payment->is_reversal && $payment->amount_paid != $request->AmountPaid) {
                    $responseMessage = "Invalid amount for reversal.";
                }
                // Reversal for existing payment (that was not previously reversed)
                //-------------------------------------------------------------------------------------------
                elseif ($payment && $request->IsReversal && !$payment->is_reversal) {

                    // update invoice
                    $invoice->amount_paid = $invoice->amount_paid - $request->AmountPaid;

                    if ($invoice->amount_paid > 0 && $invoice->amount_due > $invoice->amount_paid) {
                        $invoice->payment_status = self::PARTIALLYPAID;
                        $invoice->paid_at = now();

                        // update wallet with any balance left
                        InvoiceUtils::updateWallet($invoice);
                    }elseif ($invoice->amount_paid > 0 && $invoice->amount_due <= $invoice->amount_paid) {
                        $invoice->payment_status = self::PAIDCOMPLETELY;
                        $invoice->paid_at = now();

                        // update wallet with any balance left
                        InvoiceUtils::updateWallet($invoice);
                    }
                        else {
                        $invoice->payment_status = Invoice::NOT_PAID;
                    }
                    $invoice->merchant_commission = config('const.merchantCommission') * $invoice->amount_paid;
                    $invoice->save();

                    // update payment
                    $payment->amount_paid = $payment->amount_paid - $request->AmountPaid;
                    $payment->is_reversal =is_null($request->IsReversal)?0:$request->IsReversal;
                    $payment->save();

                    $this->updatedEloquentInstance($request, $assessment, $directAssessment, $reassessment, $whtAssessment, $stampdutyAssessment, $capitalGainAssessment, $landuseChargeAssessment, $businessPremiseAssessment, $mdaAssessment)->save();
                    $this->transactionInstance(
                        $invoice,
                        $payment,
                        $request,
                        $this->revenueStream(
                            $assessment,
                            $directAssessment,
                            $reassessment,
                            $whtAssessment,
                            $stampdutyAssessment,
                            $capitalGainAssessment,
                            $businessPremiseAssessment,
                            $landuseChargeAssessment,
                            $mdaAssessment
                        ),
                        $dueDate,
                        $directAssessment != null
                    )->save();

                    $responseMessage = 'Payment amount reversed.';
                    $validRequest = true;
                }
                // New payment
                //-------------------------------------------------------------------------------------------
                elseif ((!$payment && !$request->IsReversal) || $request->isCronOperation) {
                    // update invoice
                    $invoice->amount_paid = $invoice->amount_paid + $request->AmountPaid;

                    if ($invoice->amount_paid > 0 && $invoice->amount_due > $invoice->amount_paid) {
                        $invoice->payment_status = self::PARTIALLYPAID;
                        $invoice->paid_at = now();

                        // update wallet with any balance left
                        InvoiceUtils::updateWallet($invoice);
                    }elseif ($invoice->amount_paid > 0 && $invoice->amount_due <= $invoice->amount_paid) {
                        $invoice->payment_status = self::PAIDCOMPLETELY;
                        $invoice->paid_at = now();

                        // update wallet with any balance left
                        InvoiceUtils::updateWallet($invoice);
                    }
                        else {
                        $invoice->payment_status = Invoice::NOT_PAID;
                    }

                    $invoice->merchant_commission = config('const.merchantCommission') * $invoice->amount_paid;
                    $invoice->save();

                    $payment = $this->paymentInstance($invoice, $request, $directAssessment != null);
                    $payment->save();
                    
                    if(!is_null($assessmentID)){
                        PaymentController::createPaymentRecords($request,$payment,$assessmentID);
                    }
                    $this->updatedEloquentInstance($request, $assessment, $directAssessment, $reassessment, $whtAssessment, $stampdutyAssessment, $capitalGainAssessment, $landuseChargeAssessment, $businessPremiseAssessment, $mdaAssessment)->save();
                    $this->transactionInstance(
                        $invoice,
                        $payment,
                        $request,
                        $this->revenueStream(
                            $assessment,
                            $directAssessment,
                            $reassessment,
                            $whtAssessment,
                            $stampdutyAssessment,
                            $capitalGainAssessment,
                            $businessPremiseAssessment,
                            $landuseChargeAssessment,
                            $mdaAssessment
                        ),
                        $dueDate,
                        $directAssessment != null
                    )->save();

                    $responseMessage = 'New payment created';
                    $validRequest = true;
                }
                // commit DB transaction
                DB::commit();

                $status = true;
                $responseData = $payment;
                
                // Update the assessments item records
                $this->updatedEloquentInstanceForAssessmentRecords(
                    $request, 
                    $whtAssessment,
                    $stampdutyAssessment,
                    $landuseChargeAssessment,
                    $mdaAssessment
                );
                
            // }//loop ends here for all invoices
               
                //check for a successful payment ends here
            } else {
                //DO nothing yet
            }

        } catch (Throwable $e) {
            DB::rollback();
            $error = LogUtils::errorLog($e);
            http_response_code(500);
        }

        // reply client (event source) as early as possible
        if ($validRequest) {
            http_response_code(Response::HTTP_OK);
        } else {
            http_response_code(Response::HTTP_BAD_REQUEST);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'PaymentController@handleCbsPaymentNotification'));

        if ($shouldSendEmail && $status === true) {
            dispatch(new SendPaymentNotifEmail($invoice, $request->PaymentRef));
        }

        if (!$validRequest) {
            http_response_code(Response::HTTP_BAD_REQUEST);
        }
    }

    public function formatData(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $shouldSendEmail = false;
        $validRequest = false;

       

        $request->validate([
            'InvoiceNumber' => 'required|string',
            'PaymentRef' => 'required|string',
            'AmountPaid' => 'required|numeric',
            'RequestReference' => 'required|string',
            'TransactionDate' => 'required|string',
            'PaymentDate' => 'required|string',
            'MerchantId' => 'required|string',
            'Paid' => 'required|boolean',
            'response_message' => 'nullable|string',
            'transaction_id' => 'nullable|string',
            'Channel' => 'nullable|string',
            "ItemListPaidFor" =>"nullable"
        ]);

        
        
        DB::beginTransaction();
        try {
            $assessmentID ="";//the string assessment DI
            $invoice = Invoice::where('invoice_number', $request->InvoiceNumber)->first();
            if (!$invoice || is_null($invoice) ) {
                $responseMessage = 'Invoice not found';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'PaymentController@handleCbsPaymentNotification'));
                http_response_code(Response::HTTP_BAD_REQUEST);
                exit();
            }

            //-------------------------------------------------------------------------------------------
            if ($request->Paid) {
                $dueDate = null;
            // foreach($invoices as $key => $invoice){

                $assessment = $invoice->assessment;
                $reassessment = $invoice->reassessment;
                $whtAssessment = $invoice->whtAssessment;
                $directAssessment = $invoice->directAssessment;

                $stampdutyAssessment = $invoice->stampdutyAssessment;
                $capitalGainAssessment = $invoice->capitalGainAssessment;
                $landuseChargeAssessment = $invoice->landuseChargeAssessment;
                $businessPremiseAssessment = $invoice->businessPremiseAssessment;
                $mdaAssessment = $invoice->mdaAssessment;

                if ($assessment) {
                    $dueDate = $assessment->due_date;
                    $assessmentID = $assessment->assessment_id;
                } elseif ($reassessment) {
                    $dueDate = $reassessment->annualReturn ? $reassessment->annualReturn->due_date : null;
                    $assessmentID = null;
                } elseif ($directAssessment) {
                    $dueDate = $directAssessment->due_date;
                    $assessmentID = $directAssessment->assessment_id;
                } elseif ($whtAssessment) {
                    $dueDate = $whtAssessment->date_generated;
                    $assessmentID = $whtAssessment->wht_assessment_id;
                } elseif ($stampdutyAssessment) {
                    $dueDate = $stampdutyAssessment->date_generated;
                    $assessmentID = $stampdutyAssessment->stamp_duty_assessment_id;
                } elseif ($capitalGainAssessment) {
                    $dueDate = $capitalGainAssessment->date_generated;
                    $assessmentID = $capitalGainAssessment->assessment_id;
                } elseif ($landuseChargeAssessment) {
                    $dueDate = $landuseChargeAssessment->date_generated;
                    $assessmentID = $landuseChargeAssessment->land_use_charge_assessment_id;
                } elseif ($businessPremiseAssessment) {
                    $dueDate = $businessPremiseAssessment->date_generated;
                    $assessmentID = $businessPremiseAssessment->business_premise_assessment_id;
                } elseif ($mdaAssessment) {
                    $dueDate = $mdaAssessment->date_generated;
                    $assessmentID = $mdaAssessment->mda_assessment_id;
                }
                $payment = Payment::where('payment_ref', $request->PaymentRef)->first();
                // This payment already exists and this is not a reversal
                //-------------------------------------------------------------------------------------------
                if ($payment && !$request->IsReversal && !$request->isCronOperation) {
                    $responseMessage = "Duplicate event.";
                }
                // Requests for reversal but no such payment to reverse
                //-------------------------------------------------------------------------------------------
                elseif (!$payment && $request->IsReversal) {
                    $responseMessage = "No such payment prior. Cannot reverse a non-existent payment.";
                }
                // Requests for reversal but the payment was previosuly reversed
                //-------------------------------------------------------------------------------------------
                elseif ($payment && $request->IsReversal && $payment->is_reversal) {
                    $responseMessage = "Duplicate event for a payment reversal.";
                }
                // Reversal for existing payment but invalid amount
                //-------------------------------------------------------------------------------------------
                elseif ($payment && $request->IsReversal && !$payment->is_reversal && $payment->amount_paid != $request->AmountPaid) {
                    $responseMessage = "Invalid amount for reversal.";
                }
                // Reversal for existing payment (that was not previously reversed)
                //-------------------------------------------------------------------------------------------
                elseif ($payment && $request->IsReversal && !$payment->is_reversal) {

                    // update invoice
                    $invoice->amount_paid = $invoice->amount_paid - $request->AmountPaid;

                    if ($invoice->amount_paid > 0 && $invoice->amount_due > $invoice->amount_paid) {
                        $invoice->payment_status = self::PARTIALLYPAID;
                        $invoice->paid_at = now();

                        // update wallet with any balance left
                        InvoiceUtils::updateWallet($invoice);
                    }elseif ($invoice->amount_paid > 0 && $invoice->amount_due <= $invoice->amount_paid) {
                        $invoice->payment_status = self::PAIDCOMPLETELY;
                        $invoice->paid_at = now();

                        // update wallet with any balance left
                        InvoiceUtils::updateWallet($invoice);
                    }
                        else {
                        $invoice->payment_status = Invoice::NOT_PAID;
                    }
                    $invoice->merchant_commission = config('const.merchantCommission') * $invoice->amount_paid;
                    $invoice->save();

                    // update payment
                    $payment->amount_paid = $payment->amount_paid - $request->AmountPaid;
                    $payment->is_reversal =is_null($request->IsReversal)?0:$request->IsReversal;
                    $payment->save();

                    $this->updatedEloquentInstance($request, $assessment, $directAssessment, $reassessment, $whtAssessment, $stampdutyAssessment, $capitalGainAssessment, $landuseChargeAssessment, $businessPremiseAssessment, $mdaAssessment)->save();
                    $this->transactionInstance(
                        $invoice,
                        $payment,
                        $request,
                        $this->revenueStream(
                            $assessment,
                            $directAssessment,
                            $reassessment,
                            $whtAssessment,
                            $stampdutyAssessment,
                            $capitalGainAssessment,
                            $businessPremiseAssessment,
                            $landuseChargeAssessment,
                            $mdaAssessment
                        ),
                        $dueDate,
                        $directAssessment != null
                    )->save();

                    $responseMessage = 'Payment amount reversed.';
                    $validRequest = true;
                }
                // New payment
                //-------------------------------------------------------------------------------------------
                elseif ((!$payment && !$request->IsReversal) || $request->isCronOperation) {
                    // update invoice
                    $invoice->amount_paid = $invoice->amount_paid + $request->AmountPaid;

                    if ($invoice->amount_paid > 0 && $invoice->amount_due > $invoice->amount_paid) {
                        $invoice->payment_status = self::PARTIALLYPAID;
                        $invoice->paid_at = now();

                        // update wallet with any balance left
                        InvoiceUtils::updateWallet($invoice);
                    }elseif ($invoice->amount_paid > 0 && $invoice->amount_due <= $invoice->amount_paid) {
                        $invoice->payment_status = self::PAIDCOMPLETELY;
                        $invoice->paid_at = now();

                        // update wallet with any balance left
                        InvoiceUtils::updateWallet($invoice);
                    }
                        else {
                        $invoice->payment_status = Invoice::NOT_PAID;
                    }

                    $invoice->merchant_commission = config('const.merchantCommission') * $invoice->amount_paid;
                    $invoice->save();

                    $payment = $this->paymentInstance($invoice, $request, $directAssessment != null);
                    $payment->save();
                    
                    if(!is_null($assessmentID)){
                        PaymentController::createPaymentRecords($request,$payment,$assessmentID);
                    }
                    $this->updatedEloquentInstance($request, $assessment, $directAssessment, $reassessment, $whtAssessment, $stampdutyAssessment, $capitalGainAssessment, $landuseChargeAssessment, $businessPremiseAssessment, $mdaAssessment)->save();
                    $this->transactionInstance(
                        $invoice,
                        $payment,
                        $request,
                        $this->revenueStream(
                            $assessment,
                            $directAssessment,
                            $reassessment,
                            $whtAssessment,
                            $stampdutyAssessment,
                            $capitalGainAssessment,
                            $businessPremiseAssessment,
                            $landuseChargeAssessment,
                            $mdaAssessment
                        ),
                        $dueDate,
                        $directAssessment != null
                    )->save();

                    $responseMessage = 'New payment created';
                    $validRequest = true;
                }
                // commit DB transaction
                DB::commit();

                $status = true;
                $responseData = $payment;
                
                // Update the assessments item records
                $this->updatedEloquentInstanceForAssessmentRecords(
                    $request, 
                    $whtAssessment,
                    $stampdutyAssessment,
                    $landuseChargeAssessment,
                    $mdaAssessment
                );
                
            // }//loop ends here for all invoices
               
                //check for a successful payment ends here
            } else {
                //DO nothing yet
            }

        } catch (Throwable $e) {
            DB::rollback();
            $error = LogUtils::errorLog($e);
            http_response_code(500);
        }

        // reply client (event source) as early as possible
        if ($validRequest) {
            http_response_code(Response::HTTP_OK);
        } else {
            http_response_code(Response::HTTP_BAD_REQUEST);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'PaymentController@handleCbsPaymentNotification'));

        if ($shouldSendEmail && $status === true) {
            dispatch(new SendPaymentNotifEmail($invoice, $request->PaymentRef));
        }

        if (!$validRequest) {
            http_response_code(Response::HTTP_BAD_REQUEST);
        }
    }
    
    public function store(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $shouldSendEmail = false;
        $validRequest = false;

        $request->validate([
            'InvoiceNumber' => 'required|string',
            'PaymentRef' => 'required|string',
            'AmountPaid' => 'required|numeric',
            'RequestReference' => 'required|string'
        ]);

        DB::beginTransaction();
        try {

            // validate MAC
            //-------------------------------------------------------------------------------------------
            if (!AuthUitls::isValidCbsMac($request)) {
                $responseData = $request->all();
                $responseMessage = 'Invalid event';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Payment Notification Handler'));
                http_response_code(Response::HTTP_BAD_REQUEST);
                exit();
            }

            // Invoice must exists prior
            //-------------------------------------------------------------------------------------------
            $invoice = Invoice::where('invoice_number', $request->InvoiceNumber)->first();
            if (!$invoice) {
                $responseMessage = 'Invoice not found';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Payment Notification Handler'));
                http_response_code(Response::HTTP_BAD_REQUEST);
                exit();
            }

            //-------------------------------------------------------------------------------------------
            $dueDate = null;
            $assessment = $invoice->assessment;
            $reassessment = $invoice->reassessment;
            $whtAssessment = $invoice->whtAssessment;
            $directAssessment = $invoice->directAssessment;
            if ($assessment) {
                $dueDate = $assessment->due_date;
            } elseif ($reassessment) {
                $dueDate = $reassessment->annualReturn ? $reassessment->annualReturn->due_date : null;
            } elseif ($directAssessment) {
                $dueDate = $directAssessment->due_date;
            } elseif ($whtAssessment) {
                $whtAssessment->date_generated;
            }

            $payment = Payment::where('payment_ref', $request->PaymentRef)->first();

            // This payment already exists and this is not a reversal
            //-------------------------------------------------------------------------------------------
            if ($payment && !$request->IsReversal) {
                $responseMessage = "Duplicate event.";
            }
            // Requests for reversal but no such payment to reverse
            //-------------------------------------------------------------------------------------------
            elseif (!$payment && $request->IsReversal) {
                $responseMessage = "No such payment prior. Cannot reverse a non-existent payment.";
            }
            // Requests for reversal but the payment was previosuly reversed
            //-------------------------------------------------------------------------------------------
            elseif ($payment && $request->IsReversal && $payment->is_reversal) {
                $responseMessage = "Duplicate event for a payment reversal.";
            }
            // Reversal for existing payment but invalid amount
            //-------------------------------------------------------------------------------------------
            elseif ($payment && $request->IsReversal && !$payment->is_reversal && $payment->amount_paid != $request->AmountPaid) {
                $responseMessage = "Invalid amount for reversal.";
            }
            // Reversal for existing payment (that was not previously reversed)
            //-------------------------------------------------------------------------------------------
            elseif ($payment && $request->IsReversal && !$payment->is_reversal) {

                // update invoice
                $invoice->amount_paid = $invoice->amount_paid - $request->AmountPaid;

                if ($invoice->amount_paid >= $invoice->amount_due) {
                    $invoice->payment_status = Invoice::PAID;
                    $invoice->paid_at = now();

                    // update wallet with any balance left
                    InvoiceUtils::updateWallet($invoice);
                } else {
                    $invoice->payment_status = Invoice::NOT_PAID;
                }
                $invoice->merchant_commission = config('const.merchantCommission') * $invoice->amount_paid;
                $invoice->save();

                // update payment
                $payment->amount_paid = $payment->amount_paid - $request->AmountPaid;
                $payment->is_reversal = $request->IsReversal;
                $payment->save();

                $this->updatedEloquentInstance($request, $assessment, $directAssessment, $reassessment, $whtAssessment)->save();
                $this->transactionInstance(
                    $invoice,
                    $payment,
                    $request,
                    $this->revenueStream(
                        $assessment,
                        $directAssessment,
                        $reassessment,
                        $whtAssessment
                    ),
                    $dueDate,
                    $directAssessment != null
                )->save();

                $responseMessage = 'Payment amount reversed.';
                $validRequest = true;
            }
            // New payment
            //-------------------------------------------------------------------------------------------
            elseif (!$payment && !$request->IsReversal) {

                // update invoice
                $invoice->amount_paid = $invoice->amount_paid + $request->AmountPaid;
                if ($invoice->amount_paid >= $invoice->amount_due) {
                    $invoice->payment_status = 1;
                    $invoice->paid_at = now();
                    $shouldSendEmail = true;

                    // update wallet with any balance left
                    InvoiceUtils::updateWallet($invoice);
                }
                $invoice->merchant_commission = config('const.merchantCommission') * $invoice->amount_paid;
                $invoice->save();

                $payment = $this->paymentInstance($invoice, $request, $directAssessment != null);
                $payment->save();

                $this->updatedEloquentInstance($request, $assessment, $directAssessment, $reassessment, $whtAssessment)->save();
                $this->transactionInstance(
                    $invoice,
                    $payment,
                    $request,
                    $this->revenueStream($assessment, $directAssessment, $reassessment, $whtAssessment),
                    $dueDate,
                    $directAssessment != null
                )->save();

                $responseMessage = 'New payment created';
                $validRequest = true;
            }

            // commit DB transaction
            DB::commit();

            $status = true;
            $responseData = $payment;
        } catch (Throwable $e) {
            DB::rollback();
            $error = LogUtils::errorLog($e);
            http_response_code(500);
        }

        // reply client (event source) as early as possible
        if ($validRequest) {
            http_response_code(Response::HTTP_OK);
        } else {
            http_response_code(Response::HTTP_BAD_REQUEST);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Payment Notification Handler'));

        if ($shouldSendEmail && $status === true) {
            dispatch(new SendPaymentNotifEmail($invoice, $request->PaymentRef));
        }

        if (!$validRequest) {
            http_response_code(Response::HTTP_BAD_REQUEST);
        }
    }

    private function revenueStream(
        Assessment $assessment = null,
        DirectAssessment $directAssessment = null,
        Reassessment $reassessment = null,
        WHTAssessment $whtAssessment = null,
        StampDutyAssessment $stampdutyAssessment = null,
        CapitalGainAssessment $capitalGainAssessment = null,
        BusinessPremissAssessment $businessPremiseAssessment = null,
        LandUseChargeAssessment $landuseChargeAssessment = null,
        MDAAssessment $mdaAssessment = null
        ): int {

        $revenueStream = 0;
        if ($assessment) {
            $revenueStream = RevenueStream::PAYE;
        } elseif ($reassessment) {
            $revenueStream = RevenueStream::REASSESSMENT;
        } elseif ($directAssessment) {
            $revenueStream = RevenueStream::DIRECT_ASSESSMENT;
        } elseif ($whtAssessment) {
            $revenueStream = RevenueStream::WITHHOLDINGTAXASSESSMENT;
        } elseif ($stampdutyAssessment) {
            $revenueStream = RevenueStream::STAMPDUTYASSESSMENT;
        } elseif ($capitalGainAssessment) {
            $revenueStream = RevenueStream::CAPITALGAINASSESSMENT;
        } elseif ($businessPremiseAssessment) {
            $revenueStream = RevenueStream::BUSINESSPREMISEASSESSMENT;
        } elseif ($landuseChargeAssessment) {
            $revenueStream = RevenueStream::LANDUSECHARGEASSESSMENT;
        } elseif ($mdaAssessment) {
            $revenueStream = RevenueStream::MDAASSESSMENT;
        }

        return $revenueStream;
    }

    private function updatedEloquentInstance(
        Request $request,
        Assessment $assessment = null,
        DirectAssessment $directAssessment = null,
        Reassessment $reassessment = null,
        WHTAssessment $whtAssessment = null,
        StampDutyAssessment $stampdutyAssessment = null,
        CapitalGainAssessment $capitalGainAssessment = null,
        LandUseChargeAssessment $landuseChargeAssessment = null,
        BusinessPremissAssessment $businessPremiseAssessment = null,
        MDAAssessment $mdaAssessment = null
        ): Model {
        $eloquentInstance = new EloquentDummyModel();

        if ($request->IsReversal) {
            if ($assessment) {
                $assessment->amount_paid = $assessment->amount_paid - $request->AmountPaid;
            } elseif ($reassessment) {
                $reassessment->amount_paid = $reassessment->amount_paid - $request->AmountPaid;
                $eloquentInstance = $reassessment;
            } elseif ($directAssessment) {
                $directAssessment->amount_paid = $directAssessment->amount_paid - $request->AmountPaid;
            } elseif ($whtAssessment) {
                $whtAssessment->amount_paid = $whtAssessment->amount_to_pay - $request->AmountPaid;
            } elseif ($stampdutyAssessment) {
                $stampdutyAssessment->amount_paid = $stampdutyAssessment->amount_paid - $request->AmountPaid;
            } elseif ($landuseChargeAssessment) {
                $landuseChargeAssessment->amount_paid = $landuseChargeAssessment->amount_paid - $request->AmountPaid;
            } elseif ($mdaAssessment) {
                $mdaAssessment->amount_paid = $mdaAssessment->amount_paid - $request->AmountPaid;
            } elseif ($businessPremiseAssessment) {
                $businessPremiseAssessment->amount_paid = $businessPremiseAssessment->amount_paid - $request->AmountPaid;
            } elseif ($capitalGainAssessment) {
                $capitalGainAssessment->amount_paid = $capitalGainAssessment->amount_paid - $request->AmountPaid;
            }
        } else {
            if ($assessment) {
                $assessment->amount_paid = $assessment->amount_paid + $request->AmountPaid;
            } elseif ($reassessment) {

                $reassessment->amount_paid = $reassessment->amount_paid + $request->AmountPaid;
                // $eloquentInstance = $reassessment;
            } elseif ($directAssessment) {
                $directAssessment->amount_paid = $directAssessment->amount_paid + $request->AmountPaid;
            } elseif ($whtAssessment) {
                // $whtAssessment->amount_paid = $whtAssessment->amount_to_pay - $request->AmountPaid;
                $whtAssessment->amount_paid = $whtAssessment->amount_paid + $request->AmountPaid;
                //set balance
                $balance = $whtAssessment->amount_to_pay - $whtAssessment->amount_paid;
                $whtAssessment->balance = $balance > 0 ? $balance : 0;
            } elseif ($stampdutyAssessment) {
                $stampdutyAssessment->amount_paid = $stampdutyAssessment->amount_paid + $request->AmountPaid;

                //set balance
                $balance = $stampdutyAssessment->amount_to_pay_as_tax - $stampdutyAssessment->amount_paid;
                $stampdutyAssessment->balance = $balance > 0 ? $balance : 0;
            } elseif ($landuseChargeAssessment) {
                $landuseChargeAssessment->amount_paid = $landuseChargeAssessment->amount_paid + $request->AmountPaid;

                //set balance
                $balance = $landuseChargeAssessment->amount_to_pay_as_tax - $landuseChargeAssessment->amount_paid;
                $landuseChargeAssessment->balance = $balance > 0 ? $balance : 0;
            } elseif ($mdaAssessment) {
                $mdaAssessment->amount_paid = $mdaAssessment->amount_paid + $request->AmountPaid;

                //set balance
                $balance = $mdaAssessment->amount_to_pay_as_tax - $mdaAssessment->amount_paid;
                $mdaAssessment->balance = $balance > 0 ? $balance : 0;
            } elseif ($businessPremiseAssessment) {
                $businessPremiseAssessment->amount_paid = $businessPremiseAssessment->amount_paid + $request->AmountPaid;

                //set balance
                $balance = $businessPremiseAssessment->amount_to_pay_as_tax - $businessPremiseAssessment->amount_paid;
                $businessPremiseAssessment->balance = $balance > 0 ? $balance : 0;
            } elseif ($capitalGainAssessment) {
                $capitalGainAssessment->amount_paid = $capitalGainAssessment->amount_paid + $request->AmountPaid;
                //set balance
                $balance = $capitalGainAssessment->amount_to_pay_as_tax - $capitalGainAssessment->amount_paid;
                $capitalGainAssessment->balance = $balance > 0 ? $balance : 0;
            }
        }

        if ($assessment) {
            if($assessment->amount_paid > 0 && $assessment->monthly_tax_due > $assessment->amount_paid){
                $assessment->payment_status = self::PARTIALLYPAID;
            }elseif($assessment->amount_paid >0 && $assessment->monthly_tax_due <= $assessment->amount_paid){
                $assessment->payment_status = self::PAIDCOMPLETELY;
            }
            $eloquentInstance = $assessment;
        } elseif ($reassessment) {
            if($reassessment->amount_paid > 0 && $reassessment->amount > $reassessment->amount_paid){
                $reassessment->payment_status = self::PARTIALLYPAID;
            }elseif($reassessment->amount_paid >0 && $reassessment->amount <= $reassessment->amount_paid){
                $reassessment->payment_status = self::PAIDCOMPLETELY;
            }
            $eloquentInstance = $reassessment;
        } elseif ($directAssessment) {
            if($directAssessment->amount_paid > 0 && $directAssessment->amount_due > $directAssessment->amount_paid){
                $directAssessment->payment_status = self::PARTIALLYPAID;
            }elseif($directAssessment->amount_paid >0 && $directAssessment->amount_due <= $directAssessment->amount_paid){
                $directAssessment->payment_status = self::PAIDCOMPLETELY;
            }
            $eloquentInstance = $directAssessment;
        } elseif ($whtAssessment) {
            if($whtAssessment->amount_to_pay > $whtAssessment->amount_paid && $whtAssessment->amount_paid > 0){
                $whtAssessment->payment_status = self::PARTIALLYPAID;
            }
            if($whtAssessment->amount_to_pay <= $whtAssessment->amount_paid && $whtAssessment->amount_paid > 0){
                $whtAssessment->payment_status = self::PAIDCOMPLETELY;
            }
            $eloquentInstance = $whtAssessment;
        } elseif ($stampdutyAssessment) {
            if($stampdutyAssessment->amount_paid > 0 &&
            $stampdutyAssessment->amount_to_pay_as_tax > $stampdutyAssessment->amount_paid){
                 $stampdutyAssessment->payment_status = self::PARTIALLYPAID;
             }
            elseif($stampdutyAssessment->amount_paid > 0 &&
            $stampdutyAssessment->amount_to_pay_as_tax <= $stampdutyAssessment->amount_paid){
                 $stampdutyAssessment->payment_status = self::PAIDCOMPLETELY;
             }
            $eloquentInstance = $stampdutyAssessment;
        } elseif ($capitalGainAssessment) {

            if($capitalGainAssessment->amount_paid > 0 &&
            $capitalGainAssessment->amount_to_pay_as_tax > $capitalGainAssessment->amount_paid){
                 $capitalGainAssessment->payment_status = self::PARTIALLYPAID;
             }
            elseif($capitalGainAssessment->amount_paid > 0 &&
            $capitalGainAssessment->amount_to_pay_as_tax <= $capitalGainAssessment->amount_paid){
                 $capitalGainAssessment->payment_status = self::PAIDCOMPLETELY;
             }
            $eloquentInstance = $capitalGainAssessment;
        } elseif ($businessPremiseAssessment) {
            if($businessPremiseAssessment->amount_paid > 0 &&
            $businessPremiseAssessment->amount_to_pay_as_tax > $businessPremiseAssessment->amount_paid){
                 $businessPremiseAssessment->payment_status = self::PARTIALLYPAID;
             }
            elseif($businessPremiseAssessment->amount_paid > 0 &&
            $businessPremiseAssessment->amount_to_pay_as_tax <= $businessPremiseAssessment->amount_paid){
                 $businessPremiseAssessment->payment_status = self::PAIDCOMPLETELY;
             }
            $eloquentInstance = $businessPremiseAssessment;
        } elseif ($landuseChargeAssessment) {
            
            if($landuseChargeAssessment->amount_paid > 0 &&
            $landuseChargeAssessment->amount_to_pay_as_tax > $landuseChargeAssessment->amount_paid){
                 $landuseChargeAssessment->payment_status = self::PARTIALLYPAID;
             }
            elseif($landuseChargeAssessment->amount_paid > 0 &&
            $landuseChargeAssessment->amount_to_pay_as_tax <= $landuseChargeAssessment->amount_paid){
                 $landuseChargeAssessment->payment_status = self::PAIDCOMPLETELY;
             }
            $eloquentInstance = $landuseChargeAssessment;
        } elseif ($mdaAssessment) {
            if($mdaAssessment->amount_paid > 0 &&
            $mdaAssessment->amount_to_pay_as_tax > $mdaAssessment->amount_paid){
                 $mdaAssessment->payment_status = self::PARTIALLYPAID;
             }
            elseif($mdaAssessment->amount_paid > 0 &&
            $mdaAssessment->amount_to_pay_as_tax <= $mdaAssessment->amount_paid){
                 $mdaAssessment->payment_status = self::PAIDCOMPLETELY;
             }
            $eloquentInstance = $mdaAssessment;
        }

        return $eloquentInstance;
    }
    private function transactionInstance(
        Invoice $invoice,
        Payment $payment,
        Request $request,
        int $revenueStream,
        string $dueDate,
        bool $isDirectAssessment
       ): Transaction {

        $transactionTime = null;
        try {
            $transactionTime = Carbon::createFromFormat('d/m/Y H:i:s', $request->TransactionDate);
        } catch (Throwable $e) {
        }

        // create transaction record
        $transactionData = [
            'invoice_id' => $invoice->id,
            'amount' => $request->AmountPaid,
            'description' => $invoice->description,
            'transaction_ref' => $request->PaymentRef,
            'transaction_type' => 1,
            'transaction_time' => $transactionTime ?? now(),
            'revenue_stream' => $revenueStream,
            'channel' => $payment->channel,
            'tax_date' => $dueDate,
        ];

        if ($isDirectAssessment) {
            $transactionData['individual_id'] = $invoice->individual_id;
        } else {
            if ($invoice->corporate_id) {
                $transactionData['corporate_id'] = $invoice->corporate_id;
            } elseif ($invoice->individual_id) {
                $transactionData['individual_id'] = $invoice->individual_id;
            }
        }

        $transaction = new Transaction($transactionData);

        return $transaction;
    }

    private function paymentInstance(
        Invoice $invoice,
        Request $request,
        bool $isDirectAssessment
    ): Payment {

        $transactionTime = null;
        $paymentDate = null;
        try {
            $transactionTime = Carbon::createFromFormat('d/m/Y H:i:s', $request->TransactionDate);
            $paymentDate = Carbon::createFromFormat('d/m/Y H:i:s', $request->PaymentDate);
        } catch (Throwable $e) {
        }

        $paymentData = [
            'invoice_id' => $invoice->id,
            'payment_ref' => $request->PaymentRef,
            'payment_date' => $paymentDate ?? now(),
            'bank_code' => $request->BankCode,
            'bank_name' => $request->BankName,
            'bank_branch' => $request->BankBranch,
            'amount_paid' => $request->AmountPaid,
            'transaction_date' => $transactionTime ?? now(),
            'transaction_ref' => $request->PaymentRef,
            'channel' => $request->Channel,
            'payment_provider' => $request->PaymentProvider,
            'response_code' => $request->ResponseCode,
            'response_message' => $request->response_message,
            'request_reference' => $request->RequestReference,
            'is_reversal' => $request->filled("IsReversal")? $request->IsReversal:0,
        ];

        if ($isDirectAssessment) {
            $paymentData['individual_id'] = $invoice->individual_id;
        } else {
            if ($invoice->corporate_id) {
                $paymentData['corporate_id'] = $invoice->corporate_id;
            } elseif ($invoice->individual_id) {
                $paymentData['individual_id'] = $invoice->individual_id;
            }
        }

        $payment = new Payment($paymentData);

        return $payment;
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

        $corporateIds = null;

        $user = User::find(auth()->id());

        // for this user, filter query by their organization
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } else {
            if ($user->hasRole('revenue_super_admin')) {
                $corporateIds = Corporate::pluck('id')->toArray();
            } else {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
                $corporateIds = Corporate::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
            }
        }

        $request->validate([
            'per_page' => 'nullable|integer',
        ]);

        $colEquals = $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
        ]);

        $validatedData = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'assessment_id' => 'nullable|integer|exists:monthly_assessments,id',
            'reassessment_id' => 'nullable|integer|exists:reassessments,id',
            'payment_status' => 'nullable|integer',
        ]);

        try {

            $corporate = null;
            if ($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $query = [];

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['payments.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($validatedData as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['payments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                $payments = DB::table('payments')
                    ->leftJoin('invoices', 'invoices.id', 'payments.invoice_id')
                    ->leftJoin('corporates', 'corporates.id', 'payments.corporate_id')
                    ->leftJoin('individuals', 'individuals.id', 'payments.individual_id')
                    ->where($query);

                // find the records matching the query
                if ($corporateIds) {
                    // $payments = Payment::where($query)
                    //     ->whereIn('corporate_id', $corporateIds)
                    //     ->with('invoice:id,invoice_preview_url');
                    $payments = $payments->whereIn('payments.corporate_id', $corporateIds);
                } else {
                    // find the payments of corporate of the user making this request
                    // $payments = Payment::where($query)->with('invoice:id,invoice_preview_url');
                }

                $payments = $payments->select(
                    'payments.*',
                    'invoices.invoice_preview_url',
                    DB::raw('(CASE WHEN invoices.assessment_id > 0 THEN "PAYE" WHEN invoices.direct_assessment_id > 0 THEN "DIRECT ASSESSMENT" END) as revenue_stream'),
                )
                    ->orderBy('payments.created_at');

                if ($request->per_page) {
                    $payments = $payments->paginate((int)$request->per_page);
                    $responseData = $payments;
                } else {
                    $payments = $payments->get();
                    $responseData = [];
                    $responseData['data'] = $payments;
                }

                if ($payments && $payments->count() > 0) {
                    $responseMessage = 'Payments found';
                } else {
                    $responseMessage = 'No payments found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get payments'));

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
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        try {
            $corporate = Corporate::find($request->corporate_id);
            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $payment = Payment::where([
                    'id' => $id,
                    'corporate_id' => $request->corporate_id,
                ])->first();

                if (!$payment) {
                    $responseMessage = 'No such payment for your organization';
                } else {
                    $responseData = $payment;
                    $responseMessage = 'Payment found';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All payments'));

        return response()->json($res);
    }

    /**
     *
     * get transaction history
     */
    public function WHTTransactionHistoryList(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $corporateIds = [];

        $user = User::find(auth()->id());

        // for this user, get only information for their organization
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } else {
            if ($user->hasRole('revenue_super_admin') || $user->hasRole('executive_chairman')) {
                $corporateIds = Corporate::pluck('id')->toArray();
            } else {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
                $corporateIds = Corporate::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
            }
        }

        $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
            'per_page' => 'nullable|integer',
            'latest' => 'nullable|boolean',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',

            'tax_office_id' => 'nullable|integer',
        ]);

        $colEquals = $request->validate([
            'transaction_type' => 'nullable|integer',
            'revenue_stream' => 'nullable|integer',
            'invoice_id' => 'nullable|integer|exists:invoices,id',
        ]);

        $colLike = $request->validate([
            'channel' => 'nullable|string',
        ]);

        $validatedLikeDataCorporate = $request->validate([
            'company_name' => 'nullable|string',
        ]);

        $validatedLikeDataInvoice = $request->validate([
            'invoice_number' => 'nullable|string',
        ]);

        try {

            $corporate = null;
            if ($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $query = [];

                if ($request->tax_office_id) {
                    $query[] = ['corporates.tax_office_id', '=', $request->tax_office_id];
                }

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['transactions.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($colLike as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['transactions.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                foreach ($validatedLikeDataCorporate as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['corporates.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                foreach ($validatedLikeDataInvoice as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['invoices.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }


                // date filter
                $monthQuery = [];
                if ($request->date_start && $request->date_end) {

                    $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);
                    $dateStart = $dateStart->copy()->startOfDay();
                    $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end);
                    $dateEnd = $dateEnd->copy()->endOfDay();

                    $monthQuery = [
                        ['transactions.created_at', '>=', $dateStart],
                        ['transactions.created_at', '<=', $dateEnd],
                    ];
                }

                $orderBy = $request->latest ? 'ASC' : 'DESC';
                $revenueStream = RevenueStream::WITHHOLDINGTAXASSESSMENT;
                if ($request->revenue_stream_type == self::STAMPDUTYREVENUETYPE) {
                    $revenueStream = RevenueStream::STAMPDUTYASSESSMENT;
                }
                if ($request->revenue_stream_type == self::CAPITALGAINREVENUETYPE) {
                    $revenueStream = RevenueStream::CAPITALGAINASSESSMENT;
                }

                $transactions = DB::table('transactions')
                    ->leftJoin('invoices', 'invoices.id', '=', 'transactions.invoice_id')
                    ->leftJoin('corporates', 'corporates.id', '=', 'transactions.corporate_id')
                    // ->leftJoin('asset_taxpayer','asset_taxpayer.corporate_id','transactions.corporate_id')
                    // ->leftJoin('businesses', 'businesses.id', '=', 'asset_taxpayer.business_id') // NB
                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'corporates.tax_office_id') // NB
                    ->where('revenue_stream', $revenueStream)
                    ->whereIn('transactions.corporate_id', $corporateIds)
                    ->where($monthQuery)
                    ->where($query) // check for ambiguity
                    ->select(
                        // 'businesses.business_name',
                        // 'businesses.business_id',
                        'transactions.id',
                        'transactions.revenue_stream',
                        'transactions.amount',
                        'transactions.tax_date',
                        'transactions.channel',
                        'transactions.created_at',
                        'transactions.transaction_type',

                        'corporates.company_name',
                        'corporates.tax_office_id',
                        'corporates.taxpayer_id',
                        'tax_offices.name',

                        'invoices.invoice_number',
                        'invoices.invoice_preview_url',
                    )
                    ->orderBy('transactions.created_at', $orderBy);

                if ($request->per_page) {
                    $transactions = $transactions->paginate((int)$request->per_page);
                    $responseData = $transactions;
                } else {
                    $transactions = $transactions->get();
                    $responseData = [];
                    $responseData['data'] = $transactions;
                }

                if ($transactions && $transactions->count() > 0) {
                    $responseMessage = 'Transactions found';
                } else {
                    $responseMessage = 'No transactions found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get transactions'));

        return response()->json($res);
    }
    /**
     *
     * get transaction history
     */
    public function transactionHistoryList(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $corporateIds = [];

        $user = User::find(auth()->id());

        // for this user, get only information for their organization
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } else {
            if ($user->hasRole('revenue_super_admin') ||  $user->hasRole('executive_chairman')) {
                $corporateIds = Corporate::pluck('id')->toArray();
            } else {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
                $corporateIds = Corporate::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
            }
        }

        $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
            'per_page' => 'nullable|integer',
            'latest' => 'nullable|boolean',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'tax_office_id' => 'nullable|integer',
        ]);

        $colEquals = $request->validate([
            'transaction_type' => 'nullable|integer',
            'revenue_stream' => 'nullable|integer',
            'invoice_id' => 'nullable|integer|exists:invoices,id',
        ]);

        $colLike = $request->validate([
            'channel' => 'nullable|string',
        ]);

        $validatedLikeDataCorporate = $request->validate([
            'company_name' => 'nullable|string',
        ]);

        $validatedLikeDataInvoice = $request->validate([
            'invoice_number' => 'nullable|string',
        ]);

        try {

            $corporate = null;
            if ($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $query = [];

                if ($request->tax_office_id) {
                    $query[] = ['corporates.tax_office_id', '=', $request->tax_office_id];
                }

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['transactions.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($colLike as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['transactions.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                foreach ($validatedLikeDataCorporate as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['corporates.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                foreach ($validatedLikeDataInvoice as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['invoices.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }


                // date filter
                $monthQuery = [];
                if ($request->date_start && $request->date_end) {

                    $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);
                    $dateStart = $dateStart->copy()->startOfDay();
                    $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end);
                    $dateEnd = $dateEnd->copy()->endOfDay();

                    $monthQuery = [
                        ['transactions.created_at', '>=', $dateStart],
                        ['transactions.created_at', '<=', $dateEnd],
                    ];
                }

                $orderBy = $request->latest ? 'ASC' : 'DESC';

                $transactions = DB::table('transactions')
                    ->leftJoin('invoices', 'invoices.id', '=', 'transactions.invoice_id')
                    // ->leftJoin('asset_taxpayer','asset_taxpayer.corporate_id','transactions.corporate_id')
                    // ->leftJoin('businesses', 'businesses.id', '=', 'asset_taxpayer.business_id') // NB
                    ->leftJoin('corporates', 'corporates.id', '=', 'transactions.corporate_id')
                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'corporates.tax_office_id') // NB
                    ->whereIn('transactions.corporate_id', $corporateIds)
                    ->where($monthQuery)
                    ->where($query) // check for ambiguity
                    ->select(
                        // 'businesses.business_name',
                        // 'businesses.business_id',
                        'transactions.id',
                        'transactions.revenue_stream',
                        'transactions.amount',
                        'transactions.tax_date',
                        'transactions.channel',
                        'transactions.created_at',
                        'transactions.transaction_type',

                        'corporates.company_name',
                        'corporates.tax_office_id',
                        'corporates.taxpayer_id',
                        'tax_offices.name',

                        'invoices.invoice_number',
                        'invoices.invoice_preview_url',
                    )
                    ->orderBy('transactions.created_at', $orderBy);

                if ($request->per_page) {
                    $transactions = $transactions->paginate((int)$request->per_page);
                    $responseData = $transactions;
                } else {
                    $transactions = $transactions->get();
                    $responseData = [];
                    $responseData['data'] = $transactions;
                }

                if ($transactions && $transactions->count() > 0) {
                    $responseMessage = 'Transactions found';
                } else {
                    $responseMessage = 'No transactions found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get transactions'));

        return response()->json($res);
    }

    /**
     *
     * get transaction history
     */
    public function transactionHistory(Request $request)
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

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
            'per_page' => 'nullable|integer',
            'latest' => 'nullable|boolean',
        ]);

        $colEquals = $request->validate([
            'transaction_type' => 'nullable|integer',
            'invoice_id' => 'nullable|integer|exists:invoices,id',
        ]);

        try {

            $corporate = Corporate::find($request->corporate_id);

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $query = [
                    ['transactions.corporate_id', '=', $request->corporate_id],
                ];

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['transactions.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                $transactions = DB::table('transactions')
                    ->leftJoin('invoices', 'invoices.id', '=', 'transactions.invoice_id')
                    ->where($query)
                    ->select(
                        'transactions.*',
                        'invoices.invoice_number',
                        'invoices.invoice_preview_url',
                        'invoices.payment_url',
                    )
                    ->orderBy('transactions.created_at', 'desc');

                if ($request->per_page) {
                    $transactions = $transactions->paginate((int)$request->per_page);
                    $responseData = $transactions;
                } else {
                    $transactions = $transactions->get();
                    $responseData = [];
                    $responseData['data'] = $transactions;
                }

                if ($transactions && $transactions->count() > 0) {
                    $responseMessage = 'Transactions found';
                } else {
                    $responseMessage = 'No transactions found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get transactions'));

        return response()->json($res);
    }

    public function paymentsIndividualTaxpayer(Request $request)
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

        $request->validate([
            'per_page' => 'nullable|integer',
            'individual_id' => 'required|integer|exists:individuals,id',
        ]);

        $dataEquals = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'individual_id' => 'nullable|integer',
        ]);

        $dataLike = $request->validate([
            'email' => 'nullable|string',
            'phone_number' => 'nullable|string',
        ]);

        $invoiceColLike = $request->validate([
            'invoice_number' => 'nullable|string',
        ]);

        try {

            $individual = Individual::find($request->individual_id);

            if (!$user->actingForRevenue() && $user->individual_id != $individual->id) {
                $responseMessage = 'You can only have access to your data.';
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $individual->tax_office_id) {
                $responseMessage = 'The selected taxpayer does not belong to your tax office.';
            } else {

                $query = [];

                foreach ($dataEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['payments.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($dataLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['payments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                foreach ($invoiceColLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['invoices.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                // find the data of individual of the user making this request
                $payments = DB::table('payments')
                    ->leftJoin('invoices', 'invoices.id', 'payments.invoice_id')
                    ->where($query)
                    ->select('payments.*', 'invoices.invoice_number')
                    ->orderBy('payments.created_at', 'desc');

                if ($request->per_page) {
                    $payments = $payments->paginate((int)$request->per_page);
                    $responseData = $payments;
                } else {
                    $payments = $payments->get();
                    $responseData = [];
                    $responseData['data'] = $payments;
                }

                if ($payments && $payments->count() > 0) {
                    $responseMessage = 'Payments found';
                } else {
                    $responseMessage = 'No payments found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get payments'));

        return response()->json($res);
    }

    public function transactionsIndividuals(Request $request)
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
            $request->validate([
                'per_page' => 'nullable|integer',
                'individual_id' => 'required|integer|exists:individuals,id',
            ]);
        } elseif (!$user->hasRole('revenue_super_admin')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }
        $request->validate([
            'per_page' => 'nullable|integer',
            'taxpayer_name' => 'nullable|string|max:255',
            'tax_year' => 'nullable|digits:4|integer|min:1900|max:' . (date('Y') + 1),
            'individual_id' => 'nullable|integer|exists:individuals,id',

            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
        ]);

        $dataEquals = $request->validate([
            'individual_id' => 'nullable|integer',
            'transaction_type' => 'nullable|integer',
            'channel' => 'nullable|string',
        ]);

        $dataLike = $request->validate([]);

        $invoiceColLike = $request->validate([
            'invoice_number' => 'nullable|string',
        ]);

        try {
            $individual = null;
            if ($request->individual_id) {
                $individual = Individual::find($request->individual_id);
            }

            if (!$user->actingForRevenue() && $user->individual_id != $individual->id) {
                $responseMessage = 'You can only have access to your data.';
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $individual && $user->tax_office_id != $individual->tax_office_id) {
                $responseMessage = 'The selected taxpayer does not belong to your tax office.';
            } else { //superadmin

                $query = array();
                if ($request->individual_id) {
                    $query = [
                        ['transactions.individual_id', '=', $request->individual_id],
                    ];
                }
                if ($request->taxpayer_id) {
                    $query = [
                        ['individuals.taxpayer_id', '=', $request->taxpayer_id],
                    ];
                }

                if ($request->tax_office_id) {
                    $query[] = ['individuals.tax_office_id', '=', $request->tax_office_id];
                }

                foreach ($dataEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['transactions.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($dataLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['transactions.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                foreach ($invoiceColLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['invoices.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                $yearQuery = [];

                if ($request->tax_year) {
                    $dateStartTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateStart = $dateStartTemp->copy()->startOfYear();
                    $dateEndTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateEnd = $dateEndTemp->copy()->endOfYear();

                    $yearQuery = [
                        ['transactions.tax_date', '>=', $dateStart],
                        ['transactions.tax_date', '<=', $dateEnd],
                    ];
                }

                $monthQuery = array();
                if ($request->date_start && $request->date_end) {
                    $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);
                    $dateStart = $dateStart->copy()->startOfDay();
                    $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end);
                    $dateEnd = $dateEnd->copy()->endOfDay();
                    $monthQuery = [
                        ['transactions.created_at', '>=', $dateStart],
                        ['transactions.created_at', '<=', $dateEnd],
                    ];
                }

                $taxpayerNameQuery = array();
                $taxpayer_name = "";
                if ($request->taxpayer_name) {
                    $taxpayer_name = str_replace(' ', '', $request->taxpayer_name);
                    $taxpayerNameQuery = [
                        [DB::raw('REPLACE(CONCAT(individuals.first_name,individuals.surname)," ","")'), '=', $taxpayer_name]
                    ];
                }
                // find the Transaction of individual of the user making this request
                $transactions = DB::table('transactions')
                    ->leftJoin('invoices', 'transactions.invoice_id', 'invoices.id')
                    ->leftJoin('individuals', 'individuals.id', '=', 'transactions.individual_id')
                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'individuals.tax_office_id')
                    ->where($query)
                    ->where($yearQuery)
                    ->where($monthQuery)
                    ->where(function ($q) use ($taxpayerNameQuery, $taxpayer_name) {
                        $q->where($taxpayerNameQuery)
                            ->orWhere('individuals.first_name', 'LIKE', '%' . str_replace(" ", "", $taxpayer_name) . '%')
                            ->orWhere('individuals.surname', 'LIKE', '%' . str_replace(" ", "", $taxpayer_name) . '%');
                    })
                    ->select(
                        'transactions.*',
                        DB::raw('YEAR(transactions.tax_date) as year'),
                        'invoices.invoice_number',
                        'individuals.first_name',
                        'tax_offices.name as tax_office',
                        'individuals.surname',
                        'individuals.surname',
                        'individuals.taxpayer_id',
                        'invoices.invoice_preview_url'
                    );

                if ($request->per_page) {
                    $transactions = $transactions->latest()->paginate((int)$request->per_page);
                    $responseData = $transactions;
                } else {
                    $transactions = $transactions->latest()->get();
                    $responseData = [];
                    $responseData['data'] = $transactions;
                }

                if ($transactions && $transactions->count() > 0) {
                    $responseMessage = 'Transactions found';
                } else {
                    $responseMessage = 'No transactions found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get transactions'));

        return response()->json($res);
    }

    /**
     * Get resource collection
     *
     */
    public function individualPaye(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if ($user->role->reference_id === 8) {
            $request->merge([
                'taxpayer_id' => $user->individual->taxpayer_id,
                'individual_id' => $user->individual_id,
            ]);
        }

        $request->validate([
            'per_page' => 'nullable|integer',
            'taxpayer_id' => 'required|string|exists:individuals,taxpayer_id',
            'individual_id' => 'required|integer|exists:individuals,id',
        ]);

        $dataEquals = $request->validate([]);

        $assessmentColEquals = $request->validate([]);

        $corporateColLike = $request->validate([
            'company_name' => 'nullable|string',
        ]);

        $dataLike = $request->validate([]);


        try {

            $employee = Employee::withTrashed()->where('taxpayer_id', $request->taxpayer_id)->first();
            $individual = Individual::find($request->individual_id);

            if (!$user->actingForRevenue() && $user->individual_id != $individual->id) {
                $responseMessage = 'You can only have access to your data.';
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $individual->tax_office_id) {
                $responseMessage = 'The selected taxpayer does not belong to your tax office.';
            } elseif (!$employee) {
                $responseMessage = 'No employee found for the Individual taxpayer ID.';
            } else {

                $query = [
                    ['monthly_assessment_records.employee_id', '=', $employee->id],
                    ['invoices.payment_status', '=', 1],
                ];

                foreach ($dataEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['monthly_assessment_records.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($assessmentColEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['monthly_assessments.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($dataLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['monthly_assessment_records.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                foreach ($corporateColLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['corporates.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                // find the data of individual of the user making this request
                $payments = DB::table('monthly_assessment_records')
                    ->leftJoin('monthly_assessments', 'monthly_assessments.id', 'monthly_assessment_records.assessment_id')
                    ->leftJoin('employees', 'employees.id', 'monthly_assessment_records.employee_id')
                    ->leftJoin('corporates', 'corporates.id', 'monthly_assessments.corporate_id')
                    ->leftJoin('invoices', 'invoices.assessment_id', 'monthly_assessments.id')
                    ->leftJoin('payments', 'payments.invoice_id', 'invoices.id')

                    ->where($query)
                    ->select(
                        'monthly_assessment_records.created_at',
                        'monthly_assessments.due_date',
                        'corporates.company_name',
                        'payments.updated_at as payment_date',
                        'payments.channel',
                        'payments.amount_paid',
                        'employees.designation',
                        'invoices.invoice_number',
                        'monthly_assessments.payment_status',
                    )
                    ->orderBy('monthly_assessment_records.created_at', 'desc');

                if ($request->per_page) {
                    $payments = $payments->paginate((int)$request->per_page);
                    $responseData = $payments;
                } else {
                    $payments = $payments->get();

                    $responseData['data']['employee'] = $employee;

                    $responseData = [];
                    $responseData['data'] = $payments;
                }

                if ($payments && $payments->count() > 0) {
                    $responseMessage = 'Assessment records found';
                } else {
                    $responseMessage = 'No records found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get payments'));

        return response()->json($res);
    }

    /**
     * Get resource collection
     *
     */
    public function individualPayePayments(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';


        $user = User::find(auth()->id());
        if (!$user->hasRole('revenue_super_admin')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        $request->validate([
            'taxpayer_id' => 'required|string',
            'per_page' => 'nullable|integer',
        ]);

        $dataEquals = $request->validate([]);

        $assessmentColEquals = $request->validate([]);

        $corporateColLike = $request->validate([
            'company_name' => 'nullable|string',
        ]);

        $dataLike = $request->validate([]);

        try {

            $query = [
                ['invoices.payment_status', '=', 1],
            ];

            foreach ($dataEquals as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['monthly_assessment_records.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($assessmentColEquals as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['monthly_assessments.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($dataLike as $safeTableCol => $userInput) {
                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['monthly_assessment_records.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            foreach ($corporateColLike as $safeTableCol => $userInput) {
                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['corporates.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            if ($request->tax_office_id) {
                $query[] = ['corporates.tax_office_id', '=', $request->tax_office_id];
            }

            if ($request->taxpayer_id) {
                $query[] = ['employees.taxpayer_id', '=', $request->taxpayer_id];
            }
            // find the data of individual of the user making this request
            $payments = DB::table('monthly_assessment_records')
                ->leftJoin('monthly_assessments', 'monthly_assessments.id', 'monthly_assessment_records.assessment_id')
                ->leftJoin('employees', 'employees.id', 'monthly_assessment_records.employee_id')
                ->leftJoin('corporates', 'corporates.id', 'monthly_assessments.corporate_id')
                ->leftJoin('invoices', 'invoices.assessment_id', 'monthly_assessments.id')
                ->leftJoin('payments', 'payments.invoice_id', 'invoices.id')

                ->where($query)
                ->select(
                    'monthly_assessment_records.created_at',
                    'monthly_assessments.due_date',
                    'corporates.company_name',
                    'payments.updated_at as payment_date',
                    'payments.channel',
                    'payments.amount_paid',
                    'employees.designation',
                    'employees.first_name',
                    'employees.last_name',
                    'invoices.invoice_number',
                    'monthly_assessments.payment_status',
                )
                ->orderBy('monthly_assessment_records.created_at', 'desc');
            if ($request->per_page) {
                $payments = $payments->paginate((int)$request->per_page);
                $responseData = $payments;
            } else {
                $payments = $payments->get();

                $responseData = [];
                $responseData['data'] = $payments;
            }

            if ($payments && $payments->count() > 0) {
                $responseMessage = 'Assessment records found';
            } else {
                $responseMessage = 'No records found';
            }

            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get payments'));

        return response()->json($res);
    }

    private static function createPaymentRecords(Request $request,Payment $payment,$assessmentID)
    {
        $paymentID = $payment->id;
        $paymentReferenceId = $payment->payment_ref;
        $invoiceID = $payment->invoice_id;
        $paymentItems = $request->ItemListPaidFor;
        $paymentRecords = [];

        $items = json_decode($paymentItems,true);//this is an array of objects
        foreach($items as $item){
            $paymentRecord = new PaymentRecord;
            $paymentRecord->amount_paid = $item['amount'];
            $paymentRecord->assessment_item_id = $item['item_id'];
            $paymentRecord->assessment_id = $assessmentID;
            $paymentRecord->invoice_id = $invoiceID;
            $paymentRecord->payment_reference = $paymentReferenceId;
            $paymentRecord->payment_id = $paymentID;
            $paymentRecord->save();
            $paymentRecords[] = $paymentRecord;
        }
        return $paymentRecords;
    }

    private function updatedEloquentInstanceForAssessmentRecords(
        Request $request,
        WHTAssessment $whtAssessment = null,
        StampDutyAssessment $stampdutyAssessment = null,
        LandUseChargeAssessment $landuseChargeAssessment = null,
        MDAAssessment $mdaAssessment = null
        ){
        // This is now an array of arrays
        $paymentItems = $request->ItemListPaidFor;

        // $items = json_decode($paymentItems,true);//this is an array of objects
        $assessmentItem = null;
        if ($request->IsReversal){

            $items = json_decode($paymentItems,true);//this is an array of objects
            if ($whtAssessment) {
            foreach($items as $item){
                $assessmentItem = WhtAssessmentRecord::find($item['item_id']);
                $amountPaid = $assessmentItem->amount_paid;
                $amountDue =  $assessmentItem->amount_to_pay;
                $assessmentItem->amount_paid = $amountDue - $item['amount'];
                $balance = $amountDue + $amountPaid;
                if($amountPaid > 0 && $amountPaid < $amountDue){
                    $assessmentItem->item_payment_status = 2;//partially paid
                }else if($amountPaid >= $amountDue){
                    $assessmentItem->item_payment_status = 3;//fully paid
                }
                $assessmentItem->balance = $balance > 0? $balance : 0;
                $assessmentItem->save();
            }

            } elseif ($stampdutyAssessment) {
                foreach($items as $item){
                    $assessmentItem = StampDutyAssessmentRecord::find($item['item_id']);
                    $amountPaid = $assessmentItem->amount_paid;
                    $amountDue =  $assessmentItem->tax_due;
                    $assessmentItem->amount_paid = $amountDue - $item['amount'];
                    if($amountPaid > 0 && $amountPaid < $amountDue){
                        $balance = $amountDue - $amountPaid;
                        $assessmentItem->item_payment_status = 2;//partially paid
                    }else if($amountPaid >= $amountDue){
                        $assessmentItem->item_payment_status = 3;//fully paid
                    }
                    
                    $assessmentItem->balance = $balance > 0? $balance : 0;
                    $assessmentItem->save();
                }
            } elseif ($landuseChargeAssessment) {
                foreach($items as $item){
                    $assessmentItem = LandUseChargeAssessmentRecord::find($item['item_id']);
                    $amountPaid = $assessmentItem->amount_paid;
                    $amountDue =  $assessmentItem->tax_base_amount;
                    $assessmentItem->amount_paid = $amountDue - $item['amount'];
                    $balance = $amountDue - $amountPaid;
                    if($amountPaid > 0 && $amountPaid < $amountDue){
                        $assessmentItem->item_payment_status = 2;//partially paid
                    }else if($amountPaid >= $amountDue){
                        $assessmentItem->item_payment_status = 3;//fully paid
                    }
                    $assessmentItem->balance = $balance > 0? $balance : 0;
                    $assessmentItem->save();
                }
            } elseif ($mdaAssessment) {
                foreach($items as $item){
                    $assessmentItem = MDAAssessmentRecord::find($item['item_id']);
                    $amountPaid = $assessmentItem->amount_paid;
                    $amountDue =  $assessmentItem->tax_base_amount;
                    $assessmentItem->amount_paid = $amountDue - $item['amount'];
                    $balance = $amountDue - $amountPaid;
                    if($amountPaid > 0 && $amountPaid < $amountDue){
                        $assessmentItem->item_payment_status = 2;//partially paid
                    }else if($amountPaid >= $amountDue){
                        $assessmentItem->item_payment_status = 3;//fully paid
                    }
                    $assessmentItem->balance = $balance > 0? $balance : 0;
                    $assessmentItem->save();
                }
            } 
        } else {
        
            $items = json_decode($paymentItems,true);//this is an array of objects
            if($whtAssessment) 
            {
                foreach($items as $item){
                    $assessmentItem = WhtAssessmentRecord::find($item['item_id']);
                    $amountPaid = $assessmentItem->amount_paid;
                    $amountDue =  $assessmentItem->amount_to_pay;
                    $assessmentItem->amount_paid = $amountPaid + $item['amount'];
                    $balance = $amountDue - $assessmentItem->amount_paid;
                    if($amountPaid > 0 && $amountPaid < $amountDue){
                        $assessmentItem->item_payment_status = 2;//partially paid
                    }else if($amountPaid >= $amountDue){
                        $assessmentItem->item_payment_status = 3;//fully paid
                    }
                    $assessmentItem->balance = $balance > 0? $balance : 0;
                    $assessmentItem->save();
                }
            } elseif ($stampdutyAssessment) 
            {
                foreach($items as $item){
                    $assessmentItem = StampDutyAssessmentRecord::find($item['item_id']);
                    $amountPaid = $assessmentItem->amount_paid;
                    $amountDue =  $assessmentItem->tax_due;
                    $assessmentItem->amount_paid = $amountPaid + $item['amount'];

                    $balance = $amountDue - $assessmentItem->amount_paid;

                    if($amountPaid > 0 && $amountPaid < $amountDue){
                        $assessmentItem->item_payment_status = 2;//partially paid
                    }else if($amountPaid >= $amountDue){
                        $assessmentItem->item_payment_status = 3;//fully paid
                    }
                    
                    $assessmentItem->balance = $balance > 0? $balance : 0;
                    $assessmentItem->save();
                }
            } elseif ($landuseChargeAssessment) 
            {
                foreach($items as $item){
                    $assessmentItem = LandUseChargeAssessmentRecord::find($item['item_id']);
                    $amountPaid = $assessmentItem->amount_paid;
                    $amountDue =  $assessmentItem->tax_base_amount;
                    $assessmentItem->amount_paid = $amountPaid + $item['amount'];
                    $balance = $amountDue - $assessmentItem->amount_paid;

                    if($amountPaid > 0 && $amountPaid < $amountDue){
                        $assessmentItem->item_payment_status = 2;//partially paid
                    }else if($amountPaid >= $amountDue){
                        $assessmentItem->item_payment_status = 3;//fully paid
                    }
                    $assessmentItem->balance = $balance > 0? $balance : 0;
                    $assessmentItem->save();
                }
            } elseif ($mdaAssessment) 
            {
                
                foreach($items as $item){
                    $assessmentItem = MDAAssessmentRecord::find($item['item_id']);
                    $amountPaid = $assessmentItem->amount_paid;
                    $amountDue =  $assessmentItem->tax_base_amount;
                    $assessmentItem->amount_paid = $amountPaid + $item['amount'];
                    $balance = $amountDue - $assessmentItem->amount_paid;

                    if($amountPaid > 0 && $amountPaid < $amountDue){
                        $assessmentItem->item_payment_status = 2;//partially paid
                    }else if($amountPaid >= $amountDue){
                        $assessmentItem->item_payment_status = 3;//fully paid
                    }
                    $assessmentItem->balance = $balance > 0? $balance : 0;
                    $assessmentItem->save();
                }
            } 
        }
        return $assessmentItem;
    }
}

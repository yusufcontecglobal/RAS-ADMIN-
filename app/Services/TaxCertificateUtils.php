<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\Corporate;
use App\Models\DirectAssessment;
use App\Models\Invoice;
use App\Models\TaxCertificate;
use App\Models\TaxpayerType;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class TaxCertificateUtils {
    public static function makeTaxCertificate(TaxpayerType $taxpayerType, Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $rules = [
            'taxpayer_id' => 'required|string',
            'taxpayer_type_id' => 'required|integer|exists:taxpayer_types,id',
            'tax_date' => 'required|digits:4|integer|min:1900|max:'.(date('Y')-1),
            'issued' => 'nullable|boolean',
        ];

        $validatedData = $request->validate($rules);

        $dateStartTemp = Carbon::createFromFormat('Y', $request->tax_date);
        $taxDate = $dateStartTemp->copy()->endOfYear();
        $validatedData['tax_date'] = $taxDate;

        $taxpayer = null;
        $taxpayerName = null;
        $address = null;

        $user = User::find(auth()->id());
        
        if($taxpayerType->name == 'Corporate') {
            $taxpayer = Corporate::where('taxpayer_id', $request->taxpayer_id)->first();
            $taxpayerName = $taxpayer->company_name;
            $address = $taxpayer->contact_address;
        } else {
            
        }

        try {

            if ($taxpayer->tax_office_id != $user->tax_office_id) {
                $responseMessage = 'The selected taxpayer does not belong to the same tax office as you.';
                return [
                    'status' => $status,
                    'message' => $responseMessage,
                    'data' => $responseData,
                    'error' => $error,
                ];
            }

            $dateStartTemp = Carbon::createFromFormat('Y', $request->tax_date);
            $dateStart = $dateStartTemp->copy()->startOfYear();
            $dateEndTemp = Carbon::createFromFormat('Y', $request->tax_date);
            $dateEnd = $dateEndTemp->copy()->endOfYear();

            $existingCertificate = TaxCertificate::where([
                ['taxpayer_id', '=', $request->taxpayer_id],
                ['tax_date', '>=', $dateStart],
                ['tax_date', '<=', $dateEnd],
            ])->first();
            if ($existingCertificate) {
                $responseMessage = 'Tax Clearance Certificate already exists for the taxpayer for the specified date.';
                return [
                    'status' => $status,
                    'message' => $responseMessage,
                    'data' => $responseData,
                    'error' => $error,
                ];
            }

            $totalAnnualTaxDue = TaxCertificateUtils::totalAnnualTaxDue($taxpayerType, $taxpayer, $request->tax_date);
            $amountPaid = TaxCertificateUtils::annualAmountPaid($taxpayerType, $taxpayer, $request->tax_date);

            if($totalAnnualTaxDue > $amountPaid) {
                $responseMessage = 'Incomplete payment. The total amount paid (₦' . $amountPaid . ') is less than the total tax due (₦' . $totalAnnualTaxDue . ')';
                return [
                    'status' => $status,
                    'message' => $responseMessage,
                    'data' => $responseData,
                    'error' => $error,
                ];
            } elseif($amountPaid == 0) {
                $responseMessage = 'No tax paid for the selected year.';
                return [
                    'status' => $status,
                    'message' => $responseMessage,
                    'data' => $responseData,
                    'error' => $error,
                ];
            }

            $certificate = new TaxCertificate($validatedData);
            
            $certificate->tcc_number = TokenGenerator::taxCertificateId();
            $certificate->taxpayer_name = $taxpayerName;
            $certificate->tax_office_name = $taxpayer->taxOffice->name;
            $certificate->tin = $taxpayer->tin;
            $certificate->taxpayer_address = $address;
            $certificate->taxable_income = $totalAnnualTaxDue;
            $certificate->amount_paid = $amountPaid;

            $certificate->save();

            $status = true;
            $responseMessage = 'Certificated generated successfully.';
            $responseData = $certificate;

        } catch(Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = $e->getMessage();
        }

        return [
            'status' => $status,
            'message' => $responseMessage,
            'data' => $responseData,
            'error' => $error,
        ];
    }

    public static function totalAnnualTaxDue(TaxpayerType $taxpayerType, $taxpayer, $taxYear) {
        $taxDate = Carbon::createFromFormat('Y', $taxYear);  

        $dateMin = Carbon::parse($taxDate)->startOfYear();
        $dateMax = Carbon::parse($taxDate)->endOfYear();
        $amount = 0;

        if($taxpayerType->name == 'Corporate') {
            $amount = DB::table('monthly_assessments')
                ->where([
                    ['corporate_id', '=', $taxpayer->id],
                    ['due_date', '>=', $dateMin],
                    ['due_date', '<=', $dateMax],
                ])->sum('monthly_tax_due');
        } elseif($taxpayerType->name == 'Individual') {
            $amount = DB::table('direct_assessments')
                ->where([
                    ['individual_id', '=', $taxpayer->id],
                    ['due_date', '>=', $dateMin],
                    ['due_date', '<=', $dateMax],
                ])->sum('amount_due');
        }

        return $amount;
    }

    public static function annualAmountPaid(TaxpayerType $taxpayerType, $taxpayer, $taxYear) {

        $taxDate = Carbon::createFromFormat('Y', $taxYear);
        $dateMin = Carbon::parse($taxDate)->startOfYear();
        $dateMax = Carbon::parse($taxDate)->endOfYear();
        $amount = 0;

        if($taxpayerType->name == 'Corporate') {
            $amount = DB::table('monthly_assessments')
                ->leftJoin('invoices', 'invoices.assessment_id', 'monthly_assessments.id')
                ->where([
                    ['monthly_assessments.corporate_id', '=', $taxpayer->id],
                    ['monthly_assessments.due_date', '>=', $dateMin],
                    ['monthly_assessments.due_date', '<=', $dateMax],
                    ['invoices.payment_status', '=', 1],
                ])
                ->sum('amount_paid');
        } elseif($taxpayerType->name == 'Individual') {
            $amount = DB::table('direct_assessments')
                ->leftJoin('invoices', 'invoices.direct_assessment_id', 'direct_assessments.id')
                ->where([
                    ['direct_assessments.individual_id', '=', $taxpayer->id],
                    ['direct_assessments.due_date', '>=', $dateMin],
                    ['direct_assessments.due_date', '<=', $dateMax],
                    ['invoices.payment_status', '=', 1],
                ])->sum('amount_paid');
        }

        return $amount;
    }
}
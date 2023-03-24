<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class MerchantDataController extends Controller
{
    
    public const PAYE = "PAYE";
    public const DIRECT_ASSESSMENT = "DIRECT ASSESSMENT";
    /**
     * get resource collection
     * 
     */
    public function invoices(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // get paid invoices by default

        $request->validate([
            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',

            'date_created_start' => 'nullable|date_format:Y-m-d',
            'date_created_end' => 'nullable|date_format:Y-m-d',

            'paid_at_start' => 'nullable|date_format:Y-m-d',
            'paid_at_end' => 'nullable|date_format:Y-m-d',
        ]);

        $request->validate([
            'revenue_stream_name' => 'nullable|string|max:255'
        ]);

        $dataEquals = $request->validate([
            'user_id' => 'nullable|integer',
            'assessment_id' => 'nullable|integer',
            'direct_assessment_id' => 'nullable|integer',
            'reassessment_id' => 'nullable|integer',
            'payment_status' => 'nullable|integer|min:0',
            'corporate_id' => 'nullable|integer',
            'individual_id' => 'nullable|integer',
        ]);

        $dataLike = $request->validate([
            'invoice_number' => 'nullable|string',
            'email' => 'nullable|string',
            'phone_number' => 'nullable|string',
        ]);

        $paymentsDataEquals = $request->validate([
            'channel' => 'nullable|string',
        ]);

        try {

            $query = [];

            $rquested_revenue_stream_name = "";
            if($request->revenue_stream_name) {
                $rquested_revenue_stream_name = self::PAYE;
                if($request->revenue_stream_name === 'paye') {
                    $query = array_merge($query, [
                        ['invoices.corporate_id', '>', 0]
                    ]);
                } elseif($request->revenue_stream_name === 'direct_assessment') {
                $rquested_revenue_stream_name = self::DIRECT_ASSESSMENT;
                    $query = array_merge($query, [
                        ['invoices.individual_id', '>', 0]
                    ]);
                } 
            }

            foreach ($dataEquals as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['invoices.' . $safeTableCol, '=', $userInput]
                ]);
            } 

            foreach ($dataLike as $safeTableCol => $userInput) {
                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['invoices.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            foreach ($paymentsDataEquals as $safeTableCol => $userInput) {
                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['payments.' . $safeTableCol, '=', $userInput]
                ]);
            }

            // date filter
            $monthQuery = [];
            if ($request->date_created_start && $request->date_created_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_created_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_created_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [ // specify table name to avoid ambiguity
                    ['invoices.created_at', '>=', $dateStart],
                    ['invoices.created_at', '<=', $dateEnd],
                ];
            } elseif ($request->paid_at_start && $request->paid_at_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->paid_at_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->paid_at_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [ // specify table name to avoid ambiguity
                    ['invoices.paid_at', '>=', $dateStart],
                    ['invoices.paid_at', '<=', $dateEnd],
                ];

                $query = array_merge($query, [['invoices.payment_status', '=', 1]]);

            } elseif ($request->date_start && $request->date_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [ // specify table name to avoid ambiguity
                    ['invoices.updated_at', '>=', $dateStart],
                    ['invoices.updated_at', '<=', $dateEnd],
                ];
            }

            $invoices = DB::table('invoices')
                ->leftJoin('payments', 'payments.invoice_id', '=', 'invoices.id')
                ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                ->leftJoin('tax_offices', 'tax_offices.id', '=', 'corporates.tax_office_id') // NB
                ->where($query)
                ->where($monthQuery)
                ->select(
                    'invoices.*',
                    'payments.channel',
                    'corporates.company_name',
                    'tax_offices.name as tax_office_name',
                )
                ->orderBy('invoices.created_at', 'desc');
            $invoices->addSelect(DB::raw("'$rquested_revenue_stream_name' as revenue_stream"));
            if($request->per_page) {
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
                $responseMessage = 'No invoices found for this query.';
            }

            $status = true;
        
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MerchantDataController Get invoices'));

        return response()->json($res);
    }

    /**
     * get sum amount paid
     * 
     */
    public function amountPaid(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',

            'date_created_start' => 'nullable|date_format:Y-m-d',
            'date_created_end' => 'nullable|date_format:Y-m-d',

            'paid_at_start' => 'nullable|date_format:Y-m-d',
            'paid_at_end' => 'nullable|date_format:Y-m-d',
        ]);

        $request->validate([
            'revenue_stream_name' => 'nullable|string|max:255'
        ]);

        $dataEquals = $request->validate([
            'user_id' => 'nullable|integer',
            'assessment_id' => 'nullable|integer',
            'reassessment_id' => 'nullable|integer',
            'corporate_id' => 'nullable|integer',
        ]);

        $dataLike = $request->validate([
            'invoice_number' => 'nullable|string',
            'email' => 'nullable|string',
            'phone_number' => 'nullable|string',
        ]);

        try {

            $query = [
                ['payment_status', '=', 1] // only paid invoices
            ];

            if($request->revenue_stream_name) {
                if($request->revenue_stream_name === 'paye') {
                    $query = array_merge($query, [
                        ['invoices.corporate_id', '>', 0]
                    ]);
                } elseif($request->revenue_stream_name === 'direct_assessment') {
                    $query = array_merge($query, [
                        ['invoices.individual_id', '>', 0]
                    ]);
                } 
            }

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

           // date filter
           $monthQuery = [];
           if ($request->date_created_start && $request->date_created_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_created_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_created_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [
                    ['created_at', '>=', $dateStart],
                    ['created_at', '<=', $dateEnd],
                ];

            } elseif ($request->paid_at_start && $request->paid_at_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->paid_at_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->paid_at_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [
                    ['paid_at', '>=', $dateStart],
                    ['paid_at', '<=', $dateEnd],
                ];

                // only paid invoices
                $query = array_merge($query, [['payment_status', '=', 1]]);

            } elseif ($request->date_start && $request->date_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [
                    ['updated_at', '>=', $dateStart],
                    ['updated_at', '<=', $dateEnd],
                ];
            }

            $amount = Invoice::where($query)->where($monthQuery)->sum('amount_paid');

            $responseData = $amount;
            $status = true;
            $responseMessage = 'Query OK.';
        
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MerchantDataController Get invoices amounts paid'));

        return response()->json($res);
    }

    /**
     * get sum amount commission
     * 
     */
    public function merchantCommission(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // get paid by default
        if(!$request->has('payment_status')) {
            $request->merge([
                'payment_status' => 1,
            ]);
        }

        $request->validate([
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',

            'date_created_start' => 'nullable|date_format:Y-m-d',
            'date_created_end' => 'nullable|date_format:Y-m-d',

            'paid_at_start' => 'nullable|date_format:Y-m-d',
            'paid_at_end' => 'nullable|date_format:Y-m-d',
        ]);

        $request->validate([
            'revenue_stream_name' => 'nullable|string|max:255'
        ]);

        $dataEquals = $request->validate([
            'user_id' => 'nullable|integer',
            'assessment_id' => 'nullable|integer',
            'reassessment_id' => 'nullable|integer',
            'payment_status' => 'nullable|integer|min:0',
            'corporate_id' => 'nullable|integer',
        ]);

        $dataLike = $request->validate([
            'invoice_number' => 'nullable|string',
            'email' => 'nullable|string',
            'phone_number' => 'nullable|string',
        ]);

        try {

            $query = [];

            if($request->revenue_stream_name) {
                if($request->revenue_stream_name === 'paye') {
                    $query = array_merge($query, [
                        ['invoices.corporate_id', '>', 0]
                    ]);
                } elseif($request->revenue_stream_name === 'direct_assessment') {
                    $query = array_merge($query, [
                        ['invoices.individual_id', '>', 0]
                    ]);
                } 
            }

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

           // date filter
           $monthQuery = [];
           if ($request->date_created_start && $request->date_created_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_created_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_created_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [
                    ['created_at', '>=', $dateStart],
                    ['created_at', '<=', $dateEnd],
                ];
            } elseif ($request->paid_at_start && $request->paid_at_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->paid_at_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->paid_at_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [
                    ['paid_at', '>=', $dateStart],
                    ['paid_at', '<=', $dateEnd],
                ];

                // only paid invoices
                $query = array_merge($query, [['payment_status', '=', 1]]);

            } elseif ($request->date_start && $request->date_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [ // specify table name to avoid ambiguity
                    ['updated_at', '>=', $dateStart],
                    ['updated_at', '<=', $dateEnd],
                ];
            }

            $amount = Invoice::where($query)->where($monthQuery)->sum('merchant_commission');

            $responseData = $amount;
            $status = true;
            $responseMessage = 'Query OK.';
        
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MerchantDataController Get invoices amounts paid'));

        return response()->json($res);
    }
}

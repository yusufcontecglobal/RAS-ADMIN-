<?php

namespace App\Http\Controllers;

use App\Models\Corporate;
use App\Models\PaymentHistory;
use App\User;
use Illuminate\Http\Request;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Throwable;

class PaymentHistoryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {

        $response = "failure";
        $responseMessage = null;
        $status = false;
        $error = null;

        $user = User::find(auth()->id());

        if ($user->hasRole('corporate_editor') || $user->hasRole('corporate_manager') || $user->hasRole('corporate_viewer')) {
            $request->merge([
                'corporate_id' => auth()->user()->corporate_id
            ]);
        }

        $request->validate(['corporate_id' => 'required|integer']);


        try {
            $corporate = Corporate::find($request->corporate_id);

            if (($user->hasRole('revenue_editor') || $user->hasRole('revenue_manager')) && ($user->tax_office_id !== $corporate->tax_office_id)) {
                $responseMessage = "Corporate not under your tax office";
            } else {
                $response = PaymentHistory::where('corporate_id', $request->corporate_id);

                if ($request->has('payment_type')) {
                    $response->where('payment_type', '=', $request->payment_type);
                }
                if ($request->has('reference_id')) {
                    $response->where('reference_id', '=', $request->reference_id);
                }
                if ($request->has('status')) {
                    $response->where('status', '=', $request->status);
                }
                if ($request->has('employee_id')) {
                    $response->where('employee_id', '=', $request->employee_id);
                }

                $status = true;
                $responseMessage = "Payment history fetched successfully";

                $response = $response->paginate($request->has('per_page') ? (int)$request->per_page : 20);
            }
        } catch (Throwable $e) {
            $status = false;
            $response = "failure";
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Fetch Payment History'));

        return response()->json($res);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $error = null;
        $response = "failure";
        $responseMessage = null;
        $status = false;

        $user = User::find(auth()->id());

        if ($user->hasRole('corporate_editor') || $user->hasRole('corporate_manager')) {
            $request->merge([
                'corporate_id' => auth()->user()->corporate_id
            ]);
        }

        $validatedData = $request->validate([
            'payment_type' => 'required|string|max:255',
            'payment_description' => 'required|string|max:255',
            'amount' => 'required|numeric',
            'user_id' => 'required|numeric|exists:users,id',
            'corporate_id' => 'required|numeric|exists:corporates,id',
            'employee_id' => 'required|numeric|exists:employees,id',
            'reference_id' => 'required|numeric|unique:payment_histories,reference_id',
            'status' => 'required|string'
        ]);

        try {

            $corporate = Corporate::find($request->corporate_id);

            if (($user->hasRole('revenue_editor') || $user->hasRole('revenue_manager')) && ($user->tax_office_id !== $corporate->tax_office_id)) {
                $responseMessage = "Corporate not under your tax office";
            } else {
                $response = PaymentHistory::create($validatedData);
                $status = true;
                $responseMessage = "Payment history created successfully";
            }
        } catch (Throwable $e) {
            $status = false;
            $response = "failure";
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Payment History'));

        return response()->json($res);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\PaymentHistory  $paymentHistory
     * @return \Illuminate\Http\Response
     */
    public function singlePaymentHistory(Request $request)
    {
        $error = null;
        $status = false;
        $response = "failure";
        $responseMessage = null;

        $user = User::find(auth()->id());

        if ($user->hasRole('corporate_editor') || $user->hasRole('corporate_manager') || $user->hasRole('corporate_viewer')) {
            $request->merge([
                'corporate_id' => auth()->user()->corporate_id
            ]);
        }

        $request->validate([
            'id' => 'required|numeric|exists:users,id',
            'corporate_id' => 'required|numeric|exists:corporates,id'
        ]);

        try {
            $paymentRecord = PaymentHistory::where([
                'id' => $request->id,
                'corporate_id' => $request->corporate_id
            ])->first();
            if (!$paymentRecord) {
                $responseMessage = "No record found";
            } else {
                $response = $paymentRecord;
                $status = true;
                $responseMessage = "Payment record found";
            }
        } catch (Throwable $e) {
            $status = false;
            $response = "failure";
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Single Payment History'));

        return response()->json($res);
    }
}

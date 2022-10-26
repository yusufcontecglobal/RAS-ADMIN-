<?php

namespace App\Http\Controllers;

use App\Models\Corporate;
use App\Models\Individual;
use App\Models\TaxCertificate;
use App\Models\TaxOffice;
use App\Models\TaxpayerType;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\Services\TaxCertificateUtils;
use App\Services\TokenGenerator;
use Illuminate\Http\Request;
use Throwable;

class TaxCertificateController extends Controller
{   
    /**
     * Get a collection of certificates
     */
    public function index(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // for filtering the queries
        $colEqualsData = $request->validate([
            
        ]);

        // for filtering the queries
        $colLikeData = $request->validate([
            
        ]);

        $query = [];

        // set query filters
        foreach ($colEqualsData as $safeTableCol => $userInput) {

            if($userInput === null) continue;

            $query = array_merge($query, [
                [$safeTableCol, '=', $userInput]
            ]);
        }

        // set query filters
        foreach ($colLikeData as $safeTableCol => $userInput) {

            if($userInput === null) continue;

            $query = array_merge($query, [
                [$safeTableCol, 'LIKE', '%' . $userInput . '%',]
            ]);
        }

        try {
            $responseData = TaxCertificate::where($query)->orderBy('tax_date', 'desc')->get();
            $responseMessage = 'Query ok';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Tax Certificate'));

        return response()->json($res);
    }

    /**
     * create Tax Clearance Certificate
     */
    public function store(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $rules = [
            'taxpayer_type_id' => 'required|integer|exists:taxpayer_types,id',
        ];

        $request->validate($rules);

        // check that the taxpayer type exists
        $taxpayerType = TaxpayerType::find($request->taxpayer_type_id);
        
        if(!$taxpayerType) {
            $responseMessage = 'A valid taxpayer type is required.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Tax Certificate'));

            return response()->json($res);
        }

        $result = TaxCertificateUtils::makeTaxCertificate($taxpayerType, $request);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
            'response' => $result['data'],
            'error' => null,
        ]);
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
        $taxCertificate = TaxCertificate::find($id);
        if(!$taxCertificate) {
            $responseMessage = 'No tax certificate with that ID.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get a tax certificate'));

            return response()->json($res);
        }

        try {

            $corporate = Corporate::where('taxpayer_id', $taxCertificate->taxpayer_id)->first();
            $individual = Individual::where('taxpayer_id', $taxCertificate->taxpayer_id)->first();

            if(!$corporate && !$individual) {
                $responseMessage = 'Malformed request.';
            } elseif (!$user->actingForRevenue() && (
                ($individual && $user->individual_id != $individual->id) || 
                ($corporate && $user->corporate_id != $corporate->id)
            )) {
                $responseMessage = 'You can only have access to your data.';
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $responseData = $taxCertificate;
                $responseMessage = 'TaxCertificate found';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get an tax certificate'));

        return response()->json($res);
    }
}

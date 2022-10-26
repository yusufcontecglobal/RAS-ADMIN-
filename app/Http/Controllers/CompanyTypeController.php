<?php

namespace App\Http\Controllers;

use App\Models\CompanyType;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Throwable;

/**
 * 
 * Handles CRUD operations for Economic Activity related actions
 */
class CompanyTypeController extends Controller
{

    public function index(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            // $responseData = CompanyType::where('status', 1)->orderBy('name', 'asc')->get();
            $responseData = CompanyType::all();
            $responseMessage = 'Query ok';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Company Types'));

        return response()->json($res);

    }
}

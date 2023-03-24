<?php

namespace App\Http\Controllers;

use App\Models\TaxOffice;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Throwable;

/**
 * Handles CRUD operations for TaxOffice related actions
 * 
 */
class TaxOfficeController extends Controller
{

    /**
     * get tax office collection
     */
    public function index(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $responseData = TaxOffice::where('active', 1)->orderBy('name', 'asc')->get();
            $responseMessage = 'Query ok';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Industry Sectors'));

        return response()->json($res);
    }
}

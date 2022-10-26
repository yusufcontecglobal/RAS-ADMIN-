<?php

namespace App\Http\Controllers;

use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use App\Models\Postalcode;
use App\Models\State;
use Illuminate\Support\Facades\DB;
use Throwable;


class PostalcodeController extends Controller
{
    //
    public function getPostalCodes(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $responseData = DB::table('postalcodes')
                ->leftJoin('states', 'states.id', 'postalcodes.state_id')
                ->where('states.active', 1)
                ->where('postalcodes.active', 1)
                ->select(
                    'postalcodes.*', 
                    'states.name as state'
                )
                ->orderBy('name', 'asc')->get();
            $responseMessage = 'Query ok';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All PostalCodes'));

        return response()->json($res);
    }

    public function localGovernments(Request $request) {
        $responseData = null;
        $error = null;
        $status = true;
        $responseMessage = 'OK';

        $responseData = State::all();

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get all Local Governments'));

        return response()->json($res);

    }
}

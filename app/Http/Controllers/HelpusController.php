<?php

namespace App\Http\Controllers;

use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Rules\PhoneNumber;
use App\Models\Helpus;
use App\Models\HelpusQueryType;
use Throwable;

class HelpusController extends Controller {

    public function index(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $validatedData = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email:rfc,dns',
            'phone' => ['nullable', new PhoneNumber],
            'query_type' => 'required|integer',
            'query' => 'required|string|min:8|max:255',
        ]);

        try {

            if (!$this->isValidQueryType($request->query_type)) {
                $status = false;
                $responseData = null;
                $responseMessage = $request->query_type . ' is not a valid Query Type';
            } else {
                $responseData = Helpus::create($validatedData);
                $responseMessage = 'Query ok';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.' . $e;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All PostalCodes'));

        return response()->json($res);
    }

    private function isValidQueryType(string $option) {

        $recordExists = HelpusQueryType::where('id', $option)->first();
        if ($recordExists)
            return true;

        return false;
    }

    public function queryTypeCategories(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            
            $responseData = HelpusQueryType::where([
                ['active', '=', 1],
            ])->get();
            
            $responseMessage = 'Query ok';
            $status = true;

        }  catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Helpus Query Types'));

        return response()->json($res);

    }
    

    /**
     * get resource collection
     * 
     */
    public function list(Request $request)
    { 
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
                $queryRecord = DB::table('helpus')
                    ->leftJoin('helpus_querytype', 'helpus_querytype.id', '=', 'helpus.query_type')
                    ->select('helpus.*','helpus_querytype.categories as query_type');
                if($request->per_page) {
                    $queryRecord = $queryRecord->paginate((int)$request->per_page);
                    $responseData = $queryRecord;
                } else {
                    $queryRecord = $queryRecord->get();
                    $responseData = [];
                    $responseData['data'] = $queryRecord;
                }                

                if ($queryRecord && $queryRecord->count() > 0) {
                    $responseMessage = 'Record found';
                } else {
                    $responseMessage = 'No Record found';
                }

                $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Reminders'));

        return response()->json($res);
    }
}

<?php

namespace App\Http\Controllers;

use App\Imports\BusinessLocationImport;
use App\Models\Location;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class BusinessLocationController extends Controller
{
    public static function storeBusinessLocation(Request $request){
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        try{

            $rows = Excel::toArray(new BusinessLocationImport ,storage_path('files/location.xlsx'));
            foreach($rows[0] as $row){
               Location::updateOrCreate(
                  [
                      'town'=> $row[2],
                  ],
                  [
                      'lga'=> $row[0],
                      'district'=>$row[1],
                      'town'=>$row[2],
                      'zip_code'=>$row[3],
                  ]
                  );
            }

                $status=true;
                $responseData = "Industry location created";
                $responseMessage = "Industry location created";
        }catch(Throwable $ex){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create All Industry Sectors and Sub Sectros'));
        return response()->json($res);
    }
}

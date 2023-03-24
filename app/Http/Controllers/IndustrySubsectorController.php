<?php

namespace App\Http\Controllers;

use App\Models\IndustrySubsector;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Throwable;

class IndustrySubsectorController extends Controller
{
    public static function  storeSubsector(Request $request){
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $data = [];
        $industrySubSectorData = IndustrySubsector::arrangedData();
                
        if($industrySubSectorData ){
            try{
                foreach($industrySubSectorData as $name=> $sector_id){
                    $data['name'] = $name;
                    $data['industry_sector_id'] = $sector_id;
                     IndustrySubsector::updateOrCreate($data);
                    }
                    $status=true;

            }catch(Throwable $ex){
            } catch (Throwable $ex) {
                $responseMessage = 'Error has occured.';
                $error = LogUtils::errorLog($ex);
            }
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Industry Sectors'));
        return response()->json($res);
    }
}

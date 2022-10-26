<?php

namespace App\Http\Controllers;

use App\Imports\LGAsImport;
use App\Models\BusinessMobility;
use App\Models\BusinessType;
use App\Models\IndustrySector;
use App\Models\LGA;
use App\Models\Town;
use App\Models\Ward;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class LGATownWardController extends Controller
{
    public function store(Request $request){
        ini_set('max_execution_time',300);
        $status=false;
        $responseData=null;
        $error=null;
        $towns =null;
        try{
        $rows = Excel::toArray(new LGAsImport ,storage_path('files/lgas.xlsx'));
        foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            
            $lgasData = $row[0];
            $townData = $row[1];
            $wardsData= $row[2];
            $lga = LGA::updateOrCreate(
                ['name'=> $lgasData], //condition to check for
                ['name'=>$lgasData]  // data to insert or update
            );
    
           $towns =  Town::updateOrCreate([
                        'lga_id' => $lga->id,
                        'name' => $townData,
                    ],[
        
                        'lga_id' => $lga->id,
                        'name' => $townData,
                    ]);
                    
                    Ward::updateOrCreate(
                        ['town_id'=>$towns->id, 'name'=>$wardsData],
                        ['town_id'=>$towns->id, 'name'=>$wardsData]
                    );
           }

            
           $status=true;
           $responseData = "Ok";
           $responseMessage = "Business location data created";
            
       } catch (Throwable $ex) {
           $responseMessage = 'Error has occured.';
           $error = LogUtils::errorLog($ex);
       }


   $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
   write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create All Industry Sectors and Sub Sectros'));
   return response()->json($res);
    }


    public function sectorsAndMobility(Request $request){
        ini_set('max_execution_time',300);
        $status=false;
        $responseData=null;
        $error=null;
        $mobility =null;
        try{
        $rows = Excel::toArray(new LGAsImport ,storage_path('files/mobility-sectors.xlsx'));
        foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            
            $businessTypeData = $row[0];
            $businessMobolityData = $row[1];
            $businessSectorData= $row[2];
            $businessType = BusinessType::updateOrCreate(
                ['name'=> $businessTypeData], //condition to check for
                ['name'=>$businessTypeData]  // data to insert or update
            );
    
           $mobility =  BusinessMobility::updateOrCreate([
                        'business_type_id' => $businessType->id,
                        'name' => $businessMobolityData,
                    ],[
                        'business_type_id' => $businessType->id,
                        'name' => $businessMobolityData
                    ]);
                    
                    IndustrySector::updateOrCreate(
                        
                        ['business_mobility_id'=>$mobility->id, 'name'=>$businessSectorData],
                        ['business_mobility_id'=>$mobility->id, 'name'=>$businessSectorData]
                    );
           }

            
           $status=true;
           $responseData = "Ok";
           $responseMessage = "Business sectors data created";
            
       } catch (Throwable $ex) {
           $responseMessage = 'Error has occured.';
           $error = LogUtils::errorLog($ex);
       }


   $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
   write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create All Industry Sectors and Sub Sectros'));
   return response()->json($res);
    }
}

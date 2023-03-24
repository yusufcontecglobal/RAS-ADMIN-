<?php

namespace App\Http\Controllers;

use App\Http\Middleware\Role;
use App\Imports\IndustrySubSectorImport;
use App\Imports\WithholdingTaxPaymentTypesImport;
use App\Models\BusinessMobility;
use App\Models\BusinessType;
use App\Models\EIRSSettlement;
use App\Models\IndustrySector;
use App\Models\IndustrySubsector;
use App\Models\Role as ModelsRole;
use App\Models\WHTPaymentType;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * 
 * Handles CRUD operations for Industry Sector related actions
 */
class IndustrySectorController extends Controller
{
    public function index(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $industrySectorsMain = DB::table('industry_sectors')->where('industry_sectors.active', 1)->where('industry_sectors.name', '!=', 'Others')->orderBy('industry_sectors.name', 'asc')
            ->leftJoin('business_mobilities','business_mobilities.id','=','industry_sectors.business_mobility_id')
            ->leftJoin('business_types','business_mobilities.business_type_id','=','business_types.id')
            ->select(
                'industry_sectors.id',
                'industry_sectors.business_mobility_id',
                'industry_sectors.name',
                'industry_sectors.active',
                'business_types.name as business_type_name',
                'business_mobilities.name as business_mobility_name'
                )->get();
            // $industrySectorsMain = IndustrySector::where('active', 1)->where('name', '!=', 'Others')->orderBy('name', 'asc')->get();
            $industrySectorOthers = DB::table('industry_sectors')->where('industry_sectors.active', 1)->where('industry_sectors.name', 'Others')->orderBy('industry_sectors.name', 'asc')
            ->leftJoin('business_mobilities','business_mobilities.id','=','industry_sectors.business_mobility_id')
            
            ->select(
                'industry_sectors.id',
                'industry_sectors.business_mobility_id',
                'industry_sectors.name',
                'industry_sectors.active',
                'business_mobilities.name as business_mobility_name'
                )->get();
            // $industrySectorOthers = IndustrySector::where('active', 1)->where('name', 'Others')->orderBy('name', 'asc')->get();
            $responseData = $industrySectorsMain->merge($industrySectorOthers);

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

    public static function storeIndusrySectorData(Request $request){
        ini_set('max_execution_time',900);
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
            try{
                // $rows = Excel::toArray(new IndustrySubSectorImport ,storage_path('files/subsector.xlsx'));
                $rows = Excel::toArray(new IndustrySubSectorImport ,storage_path('files/sub-sectors-and-sectors-and-mobility-and-types.xlsx'));

                foreach($rows[0] as $row){
                 if($row[1] ==null){//skip empty rows in the excel sheet
                     continue;
                 }
                 $industryTypeData = $row[0];
                 $industryMobilityData = $row[1];
                 $industrySectorData = $row[2];
                 $industrySubsectorData = $row[3];
                 $industryTypes = BusinessType::updateOrCreate(
                     ['name'=>$industryTypeData],
                     ['name'=>$industryTypeData]
                 );
                 $industryMobility = BusinessMobility::updateOrCreate(
                     ['name'=>$industryMobilityData, 'business_type_id'=>$industryTypes->id],
                     ['name'=>$industryMobilityData, 'business_type_id'=>$industryTypes->id]
                 );
                 $industrySectors = IndustrySector::updateOrCreate(
                     ['name'=> $industrySectorData,'business_mobility_id'=>$industryMobility->id], //condition to check for
                     ['name'=> $industrySectorData,'business_mobility_id'=>$industryMobility->id]
                 );
         
                  IndustrySubsector::updateOrCreate(
                         [
                             'business_type' => $industryTypeData,
                             'name' => $industrySubsectorData,
                            ],
                            [
                             'business_type' => $industryTypeData,
                             'business_mobility'=>$industryMobilityData,
                             'industry_sector_id' => $industrySectors->id,
                             'name' => $industrySubsectorData,
                         ]
                    );
                }
                 
                $status=true;
                $responseData = "Industry sectors and sub sectors created";
                $responseMessage = "Industry sectors and sub sectors created";
                
            } catch (Throwable $ex) {
                $responseMessage = 'Error has occured.';
                $error = LogUtils::errorLog($ex);
            }


        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create All Industry Sectors and Sub Sectros'));
        return response()->json($res);
    }

   public function getSubSectors($id){
      $sectors = IndustrySector::where(['id'=>$id])->first();
    //   return $sectors;
      $subSectors=null;

      if($sectors){
          $subSectors = $sectors->subSectors;
        // $subSectors= IndustrySector::with('subSectors')->find($id);
      }

      if($subSectors !=null){
         foreach($subSectors as $sub){
             $sub->sector;
         }
         return   response()->json($subSectors);
      }
      return null;
   } 

   public function createSectors(Request $request){
       ini_set('max_execution_time',1200);
       return self::storeIndusrySectorData($request);
   }

   public function getIndustrySectorsByThereUniqueName(Request $request){
       $responseMessage='';
       $responseData=null;
       $error=null;
       $status=false;
       $industrySectors=null;
      try{
        $industrySectors = DB::table('industry_sectors')
        ->select(['id','name','business_mobility_id'])->groupBy('name')->get();
        if($industrySectors){
            $responseData = $industrySectors;
            $responseMessage = "Industry sectors found";

        }else{

            $responseMessage = "Industry sectors could not be found";
        }
        $status=true;
        
    } catch (Throwable $ex) {
        $responseMessage = 'Error has occured.';
        $error = LogUtils::errorLog($ex);
    }
    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'getIndustrySectorsByThereUniqueName'));
    return response()->json($res);
   }
}

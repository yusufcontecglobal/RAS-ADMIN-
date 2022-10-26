<?php

namespace App\Http\Controllers;

use App\Models\AssetType;
use App\Models\BuildingCompletion;
use App\Models\BuildingOccupancy;
use App\Models\BuildingOwnership;
use App\Models\BuildingPurpose;
use App\Models\BuildingType;
use App\Models\LGA;
use App\Models\Location;
use App\Models\TaxpayerRole;
use App\Models\Town;
use App\Models\Ward;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Builder\BuilderCollection;
use Throwable;

class BuildingDepenciesController extends Controller
{
    public function insertBuildingDependencies(Request $request){
        $responseMessage ='';
        $error = null;
        $status = false;
        $response = '';
        DB::beginTransaction();
        try{
        $buildingType         =  BuildingType::buildinTypes();
        $buildingCompletion  =  BuildingCompletion::buildingCompletion();
        $buildingPurpose      = BuildingPurpose::buildingPurposes();
        $buildingOwnership    = BuildingOwnership::buildingOwnership();
        $buildingOccupancies  =BuildingOccupancy::buildingOccupancyType();
        foreach($buildingType as $type){
           BuildingType::updateOrCreate(
                ['name'=>$type],
                ['name'=>$type]
            );
        }

        foreach($buildingCompletion as $completion){
             BuildingCompletion::updateOrCreate(
                  ['name'=>$completion]//condition and data are same
              );
          }

          foreach($buildingPurpose as $purpose){
             BuildingPurpose::updateOrCreate(
                  ['name'=>$purpose]//condition and data are same
              );
          }

          foreach($buildingOwnership as $ownership){
             BuildingOwnership::updateOrCreate(
                  ['name'=>$ownership]//condition and data are same
              );
          }

          foreach($buildingOccupancies as $occupants){
             BuildingOccupancy::updateOrCreate(
                  ['name'=>$occupants]//condition and data are same
              );
          }
          DB::commit();
          $status=true;
          $responseData = "Data created ";
          $responseMessage = "Data created";

      } catch (Throwable $ex) {
          DB::rollBack();
          $responseMessage = 'Error has occured.';
          $error = LogUtils::errorLog($ex);
      }
      $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create All Industry Sectors and Sub Sectros'));
        return response()->json($res);
    }

    public function getBuildingDependencies(){

            $buildingType = BuildingType::select('id','name')->get();
            $buildingCompletion = BuildingCompletion::select('id','name')->get();
            $buildingOwnership  = BuildingOwnership::select('id','name')->get();
            $buildingPurpose   =  BuildingPurpose::select('id','name')->get();
            $buildingOccupancies = BuildingOccupancy::select('id','name')->get();
            $assetType = AssetType::where(['name'=> AssetType::BUILDINGASSETTYPE])->first();
            $taxpayerRoles = DB::table('taxpayer_roles')->where('asset_type_id','=',$assetType->id)
            ->leftJoin('taxpayer_types','taxpayer_types.id','taxpayer_roles.taxpayer_type_id')
            ->get(['taxpayer_roles.name','taxpayer_roles.id','taxpayer_types.name as taxpayer_type']);
            
              $data =[
                  'building_type'=>$buildingType,
                  'building_completion'=>$buildingCompletion,
                  'building_purpose'=>$buildingPurpose,
                  'building_occupancy'=>$buildingOccupancies,
                  'building_ownership'=>$buildingOwnership,
                //   'taxpayer_roles'            => TaxpayerRole::select('id', 'name')->get(),
                  'taxpayer_roles'            => $taxpayerRoles,
                  'asset_types'               => AssetType::select('id', 'name')->groupBy('name')->get(),
                // 'lgas'                      => Location::groupBy('lga')->select('lga')->get(),
                  'lgas'                      => LGA::select('name','id')->get(),
                  'towns'                     => Town::select( 'id', 'name', 'lga_id')->get(),
                  'wards'                     => Ward::select('id','name','town_id')->get(),
                  'building_status'           =>['active','inactive']
              ];

              return AppHttpUtils::responseStructure('OK', true, $data);

    }
}

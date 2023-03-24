<?php

namespace App\Http\Controllers;

use App\Imports\GroundpropertyOccupancyTableForLandUseChargeAssessment;
use App\Imports\LandUseChargeAssessmentTypeImport;
use App\Models\AssetType;
use App\Models\GroundPropertOccupancyForLandUseChargeAssessment;
use App\Models\LandUseChargeAssessmentType;
use App\Models\TaxpayerRole;
use App\Models\TaxpayerType;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class LandUseChargeDependencyDataController extends Controller
{
    public static function createLandUseChargeAssessmentType()
    {
        $rows = Excel::toArray(new LandUseChargeAssessmentTypeImport ,storage_path('files/land-use-charge-assessment-type.xlsx'));
        $assessmentType=null;
        foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
           
            $land_rate_type =   $row[1];
            $frequency =        $row[2];
            $computation_type = $row[3];
            $rate =             $row[4];
            $assessmentType = LandUseChargeAssessmentType::updateOrCreate(
                ['frequency' => $frequency,'land_rate_type'=>$land_rate_type,'computation_type'=>$computation_type],
                [
                    'rate' => $rate,
                    'frequency' => $frequency,
                    'land_rate_type'=>$land_rate_type,
                    'computation_type'=> ucfirst($computation_type)
                ]
            );
        }  
        if($assessmentType) return true;

        else return false; 
    }

    public static function createGroundPropertyOccupancyData()
    {
        $rows = Excel::toArray(new GroundpropertyOccupancyTableForLandUseChargeAssessment ,storage_path('files/ground-property-occupancy-table.xlsx'));
        $groundPropertyOccupancy=null;
        foreach($rows[0] as $row){
            if($row[0] ==null){//skip empty rows in the excel sheet
                continue;
            }
           
            $assessment_type =             $row[0];
            $zone_code =                   $row[1];
            $land_purpose =                $row[2];
            $allocation_type =             $row[3];
            $occupancy_type  =             $row[4];
            $land_details_concatenation =  $row[5];
            $state_allocation_rate =       $row[6];
            $purpose_rate =                $row[7];
            $zone_rate =                $row[8];
            $occupancy_rate =              $row[9];

            $groundPropertyOccupancy = GroundPropertOccupancyForLandUseChargeAssessment::updateOrCreate(
                [
                    'assessment_type' => $assessment_type,
                    'zone_code'=>$zone_code,
                    'allocation_type'=>$allocation_type,
                    'land_purpose'=>$land_purpose,
                    "occupancy_type" => $occupancy_type,
                ],
                [
                    'assessment_type' => $assessment_type,
                    'zone_code'=>$zone_code,
                    'allocation_type'=>$allocation_type,
                    'land_purpose'=>$land_purpose,
                    "occupancy_type" => $occupancy_type,
                    "land_details_concatenation" => $land_details_concatenation,
                    "state_allocation_rate" => $state_allocation_rate,
                    "purpose_rate" => $purpose_rate,
                    "zone_rate" => $zone_rate,
                    "occupancy_rate" => $occupancy_rate,
                ]
            );
        }  
        if($groundPropertyOccupancy) return true;

        else return false; 
    }

    public function getLandUseChargeAssessmentTypes(Request $request)
    { 

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $request->validate(['per_page'=>['nullable','integer']]);
        try {
            
            $assessment_type=null;
            if($request->per_page){
               $assessment_type = LandUseChargeAssessmentType::paginate((int) $request->per_page);
           }else{
               $assessment_type = LandUseChargeAssessmentType::all();
           }
           $status = true;
           $responseData = $assessment_type;
           $responseMessage = "Records found"; 
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeDependencyDataController#getLandUseChargeAssessmentTypes'));
        return response()->json($res);
    }

    public function getAllLandWithOwnerTaxpayerType(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $lands =null;//this records will be taken from the asset_taxpayer table
        $user = User::find(auth()->id());
        $query =[['asset_taxpayer.land_id','>',0]];
        $taxpayerType =null;
        $taxpayerRole =null;
        $landOwnersColsEqual =$request->validate([
            'land_name'=>['nullable','string'],
            'land_id' => ['nullable','string']
        ]);
        $request->validate(['per_page'=> 'nullable','integer']);
        try{
            foreach ($landOwnersColsEqual as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['asset_taxpayer.' . $safeTableCol, '=', $userInput]
                ]);
            }
            // get land as an asset from the asset type table
            $landAssetType = AssetType::where(['name'=> AssetType::LANDASSETTYPE])->first();
            //Check for the logged in user
                        //Check for the logged in user
            if($user->actingForRevenue()){
                if(!$user->hasRole('revenue_super_admin')){
                    $query = array_merge($query, 
                        ['asset_taxpayer.tax_office_id'  =>  $user->tax_office_id]
                    );
                }
                
                // Get only those taxpayer roles whose relationship with lands as owners. This could be a corporate or individual taxpayer
                $taxpayerRole  = TaxpayerRole::where([
                    'asset_type_id'=>$landAssetType->id, "name" => TaxpayerRole::OWNER
                    ])->get();
            }elseif($user->actingForCorporate()){
                // Since this is a corporate user, get the taxpayer type
                $taxpayerType = TaxpayerType::where(['name'=> TaxpayerType::CORPORATE])->first();
                
                //This will only be a corporate taxpayer
                $taxpayerRole  = TaxpayerRole::where([
                    'asset_type_id'=>$landAssetType->id,
                    "taxpayer_type_id" => $taxpayerType->id,
                    'name' => TaxpayerRole::OWNER
                    ])->get();
              //Merge queries
              $query= array_merge($query,['asset_taxpayer.corporate_id'  =>  $user->corporate_id]);
            }
            if($user->actingForIndividual()){
                $taxpayerType = TaxpayerType::where(['name'=> TaxpayerType::INDIVIDUAL])->first();
                // Only individual record will be found here
                $taxpayerRole  = TaxpayerRole::where([
                    'asset_type_id'=>$landAssetType->id, "taxpayer_type_id" => $taxpayerType->id,
                     'name' => TaxpayerRole::OWNER
                    ])->get();

              $query=  array_merge($query,['asset_taxpayer.individual_id'  =>  $user->individual_id]);
            }
            $taxpayerRoleIDs =[]; //To be used in the next query
            //It is assumed that there must always be a taxpayer role with any of the above conditions in place
            foreach($taxpayerRole as $roles){
              $taxpayerRoleIDs[] = $roles->id;
            }
        
            $landsThatLinkedToTaxpayersAsOwners  = DB::table('asset_taxpayer')->where($query)
               ->whereIn('asset_taxpayer.taxpayer_role_id',$taxpayerRoleIDs)
               ->leftJoin('lands','lands.id','=','asset_taxpayer.land_id')
               ->leftJoin('individuals','individuals.id','=','asset_taxpayer.individual_id')
               ->leftJoin('corporates','corporates.id','=','asset_taxpayer.corporate_id')
               ->leftJoin('towns','towns.id','=','lands.town_id')
               ->select(
                   'asset_taxpayer.taxpayer_role_id',
                   'asset_taxpayer.id',
                   'corporates.id as corporate_id',
                   'corporates.company_name',
                   'corporates.taxpayer_id as corporate_taxpayer_id',
                   'lands.*',
                   "individuals.first_name",
                   "individuals.id as individual_id",
                   "individuals.taxpayer_id as individual_taxpayer_id",
                   'individuals.surname',
                   'towns.name as town_name'
               );
            if($request->per_page){
                $landsThatLinkedToTaxpayersAsOwners = $landsThatLinkedToTaxpayersAsOwners->paginate((int) $request->per_page);
            }else{
               $landsThatLinkedToTaxpayersAsOwners = $landsThatLinkedToTaxpayersAsOwners->get();
            }

            if($landsThatLinkedToTaxpayersAsOwners){
                $status = true;
                $responseMessage = "Record found";
            }else{
                $responseMessage = "No record was found";
            }
           $responseData = $landsThatLinkedToTaxpayersAsOwners;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeDependencyDataController#getLandUseChargeAssessmentTypes'));
        return response()->json($res);
    }

}

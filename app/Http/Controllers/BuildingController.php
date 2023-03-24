<?php

namespace App\Http\Controllers;

use App\Http\Requests\GetBuildingRequest;
use App\Http\Requests\GetLinkedBuingsRequest;
use App\Http\Requests\LinkBuildingRequest;
use App\Http\Requests\StoreBuildingRequest;
use App\Models\AssetTaxpayer;
use App\Models\Building;
use App\Services\AppHttpUtils;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use App\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\UnauthorizedException;
use Illuminate\Auth\Access\AuthorizationException;
use Throwable;

class BuildingController extends Controller
{
   public  StoreBuildingRequest $buildingRequest;

  
    public function index(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = null;

        $user = User::find(auth()->id());
         $query = [];

         $buildingColsEquals = $request->validate([
            'id' => 'nullable|integer',
            "asset_type_id" => 'nullable|integer',
            'created_by_app_id' => 'nullable|integer',
            "taxpayer_role_id" => 'nullable|integer',
            "building_type_id" => 'nullable|integer',
            "building_completion_id" => 'nullable|integer',
            "building_ownership_id" => 'nullable|integer',
            "building_occupancy_id" => 'nullable|integer',
            "building_purpose_id" => 'nullable|integer',
            "industry_subsector_id" => 'nullable|integer',
            "town_id" => 'nullable|integer',
            "lga_id" => 'nullable|integer',
            'ward_id' => 'nullable|integer',
            'link_status'=>  'nullable|string',
            'building_status'=>  'nullable|string',
        ]);

        $assetTaxpayerColsEquals = $request->validate([
            'tax_office_id' => 'nullable|integer',
        ]);

        $buildingColsLike = $request->validate([
            "building_name" => 'nullable|string',
        ]);

       

        // check if user can have access to the taxpayer data
        if($user->actingForCorporate()) {
            if(!$request->building_name && !$request->building_id) { // not searching
                $query = array_merge($query, [['asset_taxpayer.corporate_id', '=', $user->corporate_id]]);
            }
        } elseif($user->actingForIndividual()) {
            if(!$request->building_name && !$request->building_id) { // not searching
                $query = array_merge($query, [['asset_taxpayer.individual_id', '=', $user->individual_id]]);
            }
        } elseif($user->actingForRevenue()) {
            if(!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
                if(!$request->building_name && !$request->building_id) { // not searching
                    $query = array_merge($query, [['buildings.tax_office_id', '=', $user->tax_office_id]]);
            }
            }
        } else {
            throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
        }
        
        try {

            foreach($buildingColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;

                $query = array_merge($query, [
                    ['buildings.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($buildingColsLike as $safeTableCol => $userInput) {
                if($userInput === null) continue;

                $query = array_merge($query, [
                    ['buildings.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

            foreach($assetTaxpayerColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['asset_taxpayer.' . $safeTableCol, '=', $userInput],
                ]);
            }

            $buildings =  DB::table('buildings')
                ->leftJoin('asset_taxpayer', 'asset_taxpayer.building_id', 'buildings.id')
                ->leftJoin('towns', 'towns.id', 'buildings.town_id')
                ->leftJoin('lgas', 'lgas.id', 'buildings.lga_id')
                ->leftJoin('corporates', 'corporates.id', 'asset_taxpayer.corporate_id')
                ->leftJoin('individuals', 'individuals.id', 'asset_taxpayer.individual_id')
                ->leftJoin('building_completions', 'building_completions.id', 'buildings.building_completion_id')
                ->leftJoin('building_ownerships', 'building_ownerships.id', 'buildings.building_ownership_id')
                ->leftJoin('building_types', 'building_types.id', 'buildings.building_type_id')
                ->leftJoin('building_occupancies', 'building_occupancies.id', 'buildings.building_occupancy_id')
                ->leftJoin('building_purposes', 'building_purposes.id', 'buildings.building_purpose_id')
                ->leftJoin('wards', 'wards.id', 'buildings.ward_id')
                ->where($query)
                ->select(
                    'buildings.id',
                    'buildings.building_id',
                    'buildings.building_status',
                    'buildings.building_name',
                    'buildings.house_number',
                    'towns.name as town_name',
                    'towns.id as town_id',
                    'lgas.id as lga_id',
                    'lgas.name as lga_name',
                    'wards.name as ward_name',
                    'wards.id as ward_id',
                    'building_purposes.name as purpose',
                    'building_completions.name as completion',
                    'building_ownerships.name as ownerships',
                    'building_occupancies.name as occupancy',
                    'building_types.name as types',
                )
                ->groupBy('buildings.id')
                ->orderBy('buildings.created_at', 'desc');

            if($request->per_page) {
                $buildings = $buildings->paginate((int)$request->per_page);
                $responseData = $buildings;
            } else {
                $buildings = $buildings->get();
                $responseData = [];
                $responseData['data'] = $buildings;
            }

        //   return count($buildings);

            $status = true;
            $responseMessage = count($buildings) > 0 ? 'Results found.' : 'No results found.';

        } catch(Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'buildingController#index'));

        return $res;
    }

public function getAllLinkedBuildingsByCorporateOrIndividual(Request $request){
    $responseData = null;
    $error = null;
    $status = false;
    $responseMessage = null;
    $user = User::find(auth()->id());
    try{
        $linkedBuildings = Building::where(['link_status'=>'linked'])
        ->leftJoin('asset_taxpayer','buildings.id','asset_taxpayer.building_id')
        ->leftJoin('towns', 'towns.id', 'buildings.town_id')
        ->leftJoin('wards', 'wards.id', 'buildings.ward_id')
        ->leftJoin('lgas', 'lgas.id', 'buildings.lga_id')
        ->leftJoin('corporates', 'corporates.id', 'asset_taxpayer.corporate_id')
        ->leftJoin('individuals', 'individuals.id', 'asset_taxpayer.individual_id')
        ->leftJoin('building_completions', 'building_completions.id', 'buildings.building_completion_id')
        ->leftJoin('building_ownerships', 'building_ownerships.id', 'buildings.building_ownership_id')
        ->leftJoin('building_types', 'building_types.id', 'buildings.building_type_id')
        ->leftJoin('building_occupancies', 'building_occupancies.id', 'buildings.building_occupancy_id')
        ->leftJoin('building_purposes', 'building_purposes.id', 'buildings.building_purpose_id');

        $linkedBuildings ->select(
         'buildings.id',
         'buildings.building_id',
         'buildings.link_status',
         'buildings.building_name',
         'buildings.house_number',
         'lgas.name as lga_name',
         'towns.name as town_name',
         'wards.name as ward_name',
         'building_purposes.name as purpose',
         'building_completions.name as completion',
         'building_ownerships.name as ownerships',
         'building_occupancies.name as occupancy'
     );

    if($user->actingForCorporate()) {
        $linkedBuildings->where('corporate_id','=',$user->corporate_id);
        } elseif($user->actingForIndividual()) {
            $linkedBuildings = $linkedBuildings->where('individual_id','=',$user->individual_id);

        } elseif($user->actingForRevenue()){
            if($request->corporate_id && $request->corporate_id !=''){
                $linkedBuildings->where('corporate_id','=',$request->corporate_id);
            }
            elseif($request->individual_id && $request->individual_id !=''){
                $linkedBuildings->where('individual_id','=',$request->individual_id);
            }
        }
        $linkedBuildingsCount = $linkedBuildings->count();
        if($linkedBuildingsCount < 0){
            $responseData = 'null';
            $responseMessage ='No record was found';
        }else{
            if($request->per_page) {
                $linkedBuildings = $linkedBuildings->paginate((int)$request->per_page);
                $responseData = $linkedBuildings;
            } else {
                $linkedBuildings = $linkedBuildings->get();
                $responseData = [];
                $responseData['data'] = $linkedBuildings;
            }
            $status = true;
            $responseMessage = 'OK';
        }
        } catch(Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'buildingController#getAllLinkedBuildingsByCorporateOrIndividual'));
        return $res;
}

public function store(StoreBuildingRequest $request){
    return response()->json($this->createOrUpdateBuilding($request));
}

 

public function show($building_id)
{
    $responseData = null;
    $error = null;
    $status = false;
    $responseMessage = null;
    $building = Building::where(['id'=>$building_id])->first();
    
    if(!$building){
        $responseMessage = "Building does not exist";
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
    write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'BuildingController#show'));
    return $res;
    }else{

        try {
                $building = Building::where(['id' => $building_id])
                ->with([
                    'town:id,name',
                    'ward:id,name',
                    'lga:id,name',
                    'buildingType:id,name',
                    'buildingCompletion:id,name',
                    'buildingPurpose:id,name',
                    'buildingOwnership:id,name',
                    'buildingOccupancy:id,name',
                ])->firstOrFail();
    
                $building->taxpayer_role = DB::table('asset_taxpayer')
                                    ->leftJoin('taxpayer_roles', 'taxpayer_roles.id', 'asset_taxpayer.taxpayer_role_id')
                                    ->where('building_id', $building_id)
                                    ->select('taxpayer_roles.id', 'taxpayer_roles.name')
                                    ->get();
                $status = true;
                $responseMessage = 'OK';
                $responseData = $building;
    
        } catch(Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
    
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'BuildingController#show'));
    
        return $res;
    }

    
}

public function linkAssetToCorporate(LinkBuildingRequest $request){
    $responseData = null;
    $error = null;
    $status = false;
    $responseMessage = null;
    $user = User::find(auth()->id());
    
    try{
        
    //link the requested building id to the respective corporate or individual
    $building_id = $request->building_id;
    
    $building = Building::where([
        'building_id'=>$building_id
    ])->first();

    $building->link_status = 'linked';
    $building->save();
    $assetTaxPayer = new AssetTaxpayer();
    $assetTaxPayer->taxpayer_role_id = $request->taxpayer_role_id;
    $assetTaxPayer->tax_office_id = $user->tax_office_id;
    $assetTaxPayer->application_id = $user->application_id;
    $assetTaxPayer->building_id = $building->id;
    $assetTaxPayer->corporate_id = $request->corporate_id && $request->corporate_id !=null? $request->corporate_id : null;
    $assetTaxPayer->individual_id = $request->individual_id && $request->individual_id !=null? $request->individual_id : null;
    $assetTaxPayer->save();
    
    $status = true;
    $responseMessage = 'building linked';
    $responseData = $assetTaxPayer;


    } catch(Throwable $e) {
        DB::rollBack();

        $responseMessage = 'Error has occured.';
        $error = LogUtils::errorLog($e);
    }

    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BuildingController#store'));
    return $res;
}

public function update(StoreBuildingRequest $request){
    $building = $request->building_id;
    if(!$request->building_id){
        $request->validate(['building_id'=>'required','exists:buildings,id','integer']);
    }
    return response()->json($this->createOrUpdateBuilding($request,$building));
}

/**
 * this is to create or update a building instance depending on the endpoint called
 */

public function createOrUpdateBuilding(StoreBuildingRequest $request, $building_id =null){
    $responseData = null;
    $error = null;
    $status = false;
    $responseMessage = null;
    $message = $building_id? "updated" :"created";
    DB::beginTransaction();
    try {
        $user = User::find(auth()->id());

        $validatedData = $request->validated();
        $validatedData['tax_office_id'] = $user->tax_office_id;
        if(in_array($request->corporate_id,$validatedData) || in_array($request->individual_id,$validatedData) || in_array($request->taxpayer_role_id,$validatedData)){
            unset($validatedData['corporate_id']);//dont try to insert with the building data
            unset($validatedData['individual_id']);//dont try to insert with the building data
            unset($validatedData['taxpayer_role_id']);//dont try to insert with the building data
        }

        if(!$building_id){//include the created app id and the building id
            $validatedData['created_by_app_id'] = auth()->user()->application_id;
            $validatedData['building_id'] = TokenGenerator::makebuildingId();
        }
// prevent duplication of data. check with building_name, house_number,street_name
        $existingBuilding =  Building::where([
            'building_name'=>$request->building_name,
            "house_number"=> $request->house_number,
            "street_name"=> $request->street_name,
            ])->first();
       
        if($existingBuilding && $building_id ==null ){
            //if the above conditions are met, it is not a new building
          $responseMessage = "A building with building name: $request->building_name, house number: $request->house_number, street name: $request->street_name, already exists";
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BuildingController#store'));
            return $res;
        }
        // if id is provided update the row or create a new row if no id
        $building= Building::updateOrCreate(
            ['id'=>$building_id],
            $validatedData
        );
        

        $assetTaxpayer = null;
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }
        if($user->actingForIndividual()) {
            $request->merge([
                'individual_id' => $user->individual_id
            ]);
        }
        if($request->corporate_id || $request->individual_id) {
            //update the building table when this condition is met
            Building::where(['building_id'=>$building->building_id])->update(['link_status'=>'linked']);
            
            if($building_id){
                $assetTaxpayer = AssetTaxpayer::where(['building_id'=>$building_id])->first();
            }else{

                $assetTaxpayer = new AssetTaxpayer();
            }

            if($user->actingForCorporate()){
                if($request->corporate_id && $request->corporate_id !='') {
                    $assetTaxpayer->corporate_id = $user->corporate_id;
                }
            }else if($user->actingForIndividual()){
                if($request->individual_id) {
                    $assetTaxpayer->individual_id = $user->individual_id;
                }
            }else if($user->actingForRevenue()){
                if($request->individual_id) {
                    $assetTaxpayer->individual_id = $request->individual_id;
                }elseif($request->corporate_id && $request->corporate_id !='') {
                    $assetTaxpayer->corporate_id = $request->corporate_id;
                }
            }
            // return 
            $assetTaxpayer->building_id = $building->id;
            $assetTaxpayer->taxpayer_role_id = $request->taxpayer_role_id;
            $assetTaxpayer->tax_office_id = $user->tax_office_id;
            $assetTaxpayer->application_id = $user->application_id;
            $assetTaxpayer->save();
        }
        
        DB::commit();

        $status = true;
        $responseMessage = "building $message";
        $responseData = $building;
        $responseData['assetTaxpayer'] = $assetTaxpayer;

    } catch(Throwable $e) {
        DB::rollBack();

        $responseMessage = 'Error has occured.';
        $error = LogUtils::errorLog($e);
    }
    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BuildingController#store'));
    return $res;
}

public function destroy($building_id){
    $responseData = null;
    $error = null;
    $status = false;
    $responseMessage = null;
    $user = User::find(auth()->id());
    $assetTaxPayer=null;
    $assetTaxPayer =  AssetTaxpayer::where(['building_id'=>$building_id])->first();
    
    try {
    if(!$assetTaxPayer){
        $responseData = "null";
        $responseMessage = "No record was found";
        $status = true;
    }else{
        $checkUserAuth = $this->checkUserAuthentication($user,$assetTaxPayer);
            if($checkUserAuth['error']!=false){
            $responseMessage= $checkUserAuth['responseMessage'];
            $responseData= $checkUserAuth['responseData'];
            }
            else{
            $building = Building::where(['id'=>$building_id])->first();
            return $building;
            $building->delete();
            $status = true;
            $responseMessage = 'OK';
            $responseData = $building;
        }
    }

} catch(Throwable $e) {
    $responseMessage = 'Error has occured.';
    $error = LogUtils::errorLog($e);
}

$res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'BuildingController#show'));
return $res;
}

public function checkUserAuthentication($user,$assetTaxPayer){
    $responseMessage='';
    $responseData = null;
    $error =false;
    $respone=[];
    
    $respone['error'] = $error;

    if(!$assetTaxPayer || $assetTaxPayer == null){
        return [
            "responseData"=> "null",
            'responseMessage' => "we can't find this asset",
            'error'=>true
        ];
    }else{
        if($user->actingForCorporate()  && $user->corporate_id != $assetTaxPayer->corporate_id) {
            $responseData = "null";
            $responseMessage = "This asstes is not under your corporate";
            $error=true;
            
        }
       else if($user->actingForIndividual() && $user->individual_id != $assetTaxPayer->individual_id) {
            $responseData = "null";
            $responseMessage = "This asstes does not belong to you";
            $error=true;
            
        } elseif($user->actingForRevenue() ) {
            $error=false;
        }
        
        $respone ['responseData']=$responseData;
        $respone['responseMessage']=$responseMessage;
        $respone['error']=$error;
        return $respone;
    }
  }
  public function linkedTaxpayers(GetBuildingRequest $request) {        

    $responseData = null;
    $error = null;
    $status = false;
    $responseMessage = '';

    $user = User::find(auth()->id());

    // for filtering queries
    $query = [
        // ['asset_taxpayer.tax_office_id', '=', $user->tax_office_id],
        ['asset_taxpayer.building_id', '=', $request->id],
    ];

    $buildingColsEquals = $request->validate([
       
    ]);

    $buildingColsLike = $request->validate([
        
    ]);

    $assetTaxpayerColEquals = [];

    // check if user can have access to the taxpayer data
    // @TODO do this with Policy or Gate ???
    if($user->actingForCorporate()) {
        $assetTaxpayerColEquals = [
            'asset_taxpayer.corporate_id' => $user->corporate_id,
        ];
    } elseif($user->actingForIndividual()) {
        $assetTaxpayerColEquals = [
            'asset_taxpayer.individual_id' => $user->individual_id,
        ];
    } elseif($user->actingForRevenue()) {
        $assetTaxpayerColEquals = [
            'asset_taxpayer.corporate_id' => $request->corporate_id,
            'asset_taxpayer.individual_id' => $request->individual_id,
        ];
    } else {
        throw new UnauthorizedException();
    }

    foreach($buildingColsEquals as $safeTableCol => $userInput) {
        if($userInput === null) continue;
        $query = array_merge($query, [
            ['buildings.' . $safeTableCol, '=', $userInput],
        ]);
    }

    foreach ($buildingColsLike as $safeTableCol => $userInput) {
        if($userInput === null) continue;
        $query = array_merge($query, [
            ['buildings.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
        ]);
    }

    foreach($assetTaxpayerColEquals as $safeTableCol => $userInput) {
        if($userInput === null) continue;
        $query = array_merge($query, [
            [$safeTableCol, '=', $userInput],
        ]);
    }

    try {
                
        $assets = DB::table('asset_taxpayer')
                ->leftJoin('corporates', 'corporates.id', 'asset_taxpayer.corporate_id')
                ->leftJoin('individuals', 'individuals.id', 'asset_taxpayer.individual_id')
                ->leftJoin('taxpayer_roles', 'taxpayer_roles.id', 'asset_taxpayer.taxpayer_role_id')
                ->where($query)
                ->select(
                    'asset_taxpayer.id',
                    
                    'corporates.id as corporate_id',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'corporates.company_name',

                    'individuals.id as individual_id',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    'individuals.first_name',
                    'individuals.surname',
                    
                    'taxpayer_roles.name as role_name',
                    'asset_taxpayer.created_at',

                    'taxpayer_roles.name',
                    
                )
                ->orderBy('asset_taxpayer.created_at', 'desc');
            if($user->actingForRevenue() && (!$user->hasRole("revenue_super_admin") && !$user->hasRole("executive_chairman"))){
                $assets = $assets->where(['asset_taxpayer.tax_office_id'=>$user->tax_office_id]);
            }
            if($request->per_page) {
                $assets = $assets->paginate((int)$request->per_page);
                $responseData = $this->setAssetDerivedCols($assets);
            } else {
                $assets = $assets->get();
                $responseData = [];
                $responseData['data'] = $this->setAssetDerivedCols($assets);
            }
        $responseMessage = 'Query ok';
        $status = true;
    } catch (Throwable $e) {
        $responseMessage = 'Error has occured.';
        $error = LogUtils::errorLog($e);
    }

    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessController#index'));

    return response()->json($res);
    }

    private function setAssetDerivedCols($taxpayers) {
        for($i = 0; $i < $taxpayers->count(); $i++) {
            if($taxpayers[$i]->corporate_id) {
                $taxpayers[$i]->taxpayer_id = $taxpayers[$i]->corporate_taxpayer_id;
                $taxpayers[$i]->taxpayer_name = $taxpayers[$i]->company_name;
                $taxpayers[$i]->taxpayer_type = 'Corporate';
                
            } elseif($taxpayers[$i]->individual_id) {
                $taxpayers[$i]->taxpayer_id = $taxpayers[$i]->individual_taxpayer_id;
                $taxpayers[$i]->taxpayer_name = $taxpayers[$i]->first_name ." " . " ". $taxpayers[$i]->surname;
                $taxpayers[$i]->taxpayer_type = 'Individual';
            }
        }

        return $taxpayers;
    }
}

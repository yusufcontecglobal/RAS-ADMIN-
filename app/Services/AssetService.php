<?php

namespace App\Services;

use App\Http\Requests\LinkAssetRequest;
use App\Models\AssetTaxpayer;
use App\Models\AssetType;
use App\Models\Building;
use App\Models\Business;
use App\Models\Corporate;
use App\Models\Individual;
use App\Models\Land;
use App\Models\TaxpayerRole;
use App\Models\TaxpayerType;
use App\Models\Vehicle;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class AssetService {

    public static function userAndCorporateBelongToSameTaxOffice(int $corporateId): bool {
        $user = User::find(auth()->id());
        if(!$user || !$corporateId) { return false; }

        $corporate = Corporate::find($corporateId);

        return $corporate && $corporate->tax_office_id === $user->tax_office_id;
    }

    public static function assetLinkIfUserCanAccessBusiness(?int $businessId): ?AssetTaxpayer {

        if(!$businessId) { return null; }

        $user = User::find(auth()->id());

        if(!$user) { return null; }
        $assetTaxpayer = AssetTaxpayer::where(['business_id'=>$businessId]);
        if(!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')){
           $assetTaxpayer->where(['tax_office_id' => $user->tax_office_id]);
        }
        // return AssetTaxpayer::where([
        //     'business_id' => $businessId,
        //     'tax_office_id' => $user->tax_office_id
        // ])->first();
        return $assetTaxpayer->first();
    }

    public static function assetLinkFoundForBusiness(?int $businessId): ?AssetTaxpayer {

        if(!$businessId) { return null; }

        $user = User::find(auth()->id());
        if(!$user) { return null; }

        return AssetTaxpayer::where([
            'business_id' => $businessId,
        ])->first();
    }
    
    public static function assetLinkIfUserCanAccessLand(?int $landId): ?AssetTaxpayer {

        if(!$landId) { return null; }

        $user = User::find(auth()->id());
        if(!$user) { return null; }

        $assetTaxpayer = AssetTaxpayer::where(['land_id'=>$landId]);
        if(!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')){
           $assetTaxpayer->where(['tax_office_id' => $user->tax_office_id]);
        }
        return $assetTaxpayer->first();
    }

    public static function assetLinkFoundForLand(?int $businessId): ?AssetTaxpayer {

        if(!$businessId) { return null; }

        $user = User::find(auth()->id());
        if(!$user) { return null; }

        return AssetTaxpayer::where([
            'land_id' => $businessId,
        ])->first();
    }
    
    public static function assetLinkIfUserCanAccessBuilding(?int $buildingId): ?AssetTaxpayer {

        if(!$buildingId) { return null; }

        $user = User::find(auth()->id());
        if(!$user) { return null; }
        $assetTaxpayer = AssetTaxpayer::where(['building_id'=>$buildingId]);
        if(!$user->hasRole('revenue_super_admin')  && !$user->hasRole('executive_chairman')){
           $assetTaxpayer->where(['tax_office_id' => $user->tax_office_id]);
        }
        return $assetTaxpayer->first();
    }
    
    public static function assetLinkFoundForBuilding(?int $buildingId): ?AssetTaxpayer {

        if(!$buildingId) { return null; }

        $user = User::find(auth()->id());
        if(!$user) { return null; }

        return AssetTaxpayer::where([
            'building_id' => $buildingId,
        ])->first();
    }

    public static function userAndBusinessBelongToSameTaxOffice(?int $businessId): bool {

        if(!$businessId) { return false; }

        $user = User::find(auth()->id());
        if(!$user || !$businessId) { return false; }

        return AssetTaxpayer::where([
            'business_id' => $businessId,
            'tax_office_id' => $user->tax_office_id
        ])->count() > 0;
    }

    public static function userAndLandBelongToSameTaxOffice(?int $landId): bool {

        if(!$landId) { return false; }
        
        $user = User::find(auth()->id());
        if(!$user || !$landId) { return false; }
        
        return !!AssetTaxpayer::where([
            'land_id' => $landId,
            'tax_office_id' => $user->tax_office_id
        ])->count();
    }

    public static function linkingAlreadyExists($validatedData): bool {
        
        // check if linking already exist
        $assetIdCols = [
            'corporate_id',
            'individual_id',
            'business_id', 
            'land_id',
            'building_id',
            // 'vahicle_id',
        ];
        $existsRules = [
            ['taxpayer_role_id', '=', $validatedData['taxpayer_role_id']],
        ];
        foreach($assetIdCols as $key => $col) {
            if(array_key_exists($col, $validatedData)) {
                $existsRules[] =  [$col, '=', $validatedData[$col]];
            }
        }

        return AssetTaxpayer::where($existsRules)->count() > 0;
    }

    public function taxpayerTypes() {

        return TaxpayerType::select('id', 'name')
            ->orderBy('name', 'asc')
            ->get();
    }

    public function assetTypes() {

        return AssetType::select('id', 'name')
            ->orderBy('name', 'asc')
            ->get();
    }

    public static function updateLinkStatusColumnWhenAssetsAreLinked(LinkAssetRequest $request, $unlinking =false){
       if($unlinking){//the user wants to unlink
        
        if($request->business_id !=null){
            Business::where(['id'=>$request->business_id])->update(['link_status'=>'unlinked']);
         }elseif($request->building_id !=null){
            Building::where(['id'=>$request->building_id])->update(['link_status'=>'unlinked']);
            
         }elseif($request->land_id !=null){
            Land::where(['id'=>$request->land_id])->update(['link_status'=>'unlinked']);
            
         }elseif($request->vehicle_id !=null){
            Vehicle::where(['id'=>$request->vehicle_id])->update(['link_status'=>'unlinked']);
 
        }
       }else{

           if($request->business_id !=null){
               Business::where(['id'=>$request->business_id])->update(['link_status'=>'linked']);
            }elseif($request->building_id !=null){
               Building::where(['id'=>$request->building_id])->update(['link_status'=>'linked']);
               
            }elseif($request->land_id !=null){
               Land::where(['id'=>$request->land_id])->update(['link_status'=>'linked']);
               
            }elseif($request->vehicle_id !=null){
               Vehicle::where(['id'=>$request->vehicle_id])->update(['link_status'=>'linked']);
    
           }
       }
    }
  public function getAllIndividualsThatAreLinkedToAssest(Request $request)
  {
      $status=false;
      $responseData= null;
      $responseMessage='';
      $linkedIndividual =null;
      $error = null;
      $query =[];
      $query[] = ['asset_taxpayer.individual_id','>',0];
      $individualColEquals = $request->validate([
        'nin' => 'nullable|string', 
        'bvn' => 'nullable|string', 
        'tin' => 'nullable|string', 
        'surname' => 'nullable|string', 
        'first_name' => 'nullable|string', 
        'taxpayer_id' => 'nullable|string', 
        'id' => 'nullable|integer', 
    ]);
      try{
        foreach ($individualColEquals as $safeTableCol => $userInput) {
            if ($userInput === null) continue;
            $query = array_merge($query, [
                ['individuals.' . $safeTableCol, '=', $userInput]
            ]);
        }
        $taxpayerType = TaxpayerType::where(['name'=>TaxpayerType::INDIVIDUAL])->first(['id']);
        $mainBusinessOwner =TaxpayerRole::where([
            'name' => TaxpayerRole::INDIVIDUALBUSINESSOWNER,
            "taxpayer_type_id" => $taxpayerType->id
            ])->first();
        $branchBusinessOwner =TaxpayerRole::where([
            'name' => TaxpayerRole::INDIVIDUALBRANCHBUSINESSOWNER,
            "taxpayer_type_id" => $taxpayerType->id
            ])->first();
        $landOrBuildingOwner =TaxpayerRole::where([
            'name' => TaxpayerRole::INDIVIDUALLANDORBUILDINGOWNER,
            "taxpayer_type_id" => $taxpayerType->id
            ])->first();
       $linkedIndividual = DB::table('asset_taxpayer')
       ->leftJoin('individuals','individuals.id','=','asset_taxpayer.individual_id')
       ->where($query)
       ->where(function($query) use ($mainBusinessOwner,$branchBusinessOwner,$landOrBuildingOwner){
           $query->where('asset_taxpayer.taxpayer_role_id','=',$mainBusinessOwner->id)
           ->orWhere('asset_taxpayer.taxpayer_role_id','=',$landOrBuildingOwner->id)
           ->orWhere('asset_taxpayer.taxpayer_role_id','=',$branchBusinessOwner->id);
       })
       ->select(
        "individuals.id",
        "individuals.tax_office_id",
        "individuals.title",
        "individuals.first_name",
        "individuals.surname",
        "individuals.email",
        "taxpayer_id",
        "individuals.tin",
        "individuals.phone",
        "individuals.home_address",
        "individuals.bvn",
        "individuals.nin",
        "individuals.zip_code",
        'individuals.lga_code'
       )
       ->groupBy('asset_taxpayer.individual_id')->orderBy('individuals.created_at','DESC');
    
       if($request->per_page){
           $request->validate(['per_page'=>"nullable|integer"]);
           $responseData = $linkedIndividual->paginate((int)$request->per_page);
       }else{
           $responseData = $linkedIndividual->get();
       }
       if($responseData){
           $responseMessage = "Individual records fetched";
           $status = true;
       }else{
           $responseMessage = "No record was found";
        }
    } catch (Throwable $e) {
        $responseMessage = 'Error has occured.';
        $error = LogUtils::errorLog($e);
    }

    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'AssetController@getAllIndividualsThatAreLinkedToAssest'));
    return response()->json($res);
  }

  public function getDetailsOfIndividualsThatAreLinkedToAssets(Request $request)
  {
        $status=false;
        $responseData= null;
        $responseMessage='';
        $error = null;
        $linkedIndividualDetails=null;
        $linkedIndividualEmployeeDetails= null;
        $sumOfData =null;
        $request->validate(
            [
                'taxpayer_id'=>['required', 'string','exists:individuals,taxpayer_id'],
                'year' => 'required|digits:4|integer|min:1900|max:'.(date('Y')+1),
            ]
            );
        try{
          $linkedIndividualDetails = Individual::where(['taxpayer_id'=>$request->taxpayer_id])->first(
           [ "id",
            "title",
            "first_name",
            "surname",
            "email",
            "taxpayer_id",
            "tin",
            "phone",
           ]
          );
          if($linkedIndividualDetails){
              $linkedIndividualEmployeeDetails = DB::table('annual_return_schedule_records')
              ->leftJoin('annual_return_schedules','annual_return_schedules.id','=','annual_return_schedule_records.annual_return_schedule_id')
              ->where(
                  [
                      'annual_return_schedule_records.taxpayer_id' => $request->taxpayer_id,
                      'annual_return_schedule_records.year' => $request->year
                  ]
                  )->get(['pension','nhis','nhf','total_income','life_assurance','expected_annual_tax']);
          }

        $pension = 0;
        $lifeAssurance = 0;
        $nhf =0;
        $nhis =0;
        $totalIncome =0;
        $monthlyTax =0;
          if(count($linkedIndividualEmployeeDetails) > 0){
              foreach($linkedIndividualEmployeeDetails as $employee){
                $pension += $employee->pension;
                $nhf += $employee->nhf;
                $lifeAssurance += $employee->life_assurance;
                $nhis += $employee->nhis;
                $totalIncome += $employee->total_income;
                $monthlyTax += $employee->expected_annual_tax;
                $sumOfData['pension'] = $pension;
                $sumOfData['nhf'] = $nhf;
                $sumOfData['nhis'] = $nhis;
                $sumOfData['total_income'] = $totalIncome;
                $sumOfData['life_assurance'] = $lifeAssurance;
                $sumOfData['paye_tax_paid'] = $monthlyTax;
              }
          } 
          $linkedIndividualDetails->PAYEInformation = $sumOfData;
          if($linkedIndividualDetails){
              $responseMessage = "Individual records found";
          }
          $responseData = $linkedIndividualDetails;
          $status = true;
          
        }catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
    
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'AssetController@getAllIndividualsThatAreLinkedToAssest'));
        return response()->json($res);
  }


  public function getTaxpayerRolesSpecificToassetAndTaxpayer(Request $request){
    $status=false;
    $responseData= null;
    $responseMessage='';
    $error = null;
    $request->validate([
        'asset_type_id' => ['required','integer','exists:asset_types,id']
    ]);
    $taxpayerRoles =null;

    try{
        $user = User::find(auth()->id());
        $taxpayerType = null;
        if($user->actingForCorporate()){
            $taxpayerType = TaxpayerType::where(['name' => TaxpayerType::CORPORATE])->first();
         }elseif($user->actingForIndividual()){
            $taxpayerType = TaxpayerType::where(['name' => TaxpayerType::INDIVIDUAL])->first();
        }
        $taxpayerRoles = TaxpayerRole::where(['taxpayer_type_id'=> $taxpayerType->id,'asset_type_id'=>$request->asset_type_id])->get();
        if($taxpayerRoles){
            $status = true;
            $responseMessage = "Data found";
        }else $responseMessage = "Data not found";

        $responseData = $taxpayerRoles;

    }catch (Throwable $e) {
        $responseMessage = 'Error has occured.';
        $error = LogUtils::errorLog($e);
    }

    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'AssetController@getTaxpayerRolesSpecificToassetAndTaxpayer'));
    return response()->json($res);
 } 
}
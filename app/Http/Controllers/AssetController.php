<?php

namespace App\Http\Controllers;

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
use App\Services\AppHttpUtils;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\Services\CacheUtils;
use App\Services\DbUtils;
use App\Services\LogUtils;
use App\Services\TimelineService;
use App\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\UnauthorizedException;
use Throwable;

class AssetController extends Controller
{
    private AssetService $assetService;

    public function __construct()
    {
        $this->assetService = new AssetService();
    }

    public function index(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        
        // for filtering queries
        if (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
            
            $query = [['asset_taxpayer.tax_office_id', '=', $user->tax_office_id],];
        }else{
            $query = [];

        }

        $businessColsEquals = $request->validate([
            
        ]);

        $businessColsLike = $request->validate([
            
        ]);

        $assetTaxpayerColsEquals = $request->validate([
            'corporate_id' => 'nullable|integer',
            'individual_id' => 'nullable|integer',
        ]);

        $otherColEquals = [];

        // check if user can have access to the taxpayer data
        // @TODO do this with Policy or Gate ???
        if($user->actingForCorporate()) {
            $otherColEquals = [
                'asset_taxpayer.corporate_id' => $user->corporate_id,
            ];
        } elseif($user->actingForIndividual()) {
            $otherColEquals = [
                'asset_taxpayer.individual_id' => $user->individual_id,
            ];
        } elseif($user->actingForRevenue()) {
            
        } else {
            throw new UnauthorizedException();
        }

        foreach($businessColsEquals as $safeTableCol => $userInput) {
            if($userInput === null) continue;
            $query = array_merge($query, [
                ['businesses.' . $safeTableCol, '=', $userInput],
            ]);
        }

        foreach ($businessColsLike as $safeTableCol => $userInput) {
            if($userInput === null) continue;
            $query = array_merge($query, [
                ['businesses.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
            ]);
        }

        foreach($assetTaxpayerColsEquals as $safeTableCol => $userInput) {
            if($userInput === null) continue;
            $query = array_merge($query, [
                ['asset_taxpayer.' . $safeTableCol, '=', $userInput],
            ]);
        }

        foreach($otherColEquals as $safeTableCol => $userInput) {
            if($userInput === null) continue;
            $query = array_merge($query, [
                [$safeTableCol, '=', $userInput],
            ]);
        }

        try {

            $assets = DB::table('asset_taxpayer')
                    ->leftJoin('businesses', 'businesses.id', 'asset_taxpayer.business_id')
                    ->leftJoin('lands', 'lands.id', 'asset_taxpayer.land_id')
                    ->leftJoin('buildings', 'buildings.id', 'asset_taxpayer.building_id')
                    ->leftJoin('taxpayer_roles', 'taxpayer_roles.id', 'asset_taxpayer.taxpayer_role_id')
                    ->leftJoin('asset_types', 'asset_types.id', 'taxpayer_roles.asset_type_id')
                    ->where($query)
                    ->where(function($q) {
                        $q->where([['businesses.id', '>', 0]])
                          ->orWhere([['lands.id', '>', 0]])
                          ->orWhere([['buildings.id', '>', 0]]);
                    })
                    ->select(
                        'asset_taxpayer.taxpayer_role_id',
                        'asset_types.name as asset_type_name',
                        'taxpayer_roles.name as role_name',

                        // 'businesses.business_name',
                        // 'businesses.business_id',
                        'businesses.id as business_primary_id',

                        // 'lands.land_name',
                        // 'lands.land_id',
                        'lands.id as land_primary_id',

                        // 'buildings.building_name',
                        // 'buildings.building_id',
                        'buildings.id as building_primary_id',

                        DB::raw('(CASE WHEN businesses.id > 0 THEN businesses.business_id WHEN lands.id > 0 THEN lands.land_id WHEN buildings.id > 0 THEN buildings.building_id END) as asset_id'),

                        DB::raw('(CASE WHEN businesses.id > 0 THEN businesses.business_name WHEN lands.id > 0 THEN lands.land_name WHEN buildings.id > 0 THEN buildings.building_name END) as asset_name'),

                        'asset_taxpayer.id',
                        'asset_taxpayer.created_at'
                    )
                    ->groupBy('asset_taxpayer.id')
                    ->orderBy('asset_taxpayer.created_at', 'desc');

            if($request->per_page) {
                $assets = $assets->paginate((int)$request->per_page);
                $responseData = $assets;
            } else {
                $assets = $assets->get();
                $responseData = [];
                $responseData['data'] = $assets;
            }

            $responseMessage = 'Query ok';
            $status = true;

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'AssetController#index'));

        return response()->json($res);
    }

    /**
     * get counts of assets based on asset types
     */
    public function assetShares(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = $request->user();

        if(!$user->hasRole('revenue_super_admin')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
            ]);
        }

        if($user->actingForIndividual()) {
            $request->merge([
                'individual_id' => $user->individual_id,
            ]);
        }

        $request->validate([
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
        ]);

        $assetCommonColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer',
        ]);

        // $assetTaxpayerColEquals = $request->validate([
        //     'corporate_id' => 'nullable|integer',
        //     'individual_id' => 'nullable|integer',
        // ]);

        try {

            $query = [];

            foreach($assetCommonColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    [$safeTableCol, '=', $userInput],
                ]);
            }

            // foreach($assetTaxpayerColEquals as $safeTableCol => $userInput) {
            //     if($userInput === null) continue;
            //     $query = array_merge($query, [
            //         ['asset_taxpayer.' . $safeTableCol, '=', $userInput],
            //     ]);
            // }

            if ($request->date_start && $request->date_end) {
                $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start)->startOfDay();
                $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end)->endOfDay();
                $query = array_merge($query, [
                    ['created_at', '>=', $dateStart],
                    ['created_at', '<=', $dateEnd],
                ]);
            }
            
            $businesses = Business::where($query)->count();
            $lands = Land::where($query)->count();
            $buildings = Building::where($query)->count();
            // $vehicles = Vehicle::where($query)->count();

            $total = $businesses + $lands + $buildings;

            $shares = [
                'businesses' => $businesses,
                'lands' => $lands,
                'buildings' => $buildings,
                // 'vehicles' => $vehicles,
                'total' => $total,
            ];

            $responseData = $shares;
            $responseMessage = 'Query OK';
            $status = true;
            
        }  catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'AssetController#assetShares'));

        return response()->json($res);
    }

    public function assetTaxpayerRelations(Request $request) {
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'taxpayer_type_id' => 'nullable|integer|exists:taxpayer_types,id',
            'taxpayer_type' => 'nullable|string|exists:taxpayer_types,name',
            'asset_type_id' => 'nullable|integer|exists:asset_types,id',
            'asset_type' => 'nullable|string|exists:asset_types,name',
        ]);

        $query = [];
        if($request->taxpayer_type_id) {
            $query = array_merge($query, [
                ['taxpayer_type_id', '=', $request->taxpayer_type_id],
            ]);
        }
        if($request->taxpayer_type) {
            $query = array_merge($query, [
                ['taxpayer_type_id', '=', TaxpayerType::where('name', $request->taxpayer_type)->first()->id],
            ]);
        }
        if($request->asset_type_id) {
            $query = array_merge($query, [
                ['asset_type_id', '=', $request->asset_type_id],
            ]);
        }
        if($request->asset_type) {
            $query = array_merge($query, [
                ['asset_type_id', '=', AssetType::where('name', $request->asset_type)->first()->id],
            ]);
        }

        try {
            // $responseData = TaxpayerRole::where($query)->orderBy('name', 'asc')->get();
            $responseData = DB::table('taxpayer_roles')->where($query)->orderBy('name', 'asc')
            ->leftJoin('taxpayer_types','taxpayer_types.id','taxpayer_roles.taxpayer_type_id')
            ->select('taxpayer_roles.*','taxpayer_types.name as taxpayer_type')->get();
            $responseMessage = 'Query ok';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'AssetController#assetTaxpayerRelations'));

        return response()->json($res);
    }

    public function linkAssetToTaxpayer(LinkAssetRequest $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        try {

            $validatedData = $request->validated();

            $headquatersTaxpayerRole = TaxpayerRole::where('assigned_id', TaxpayerRole::CORPORATE_BUSINESS_HEADQUARTERS_ASSIGNED_ID)->first();
            $preventDuplicateLinkingMessage = self::preventDuplicateLinking($request);
            

            if($request->corporate_id && $request->individual_id) {
                $responseMessage = 'You may specify only one of corporate ID or Individual ID';
            }
           elseif($preventDuplicateLinkingMessage){
               $responseMessage = $preventDuplicateLinkingMessage;
           }
            elseif($request->corporate_id && 
                    $request->business_id && 
                    $headquatersTaxpayerRole->id == $request->taxpayer_role_id && 
                    AssetTaxpayer::where([
                // business can be linked to only one corporate taxpayer
                ['corporate_id', '>', 0,],
                ['business_id', '=', $request->business_id],
                ['taxpayer_role_id', '=', $headquatersTaxpayerRole->id]
            ])->count() > 0) {
                $responseMessage = 'This selected business is already linked to a Corporate as ' . $headquatersTaxpayerRole->name. ' . Multiple '.$headquatersTaxpayerRole->name.' are not allowed.';
            } elseif(AssetService::linkingAlreadyExists($validatedData)) {
                $responseMessage = 'This asset is already linked with taxpayer.';
            } 
             elseif($request->corporate_id && $request->vehicle_id && AssetTaxpayer::where([
                // Vehicle can be linked to only one corporate taxpayer
                ['corporate_id', '>', 0,],
                ['vehicle_id', '=', $request->vehicle_id]
            ])->count() > 0){
                $responseMessage = 'This selected business is already linked to a Corporate.';
            } else {
                $assetTaxpayer = new AssetTaxpayer($validatedData);
                $assetTaxpayer->tax_office_id = $user->tax_office_id;
                $assetTaxpayer->application_id = $user->application_id;
                $assetTaxpayer->save();
                //update the respective assets table
                AssetService::updateLinkStatusColumnWhenAssetsAreLinked($request);
                $responseData = $assetTaxpayer;
                $responseMessage = 'Asset linked successfully.';
                $status = true;
            }
            TimelineService::createTimeLineActivities("Link Asset to Taxpayer");
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'AssetController#linkToTaxpayer'));

        return response()->json($res);
    }

    public function taxpayerTypes(Request $request) {

        $responseData = $this->assetService->taxpayerTypes();

        $res = AppHttpUtils::responseStructure('Taxpayer types retrieved.', true, $responseData);
        write_log(LogUtils::getLogData($request, $res, 'AssetController#taxpayerTypes'));

        return response()->json($res);
    }

    public function assetTypes(Request $request) {

        $responseData = $this->assetService->assetTypes();

        $res = AppHttpUtils::responseStructure('Asset types retrieved.', true, $responseData);
        write_log(LogUtils::getLogData($request, $res, 'AssetController#assetTypes'));

        return response()->json($res);
    }

    public function unlinkAsset(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $cols = $request->validate([
            'business_id' => 'nullable|required_without_all:land_id,building_id,vehicle_id|exists:businesses,id',
            'land_id' => 'nullable|required_without_all:business_id,building_id,vehicle_id|exists:lands,id',
            'building_id' => 'nullable|required_without_all:land_id,business_id,vehicle_id|exists:buildings,id',
            'vehicle_id' => 'nullable|required_without_all:land_id,building_id,business_id|exists:vehicles,id',

            'corporate_id' => 'nullable|required_without_all:individual_id|exists:corporates,id',
            'individual_id' => 'nullable|required_without_all:corporate_id|exists:individuals,id',
        ]);

        try {

            $user = User::find(auth()->id());
            $query =[['tax_office_id', '=', $user->tax_office_id]];
            if($user->actingForCorporate()) {
                $query = array_merge($query, [['corporate_id', '=', $user->corporate_id]]);
            } elseif($user->actingForIndividual()) {
                $query = array_merge($query, [['individual_id', '=', $user->individual_id]]);
            } elseif(!$user->actingForRevenue() && !$user->actingForCorporate() && !$user->actingForIndividual()) {
                throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
            }

            foreach($cols as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    [$safeTableCol, '=', $userInput],
                ]);
            }
           
            $assetTaxpayer = AssetTaxpayer::where($query)->first();
           
            if($assetTaxpayer) {
                // the unlinking done for this specific taxpayer! Don't just delete the 
                // linking unless there are no other taxpayer linked to the asset

                if($request->corporate_id && ($user->actingForCorporate() || $user->actingForRevenue())) {
                    $assetTaxpayer->corporate_id = null; 
                } elseif($request->individual_id && ($user->actingForIndividual() || $user->actingForRevenue())) {
                    $assetTaxpayer->individual_id = null;
                }

                if($assetTaxpayer->corporate_id === null && $assetTaxpayer->individual_id === null) {
                    // delete record if no taxpayer is linked to it
                    $assetTaxpayer->delete();
                } else {
                    $assetTaxpayer->save();
                }

                AssetService::updateLinkStatusColumnWhenAssetsAreLinked(new LinkAssetRequest(),true);
                $responseMessage = 'Unlinking done.';
                $status = true;
            } else {
                $responseMessage = 'It seems we can find such asset that the taxpayer is linked to or you dont have the right permissions to inlink the asset.';
            if($request->corporate_id && $request->individual_id) {
                $responseMessage = 'You may specify only one of corporate ID or Individual ID';
            } else {
                $user = User::find(auth()->id());
                $query =[['tax_office_id', '=', $user->tax_office_id]];
                if($user->actingForCorporate()) {
                    $query = array_merge($query, [['corporate_id', '=', $user->corporate_id]]);
                } elseif($user->actingForIndividual()) {
                    $query = array_merge($query, [['individual_id', '=', $user->individual_id]]);
                } elseif(!$user->actingForRevenue() && !$user->actingForCorporate() && !$user->actingForIndividual()) {
                    throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
                }

                foreach($cols as $safeTableCol => $userInput) {
                    if($userInput === null) continue;
                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput],
                    ]);
                }
                
                $assetTaxpayer = AssetTaxpayer::where($query)->first();

                if($assetTaxpayer) {
                    // the unlinking done for this specific taxpayer! Don't just delete the 
                    // linking unless there are no other taxpayer linked to the asset

                    if($request->corporate_id && ($user->actingForCorporate() || $user->actingForRevenue())) {
                        $assetTaxpayer->corporate_id = null; 
                    } elseif($request->individual_id && ($user->actingForIndividual() || $user->actingForRevenue())) {
                        $assetTaxpayer->individual_id = null;
                    }

                    $assetTaxpayer->save();

                    $responseData = $assetTaxpayer;
                    $responseMessage = 'Unlinking done.';
                    $status = true;
                } else {
                    $responseMessage = "It seems we can't find such asset that the taxpayer is linked to or you don't have the right permissions to inlink the asset.";
                }
            }
            } 
            TimelineService::createTimeLineActivities("Unlink Assets From Asset Tax Payer Table");
        }  catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'AssetController#unlinkAsset'));

        return response()->json($res);

    }

    public function deactivateTaxpayer(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'corporate_id' => 'nullable|integer|required_without:individual_id|exists:corporates,id',
            'individual_id' => 'nullable|integer|required_without:corporate_id|exists:individuals,id',

            'active_status' => ['required', 'string', Rule::in(AssetTaxpayer::ASSET_ACTIVE_STATUSES)],
        ]);

        $taxpayer = null;
        $assetLinkingCount = null;

        if($request->corporate_id) {
            $taxpayer = Corporate::find($request->corporate_id);
            $assetLinkingCount = AssetTaxpayer::where(
                'corporate_id', 
                $request->corporate_id)
            ->count();

        } elseif($request->individual_id) {
            $taxpayer = Individual::find($request->individual_id);
            $assetLinkingCount = AssetTaxpayer::where(
                'individual_id', 
                $request->individual_id)
            ->count();
        }

        $this->authorize('view', $taxpayer);

        if($request->active_status === AssetTaxpayer::TAXPAYER_INACTIVE && $assetLinkingCount > 0) {
            $responseMessage = 'This taxpayer is linked to ' . $assetLinkingCount . '. A taxpayer linked to assets can not be deactivated.';
        } /*elseif($request->active_status === AssetTaxpayer::TAXPAYER_ACTIVE && $assetLinkingCount <= 0) {
            $responseMessage = 'This taxpayer is NOT linked to assets. A taxpayer NOT linked to assets can not be activated.';
        }*/ elseif(($request->active_status == AssetTaxpayer::TAXPAYER_ACTIVE && $taxpayer->active_status == AssetTaxpayer::TAXPAYER_ACTIVE) || ($request->active_status == AssetTaxpayer::TAXPAYER_INACTIVE && $taxpayer->active_status == AssetTaxpayer::TAXPAYER_INACTIVE)) {
            $responseMessage = 'Taxpayer already ' . $taxpayer->active_status;
        } else {
            $taxpayer->active_status = $request->active_status;
            $taxpayer->save();

            $responseData = $taxpayer;
            $status = true;
            $responseMessage = 'Taxpayer status set to ' . $request->active_status;
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WalletController#show'));

        return response()->json($res);
    }
/** This is a helper method to check for active taxpayer when performing tax related action 
**@return $boolan
*/

public function getDeactivatedTaxpayer(Request $request){
    $responseData = null;
    $error = null;
    $status = false;
    $responseMessage = 'No record found .';
    $request->validate([
        'taxpayer_type' =>['required', Rule::in(self::taxPayerType())]
    ]);

    $taxpayerType = $request->taxpayer_type;
    $user = User::find(auth()->id());
    
    if(!$user->actingForRevenue()){
        $responseMessage = "You can't access this resources"; 
    }
    try{
        
        if($taxpayerType=='corporate'){
            $deactivatedTaxPayer = Corporate::where(['active_status'=>'inactive'])->get();
        }else{

            $deactivatedTaxPayer = Individual::where(['active_status'=>'inactive'])->get();
        }
        if(!$deactivatedTaxPayer){
            $responseData = $deactivatedTaxPayer;
            $responseMessage = 'Deactivated records retrieved.';
        }
        $status = true;

    }catch(Throwable $ex){
        $responseMessage = 'Error has occured.';
        $error = LogUtils::errorLog($ex);
    }
     $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Deactvated  taxpayers'));

    return response()->json($res);
}

    public static function preventDuplicateLinking(Request $request){
        $businessInformationForLinkingToCorporate = null;
        $businessInformationForLinkingToIndividual = null;
        $landInformationForLinkingToCorporate =null;
        $landInformationForLinkingToIndividual =  null;
        $buildingInformationForLinkingToCorporate = null;
        $buildingInformationForLinkingToIndividual = null;
        $landIsLinkedAsOwnerCount = 0;
        $buildingIsLinkedAsOwnerCount = 0;
        $responseMessage = '';
        $ownerTaxpayerRole = TaxpayerRole::where(['name'=>TaxpayerRole::OWNER])->first();
        $businessInformationForLinkingToCorporate = AssetTaxpayer::where(
            ['corporate_id'=>$request->corporate_id, 'business_id'=>$request->business_id]
          )->first();

          $landIsLinkedAsOwnerCount = AssetTaxpayer::where(['land_id'=>$request->land_id, 'taxpayer_role_id'=>$ownerTaxpayerRole->id])->count();
          $buildingIsLinkedAsOwnerCount = AssetTaxpayer::where(['building_id'=>$request->building_id, 'taxpayer_role_id'=>$ownerTaxpayerRole->id])->count();
          
          $businessInformationForLinkingToIndividual = AssetTaxpayer::where(
            'individual_id','=',$request->individual_id)->where(['business_id'=>$request->business_id]
          )->first();
          $landInformationForLinkingToCorporate = AssetTaxpayer::where(
            ['corporate_id'=>$request->corporate_id, 'land_id'=>$request->land_id]
          )->first();

          $landInformationForLinkingToIndividual = AssetTaxpayer::where(
            ['individual_id'=>$request->individual_id, 'land_id'=>$request->land_id]
          )->first();
          $buildingInformationForLinkingToIndividual = AssetTaxpayer::where(
            ['individual_id'=>$request->individual_id, 'building_id'=>$request->building_id]
          )->first();
          $buildingInformationForLinkingToCorporate = AssetTaxpayer::where(
            ['corporate_id'=>$request->corporate_id, 'building_id'=>$request->building_id]
          )->first();
        if($request->has('business_id') && $request->individual_id && $businessInformationForLinkingToIndividual !=null){
            $responseMessage = "The selected individual taxpayer is already linked to this  business";
        }
        elseif($request->has('business_id') && $request->corporate_id && $businessInformationForLinkingToCorporate !=null ){
                $responseMessage = "The selected corporate taxpayer is already linked to this  business";
        }
        elseif($request->has('building_id') && $request->corporate_id && $buildingInformationForLinkingToCorporate !=null){
            $responseMessage = "The selected corporate taxpayer is already linked to this building";
        }
        elseif($request->has('building_id') && $request->individual_id && $buildingInformationForLinkingToIndividual !=null){
            $responseMessage = "The selected individual taxpayer is already linked to this building";
        }
        elseif($request->has('land_id') && $request->individual_id && $landInformationForLinkingToIndividual !=null){
            $responseMessage = "The selected individual taxpayer is already linked to this land";
        }
        elseif($request->has('land_id') && $request->corporate_id && $landInformationForLinkingToCorporate !=null){
            $responseMessage = "The selected corporate taxpayer is already linked to this land";
        }
        elseif($request->has('land_id') && $landIsLinkedAsOwnerCount >0 && $request->taxpayer_role_id==$ownerTaxpayerRole->id){
            $responseMessage = "The selected land  already linked to a taxpayer as owner";
        }
        elseif($request->has('building_id') && $buildingIsLinkedAsOwnerCount >0 && $request->taxpayer_role_id == $ownerTaxpayerRole->id){
            $responseMessage = "The selected building is already linked to a taxpayer as owner";
        }
        return $responseMessage;
    }

public static function taxPayerType(){
    return[
        'corporate','individual'
    ];
}

    public function getAllIndividualsThatAreLinkedToAssest(Request $request)
    {
    return $this->assetService->getAllIndividualsThatAreLinkedToAssest($request);
    }
   public function getDetailsOfIndividualsThatAreLinkedToAssets(Request $request)
   {
       return $this->assetService->getDetailsOfIndividualsThatAreLinkedToAssets($request);
   }
  
   public function getTaxpayerRolesSpecificToassetAndTaxpayer(Request $request){
       return $this->assetService->getTaxpayerRolesSpecificToassetAndTaxpayer($request);
   }

}

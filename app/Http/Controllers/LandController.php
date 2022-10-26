<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLandRequest;
use App\Http\Requests\GetLandTaxpayersRequest;
use App\Models\AssetTaxpayer;
use App\Models\Land;
use App\Services\AppHttpUtils;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\Services\LandService;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use App\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\UnauthorizedException;
use Throwable;

class LandController extends Controller
{
    public function store(StoreLandRequest $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = null;
        
        DB::beginTransaction();
        try {

            $user = User::find(auth()->id());

            // if($request->has('co_ref_number') && $request->co_ref_number !=''){
            //     if(is_numeric($request->co_ref_number)){
            //     }elseif(preg_match('/^[a-zA-Z]+[a-zA-Z0-9._]+$/',$request->co_ref_number)){
            //     }else{
            //         $responseMessage= "co_ref_number field should either be a number or a combination number and text";
            //         $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            //         write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandController#store'));
            //         return $res;
            //     }
            // }

            $validatedData = $request->validated();
            $validatedData['tax_office_id'] = $user->tax_office_id;

            $land = new Land($validatedData);
        
            $land->created_by_app_id = auth()->user()->application_id;
            $land->land_id = TokenGenerator::makeLandId();
            $land->save();

            // asset relationship with taxpayer
            $assetTaxpayer = null;

            if(isset($validatedData['taxpayer_role_id']) && ($request->corporate_id || $request->individual_id)) {

                $assetTaxpayer = new AssetTaxpayer();
                $assetTaxpayer->land_id = $land->id;
                $assetTaxpayer->taxpayer_role_id = $validatedData['taxpayer_role_id'];
                
                if(isset($validatedData['corporate_id'])) {
                    $assetTaxpayer->corporate_id = $validatedData['corporate_id'];

                } elseif(isset($validatedData['individual_id'])) {
                    $assetTaxpayer->individual_id = $validatedData['individual_id'];
                }

                $assetTaxpayer->tax_office_id = $user->tax_office_id;

                $assetTaxpayer->application_id = $user->application_id;
                $assetTaxpayer->save();

                $land->link_status = AssetTaxpayer::ASSET_LINKING_STATUS_LINKED;
                $land->save();
            }

            DB::commit();

            $status = true;
            $responseMessage = 'Land Created';
            $responseData = $land;
            $responseData['assetTaxpayer'] = $assetTaxpayer;

        } catch(Throwable $e) {
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandController#store'));

        return $res;
    }

    public function index(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = null;

        $user = User::find(auth()->id());

         // for filtering queries
         $query = [];

         $landColsEquals = $request->validate([
            'link_status' => ['nullable', 'string', Rule::in(AssetTaxpayer::ASSET_LINKING_STATUSES)],

            'id' => 'nullable|integer',
            "asset_type_id" => 'nullable|integer',
            'created_by_app_id' => 'nullable|integer',
            "taxpayer_role_id" => 'nullable|integer',
            "industry_sector_id" => 'nullable|integer',
            "industry_subsector_id" => 'nullable|integer',
            "town_id" => 'nullable|integer',
            "lga_id" => 'nullable|integer',
            'ward_id' => 'nullable|integer',
        ]);

        $assetTaxpayerColsEquals = $request->validate([
            'tax_office_id' => 'nullable|integer',
        ]);

        $landColsLike = $request->validate([
            "land_name" => 'nullable|string',
            "street_name" => "nullable|string",
        ]);

        if($user->actingForCorporate()) {
            if(!$request->land_name && !$request->land_id) { // not searching
                $query = array_merge($query, [['asset_taxpayer.corporate_id', '=', $user->corporate_id]]);
            }
        } elseif($user->actingForIndividual()) {
            if(!$request->land_name && !$request->land_id) { // not searching
                $query = array_merge($query, [['asset_taxpayer.individual_id', '=', $user->individual_id]]);
            }
        } elseif($user->actingForRevenue()) {
            if(!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
                if(!$request->land_name && !$request->land_id) { // not searching
                    $query = array_merge($query, [['lands.tax_office_id', '=', $user->tax_office_id]]);
                }
            }
        } else {
            throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
        }

        try {

            foreach($landColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['lands.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach($assetTaxpayerColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['asset_taxpayer.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($landColsLike as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['lands.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

            $lands =  DB::table('lands')
                ->leftJoin('asset_taxpayer', 'asset_taxpayer.land_id', 'lands.id')
                ->leftJoin('corporates', 'corporates.id', 'asset_taxpayer.corporate_id')
                ->leftJoin('individuals', 'individuals.id', 'asset_taxpayer.individual_id')
                ->leftJoin('taxpayer_roles', 'asset_taxpayer.taxpayer_role_id', 'taxpayer_roles.id')
                ->leftJoin('towns', 'towns.id', 'lands.town_id')
                ->leftJoin('lgas', 'lgas.id', 'lands.lga_id')
                ->leftJoin('wards', 'wards.id', 'lands.ward_id')
                ->where($query)
                ->select(
                    'lands.id',
                    'lands.land_id',
                    'lands.land_name',
                    'lands.link_status',
                    'towns.name as town_name',
                    'towns.id as town_id',
                    'lgas.name as lga_name',
                    'lgas.id as lga_id',
                    'wards.name as ward_name',
                    'wards.id as ward_id',
                    'lands.created_at',
                    'taxpayer_roles.name as taxpayer_role',
                )
                ->groupBy('lands.id')
                ->orderBy('lands.created_at', 'desc');

            if($request->per_page) {
                $lands = $lands->paginate((int)$request->per_page);
                $responseData = $lands;
            } else {
                $lands = $lands->get();
                $responseData = [];
                $responseData['data'] = $lands;
            }

            $status = true;
            $responseMessage = count($lands) > 0 ? 'Results found.' : 'No results found.';

        } catch(Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandController#index'));

        return $res;
    }

    public function show(Land $land) {

        $this->authorize('view', $land);
       
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = null;

        try {
            $result = Land::where('id', $land->id)->with([
                'ward:id,name',
                'town:id,name',
                'lga:id,name',
                'landOwnership:id,ownership',
                'landPurpose:id,purpose',
            ])->first();

            $result->taxpayer_role = DB::table('asset_taxpayer')
                ->leftJoin('taxpayer_roles', 'taxpayer_roles.id', 'asset_taxpayer.taxpayer_role_id')
                ->where('land_id', $land->id)
                ->select('taxpayer_roles.id', 'taxpayer_roles.name')
                ->get();

            $status = true;
            $responseMessage = 'OK';
            $responseData = $result;

        } catch(Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'LandController#show'));

        return $res;
    }

    public function linkedTaxpayers(GetLandTaxpayersRequest $request) {         
       
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for filtering queries
        $query = [
            // ['asset_taxpayer.tax_office_id', '=', $user->tax_office_id],
            ['asset_taxpayer.land_id', '=', $request->id],
        ];

        $landColsEquals = $request->validate([
           
        ]);

        $landColsLike = $request->validate([
            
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

        foreach($landColsEquals as $safeTableCol => $userInput) {
            if($userInput === null) continue;
            $query = array_merge($query, [
                ['lands.' . $safeTableCol, '=', $userInput],
            ]);
        }

        foreach ($landColsLike as $safeTableCol => $userInput) {
            if($userInput === null) continue;
            $query = array_merge($query, [
                ['lands.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandController#index'));

        return response()->json($res);
    }

    /**
     * fields attached to response data
     */
    private function setAssetDerivedCols($taxpayers) {
        for($i = 0; $i < $taxpayers->count(); $i++) {
            if($taxpayers[$i]->corporate_id) {
                $taxpayers[$i]->taxpayer_id = $taxpayers[$i]->corporate_taxpayer_id;
                $taxpayers[$i]->taxpayer_name = $taxpayers[$i]->company_name;
                $taxpayers[$i]->taxpayer_type = 'Corporate';
                
            } elseif($taxpayers[$i]->individual_id) {
                $taxpayers[$i]->taxpayer_id = $taxpayers[$i]->individual_taxpayer_id;
                $taxpayers[$i]->taxpayer_name = $taxpayers[$i]->first_name ." ". " ". $taxpayers[$i]->surname;
                $taxpayers[$i]->taxpayer_type = 'Individual';
            }
        }

        return $taxpayers;
    }

    public function dependencies() {
        return LandService::dependencies();
    }

    public function db(){
        $details= DB::select('describe businesses');
           return $details;
    }
}

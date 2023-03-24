<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Http\Requests\GetBusinessTaxpayersRequest;
use App\Models\AssetTaxpayer;
use App\Models\Business;
use App\Models\BusinessPremise;
use App\Models\TaxpayerRole;
use App\Models\TaxpayerType;
use App\Services\AppHttpUtils;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\Services\BusinessService;
use App\Services\DbUtils;
use App\Services\LogUtils;
use App\Services\TimelineService;
use App\Services\TokenGenerator;
use App\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\UnauthorizedException;
use Throwable;

class BusinessController extends Controller
{
    public function store(StoreBusinessRequest $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = null;
        
        DB::beginTransaction();
        try {

            $user = User::find(auth()->id());

            $validatedData = $request->validated();
            
            $is_business_exists = Business::where([
                'business_name' => $validatedData['business_name'],
                'phone_number' => $validatedData['phone_number'],
            ])->first();
            if(!$is_business_exists){
                $validatedData['tax_office_id'] = $user->tax_office_id;
                $business = new Business($validatedData);
                $business->created_by_app_id = auth()->user()->application_id;
                $business->business_id = TokenGenerator::makeBusinessId();
                $business->save();

                // asset relationship with taxpayer
                $assetTaxpayer = null;

                if(isset($validatedData['taxpayer_role_id']) && ($request->corporate_id || $request->individual_id)) {

                    $assetTaxpayer = new AssetTaxpayer();
                    $assetTaxpayer->business_id = $business->id;
                    $assetTaxpayer->taxpayer_role_id = $validatedData['taxpayer_role_id'];

                    if(isset($validatedData['corporate_id'])) {
                        $assetTaxpayer->corporate_id = $validatedData['corporate_id'];
                    } elseif(isset($validatedData['individual_id'])) {
                        $assetTaxpayer->individual_id = $validatedData['individual_id'];
                    }

                    $assetTaxpayer->tax_office_id = $user->tax_office_id;

                    $assetTaxpayer->application_id = $user->application_id;
                    $assetTaxpayer->save();

                    $business->link_status = AssetTaxpayer::ASSET_LINKING_STATUS_LINKED;
                    $business->save();
                }

                DB::commit();

                $status = true;
                $responseMessage = 'Business Created';
                $responseData = $business;
                $responseData['assetTaxpayer'] = $assetTaxpayer;
            } else {
                $responseMessage = 'Business with the same [BUSINESS NAME] and [PHONE NUMBER] already exists.';
            }
            if(!$user->actingForIndividual()){
                TimelineService::createTimeLineActivities("Create Business Asset");
            }
        } catch(Throwable $e) {
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessController#store'));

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

         $businessColsEquals = $request->validate([
            'link_status' => ['nullable', 'string', Rule::in(AssetTaxpayer::ASSET_LINKING_STATUSES)],

            'id' => 'nullable|integer',
            "asset_type_id" => 'nullable|integer',
            'created_by_app_id' => 'nullable|integer',
            "taxpayer_role_id" => 'nullable|integer',
            "industry_sector_id" => 'nullable|integer',
            "industry_subsector_id" => 'nullable|integer',
            "lga_id" => 'nullable|integer',
            "town_id" => 'nullable|integer',
            'ward_id' => 'nullable|integer',
        ]);

        $assetTaxpayerColsEquals = $request->validate([
            'tax_office_id' => 'nullable|integer',
        ]);

        $businessColsLike = $request->validate([
            "business_size" => 'nullable|string',
            "business_operation" => 'nullable|string',
            "business_name" => 'nullable|string',
            'business_id' => 'nullable|string',
            "contact_name" => 'nullable|string',
            "phone_number" => 'nullable|string',
            "business_address" => 'nullable|string',
            "business_status" => 'nullable|string',
            "business_type" => 'nullable|integer',
            "business_mobility" => 'nullable|integer',
        ]);

        if($user->actingForCorporate()) {
            if(!$request->business_name && !$request->business_id) { // not searching
                $query = array_merge($query, [['asset_taxpayer.corporate_id', '=', $user->corporate_id]]);
            }
        } elseif($user->actingForIndividual()) {
            if(!$request->business_name && !$request->business_id) { // not searching
                $query = array_merge($query, [['asset_taxpayer.individual_id', '=', $user->individual_id]]);
            }
        } elseif($user->actingForRevenue()) {
            if(!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
                if(!$request->business_name && !$request->business_id) { // not searching
                    $query = array_merge($query, [['businesses.tax_office_id', '=', $user->tax_office_id]]);
                }
            }
        } else {
            throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
        }

        try {

            foreach($businessColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['businesses.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach($assetTaxpayerColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['asset_taxpayer.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($businessColsLike as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['businesses.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

            $businesses =  DB::table('businesses')
                ->leftJoin('asset_taxpayer', 'asset_taxpayer.business_id', 'businesses.id')
                ->leftJoin('industry_sectors', 'industry_sectors.id', 'businesses.industry_sector_id')
                ->leftJoin('industry_subsectors', 'industry_subsectors.id', 'businesses.industry_subsector_id')
                ->leftJoin('towns', 'towns.id', 'businesses.town_id')
                ->leftJoin('lgas', 'lgas.id', 'businesses.lga_id')
                ->leftJoin('wards', 'wards.id', 'businesses.ward_id')
                ->leftJoin('corporates', 'corporates.id', 'asset_taxpayer.corporate_id')
                ->leftJoin('individuals', 'individuals.id', 'asset_taxpayer.individual_id')
                ->leftJoin('taxpayer_roles', 'asset_taxpayer.taxpayer_role_id', 'taxpayer_roles.id')
                ->leftJoin('employees', 'employees.business_id', 'businesses.id')
                ->where($query)
                ->select(
                    'businesses.id',
                    'businesses.business_id',
                    'businesses.business_name',
                    'businesses.link_status',
                    'industry_sectors.name as industry_sector_name',
                    'industry_subsectors.name as industry_subsector_name',
                    'businesses.business_address',
                    'towns.name as town_name',
                    'wards.name as ward_name',
                    'lgas.name as lga_name',
                    'businesses.created_at',
                    'taxpayer_roles.name as taxpayer_role',
                    'taxpayer_roles.id as taxpayer_role_id',
                    DB::raw('count(employees.id) as employees_count')
                )
                ->groupBy('businesses.id')
                ->orderBy('businesses.created_at', 'desc');
            
            if($request->per_page) {
                $businesses = $businesses->paginate((int)$request->per_page);
                $responseData = $businesses;
            } else {
                $businesses = $businesses->get();
                $responseData = [];
                $responseData['data'] = $businesses;
            }

            $status = true;
            $responseMessage = count($businesses) > 0 ? 'Results found.' : 'No results found';

        } catch(Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessController#index'));

        return $res;
    }

    public function corporateBusinesses(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = null;

        $user = User::find(auth()->id());
        if($user->actingForCorporate()) {
            $request->merge(['corporate_id' => $user->corporate_id]);
        } elseif($user->actingForRevenue()) {
            $request->merge(['tax_office_id' => $user->tax_office_id]);
        } else {
            throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
        }

        // for filtering queries
        $query = [];

        $request->validate([
            'has_employees' => 'nullable|boolean',
        ]);

        $businessColsLike = $request->validate([
            "business_name" => 'nullable|string',
            "phone_number" => 'nullable|string',
            "business_address" => 'nullable|string',
            "business_status" => 'nullable|string', 
        ]);

        $assetTaxpayerColsLike = $request->validate([
            "corporate_id" => 'nullable|integer',
        ]);

        $corporateColsEquals = $request->validate([
            'active_status' => 'nullable|string',
        ]);
        $individualColsEquals = $request->validate([
        ]);

        try {

            if($request->corporate_id) {

                $query = array_merge($query, [['asset_taxpayer.corporate_id', '=', $request->corporate_id]]);
            }
            if($request->tax_office_id) {
                $query = array_merge($query, [['asset_taxpayer.tax_office_id', '=', $request->tax_office_id]]);
            }

            if($request->business_id){
                $query = array_merge($query,[["businesses.id",'=',$request->business_id]]);
            }

            foreach ($businessColsLike as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    ['businesses.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

            foreach ($assetTaxpayerColsLike as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    ['asset_taxpayer.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($corporateColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }
            foreach ($individualColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }

            //
            $taxpayerRole = TaxpayerRole::where('assigned_id', TaxpayerRole::CORPORATE_BUSINESS_HEADQUARTERS_ASSIGNED_ID)->first();
            
            /* We will remove below condition for CORPORATE_BUSINESS_HEADQUARTERS_ASSIGNED_ID if employee can be added in not eligible corporates*/
            $query = array_merge($query, [
                // important to get only ones linked to corporate
                ['asset_taxpayer.corporate_id', '!=', null],
                // important to get only corporates eligible to pay tax, based on PRD/wireframe
                ['asset_taxpayer.taxpayer_role_id', '=', $taxpayerRole->id]
            ]);

            

            $businesses =  DB::table('businesses')
                ->leftJoin('asset_taxpayer', 'asset_taxpayer.business_id', 'businesses.id')
                ->leftJoin('industry_sectors', 'industry_sectors.id', 'businesses.industry_sector_id')
                ->leftJoin('industry_subsectors', 'industry_subsectors.id', 'businesses.industry_subsector_id')
                ->leftJoin('wards', 'wards.id', 'businesses.ward_id')
                ->leftJoin('lgas', 'lgas.id', 'businesses.lga_id')
                ->leftJoin('towns', 'towns.id', 'businesses.town_id')
                ->leftJoin('corporates', 'corporates.id', 'asset_taxpayer.corporate_id')
                ->leftJoin('individuals', 'individuals.id', 'asset_taxpayer.individual_id')
                ->leftJoin('employees', 'employees.business_id', 'businesses.id')
                ->leftJoin('annual_return_uploads', 'annual_return_uploads.business_id', 'businesses.id')
                ->leftJoin('taxpayer_roles', 'taxpayer_roles.id', 'asset_taxpayer.taxpayer_role_id')
                ->where($query)
                ->select(
                    'businesses.id',
                    'businesses.business_id',
                    'businesses.business_name',
                    'businesses.link_status',
                    'industry_sectors.name as industry_sector_name',
                    'industry_subsectors.name as industry_subsector_name',
                    'businesses.business_address',
                    'lgas.name as lga_name',
                    'towns.name as town_name',
                    'wards.name as ward_name',

                    'corporates.id as corporate_id',
                    'corporates.taxpayer_id',
                    'corporates.company_name',
                    DB::raw('count(DISTINCT(employees.email)) as employees_count'),

                    'taxpayer_roles.name as taxpayer_role',
                    'businesses.created_at',
                )
                ->groupBy('businesses.id')
                ->orderBy('businesses.created_at', 'desc');
                //filter by those businesses that have annual returns uploaded for them
                if($request->has('annual_return') && $request->annual_return == true){
                    $businesses = $businesses->having(
                        DB::raw('count(annual_return_uploads.id)'), '>',0
                    );
                }

                // Only return those businesses that have employees records
                
                if($request->per_page) {
                    if($request->has_employees){
                        $businesses = $businesses->having(
                            DB::raw('count(employees.id)'), '>',0
                        );
                    }
                    $businesses = $businesses->paginate((int)$request->per_page);
                    $businesses = $request->has_employees ? DbUtils::getRecordsThatHasEmployees($businesses, true) : $businesses;
                    $responseData = $businesses;
                } else {
                    if($request->has_employees){
                        $businesses = $businesses->having(
                            DB::raw('count(employees.id)'), '>',0
                        );
                    }
                    $businesses = $businesses->get();
                    $responseData = [];
                    $responseData['data'] = $request->has_employees ? DbUtils::getRecordsThatHasEmployees($businesses, false) : $businesses;
            }

            $status = true;
            $responseMessage = count($businesses) > 0 ? 'Results found.' : 'No results found';

        } catch(Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessController#index'));

        return $res;
    }
    public function searchBusinessOnSelfServicePortal(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = null;

        $user = User::find(auth()->id());
        if(!$user->actingForCorporate() && !$user->actingForIndividual() ) {
            throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
        }

        // for filtering queries
        $query = [];

        $request->validate([
            'has_employees' => 'nullable|boolean',
        ]);

        $businessColsLike = $request->validate([
            "business_name" => 'nullable|string',
            "phone_number" => 'nullable|string',
            "business_address" => 'nullable|string',
            "business_status" => 'nullable|string', 
        ]);

        
        $corporateColsEquals = $request->validate([
            'active_status' => 'nullable|string',
        ]);
        $individualColsEquals = $request->validate([
        ]);

        try {

            if($request->business_id){
                $query = array_merge($query,[["businesses.id",'=',$request->business_id]]);
            }

            foreach ($businessColsLike as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    ['businesses.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

            foreach ($corporateColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }
            foreach ($individualColsEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }

            $businesses =  DB::table('businesses')
                ->where($query)
                ->select(
                    'businesses.*'
                )
                ->groupBy('businesses.id')
                ->orderBy('businesses.created_at', 'ASC');

            if($request->per_page) {
                $businesses = $businesses->paginate((int)$request->per_page);
                $businesses = $request->has_employees ? DbUtils::getRecordsThatHasEmployees($businesses, true) : $businesses;
                $responseData = $businesses;
            } else {
                $businesses = $businesses->get();
                $responseData = [];
                $responseData['data'] = $request->has_employees ? DbUtils::getRecordsThatHasEmployees($businesses, false) : $businesses;
            }

            $status = true;
            $responseMessage = count($businesses) > 0 ? 'Results found.' : 'No results found';

        } catch(Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessController#index'));

        return $res;
    }

    public function show(Business $business) {     
        $this->authorize('view', $business);

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = null;
        try {

            $result = Business::where('id', $business->id)->with([
                'town:id,name',
                'lga:id,name',
                'ward:id,name',
                'industrySector:id,name',
                'industrySubsector:id,name',
                'businessType:id,name',
                'businessMobility:id,name'
            ])->first();

            $result->taxpayer_role = DB::table('asset_taxpayer')
                                ->leftJoin('taxpayer_roles', 'taxpayer_roles.id', 'asset_taxpayer.taxpayer_role_id')
                                ->where('business_id', $business->id)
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
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'BusinessController#show'));

        return $res;
    }

    public function linkedTaxpayers(GetBusinessTaxpayersRequest $request) {        

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for filtering queries
        $query = [
            // ['asset_taxpayer.tax_office_id', '=', $user->tax_office_id],
            ['asset_taxpayer.business_id', '=', $request->id],
        ];

        $businessColsEquals = $request->validate([
           
        ]);

        $businessColsLike = $request->validate([
            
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
                if($user->actingForRevenue() && (!$user->hasRole("revenue_super_admin")  && !$user->hasRole('executive_chairman'))){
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
                $taxpayers[$i]->taxpayer_name = $taxpayers[$i]->first_name ." "." ". $taxpayers[$i]->surname;
                $taxpayers[$i]->taxpayer_type = 'Individual';
            }
        }

        return $taxpayers;
    }


    public function dependencies() {
        return BusinessService::dependencies();
    }
}

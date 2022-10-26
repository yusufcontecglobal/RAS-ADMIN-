<?php

namespace App\Http\Controllers;

use App\Imports\BusinessLocationImport;
use App\Models\AssetType;
use App\Models\BusinessMobility;
use App\Models\BusinessPremiseData;
use App\Models\BusinessType;
use App\Models\IndustrySector;
use App\Models\IndustrySubsector;
use App\Models\TaxpayerRole;
use App\Models\TaxpayerType;
use App\Services\AppHttpUtils;
use App\Services\BusinessPremisesService;
use App\Services\LogUtils;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class BusinessPremiseDependencyController extends Controller
{
    public function createMasterData(Request $request)
    {
        ini_set('max_execution_time',6000);
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        try{

            $rows = Excel::toArray(new BusinessLocationImport ,storage_path('files/business-premises-rates.xlsx'));
            foreach($rows[0] as $row){
                if($row[0] ==''){
                    continue;
                }
                $business_type = $row[0];
                $business_mobility = $row[1];
                $industry_sector = $row[2];
                $industry_subsector  = $row[3];
                $business_size  = $row[4];
                $business_town_classification = $row[5];
                $transaction_type  = $row[6];
                $transaction_frequency  = $row[7];
                $transaction_amount  = $row[8];
                // $businessTypeID = BusinessType::where(['name'=>$business_type])->first(['id']);
                // $businessMobilityID = BusinessMobility::where(['name'=>$business_mobility,'business_type_id'=>$businessTypeID->id])->first();
                // $industrySector = IndustrySector::where(['name'=>$industry_sector,'business_mobility_id'=>$businessMobilityID->id])->first();
                // $industrySubSector = IndustrySubsector::where([
                //     'business_mobility' => $business_mobility, 'industry_sector_id'=>$industrySector->id
                //     ])->first();
                // return $transaction_frequency;
                BusinessPremiseData::updateOrCreate(
                  [
                    'business_type' => $business_type,
                    'business_mobility' => $business_mobility,
                    'industry_sector' => $industry_sector,
                    'industry_subsector' => $industry_subsector,
                    'business_size' => $business_size,
                    'business_town_classification' => $business_town_classification,
                    'transaction_type' => $transaction_type,
                    'transaction_frequency' => $transaction_frequency,
                  ],
                  [
                    'business_type' => $business_type,
                    'business_mobility' => $business_mobility,
                    'industry_sector' => $industry_sector,
                    'industry_subsector' => $industry_subsector,
                    'business_size' => $business_size,
                    'business_town_classification' => $business_town_classification,
                    'transaction_type' => $transaction_type,
                    'transaction_frequency' => $transaction_frequency,
                    'transaction_amount' => $transaction_amount
                  ]
                  );
            }

                $status=true;
                $responseMessage = "Business Premise Master Data Created";
        }catch(Throwable $ex){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#createMasterData'));
        return response()->json($res);
    }

    public function getEligibleBusiessesToBeAssessed(Request $request)
    {
        /* Set the businessIDs to an empty array, I want to use it to display lists of eligible business base on a certain condition. This is so because this function is used in more than one place
        */
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $businessesThatLinkedToTaxpayersAsOwners=null;//this records will be taken from the asset_taxpayer table
        $user = User::find(auth()->id());
        $query =[['asset_taxpayer.business_id','>',0]];
        $businessMobilityIDs  = BusinessMobility::where(['name'=> BusinessMobility::FIXED])->pluck('id');
        $taxpayerRole =null;
        $businessOwnersColsEqual =$request->validate([
            'business_name'=>['nullable','string'],
            'business_id' => ['nullable','string']
        ]);
    
        $request->validate(['per_page'=> 'nullable','integer']);
        try{
            foreach ($businessOwnersColsEqual as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['asset_taxpayer.' . $safeTableCol, '=', $userInput]
                ]);
            }
           
            //Check for the logged in user
            if($user->actingForRevenue()){
               if(!$user->hasRole('revenue_super_admin')){
                   $query = array_merge($query, 
                       ['asset_taxpayer.tax_office_id'  =>  $user->tax_office_id]
                   );
               }
                $taxpayerRole  = TaxpayerRole::where([
                     "name" => TaxpayerRole::CORPORATE_BUSINESS_HEADQUARTERS
                    ])->orWhere([
                        "name" => TaxpayerRole::CORPORATE_BUSINESS_BRANCH
                    ])->orWhere([
                        "name" => TaxpayerRole::INDIVIDUALBRANCHBUSINESSOWNER
                    ])->orWhere([
                        "name" => TaxpayerRole::INDIVIDUALBUSINESSOWNER
                    ])->get();
            }
            
            if($user->actingForCorporate()){
                
                //This will only be a corporate taxpayer
                $taxpayerRole  = TaxpayerRole::where([
                    'name' => TaxpayerRole::CORPORATE_BUSINESS_HEADQUARTERS
                    ])->orWhere([
                        "name" => TaxpayerRole::CORPORATE_BUSINESS_BRANCH
                    ])->get();
              $query= array_merge($query,['asset_taxpayer.corporate_id'  =>  $user->corporate_id]);
            
            }
            if($user->actingForIndividual()){
                $taxpayerRole  = TaxpayerRole::where([
                     'name' => TaxpayerRole::INDIVIDUALBUSINESSOWNER
                    ])->orWhere([
                        'name' => TaxpayerRole::INDIVIDUALBRANCHBUSINESSOWNER
                    ])->get();
              $query=  array_merge($query,['asset_taxpayer.individual_id'  =>  $user->individual_id]);
            }

            $taxpayerRoleIDs =[]; //To be used in the next query
            //It is assumed that there must always be a taxpayer role with any of the above conditions in place
            foreach($taxpayerRole as $roles){
              $taxpayerRoleIDs[] = $roles->id;
            }
    
            $businessesThatLinkedToTaxpayersAsOwners  = DB::table('asset_taxpayer')->where($query)

            ->leftJoin('businesses','businesses.id','=','asset_taxpayer.business_id')
            ->leftJoin('individuals','individuals.id','=','asset_taxpayer.individual_id')
            ->leftJoin('corporates','corporates.id','=','asset_taxpayer.corporate_id')
            ->leftJoin('taxpayer_roles','taxpayer_roles.id','=','asset_taxpayer.taxpayer_role_id')
            ->leftJoin('towns','towns.id','=','businesses.town_id')
            ->leftJoin('business_operations','business_operations.id','businesses.business_operation')
            ->whereIn('businesses.business_mobility',$businessMobilityIDs)
            ->whereIn('asset_taxpayer.taxpayer_role_id',$taxpayerRoleIDs)
             ->select(
                   'asset_taxpayer.taxpayer_role_id',
                   'asset_taxpayer.id',
                   'corporates.id as corporate_id',
                   'corporates.company_name',
                   'corporates.taxpayer_id as corporate_taxpayer_id',
                   'businesses.*',
                   "individuals.first_name",
                   "individuals.id as individual_id",
                   "individuals.taxpayer_id as individual_taxpayer_id",
                   'individuals.surname',
                   'towns.name as town_name',
                   'taxpayer_roles.name as taxpayer_relationship',
                   'business_operations.name as business_operation'
               );
            
            if($request->per_page){
                $businessesThatLinkedToTaxpayersAsOwners = $businessesThatLinkedToTaxpayersAsOwners->paginate((int) $request->per_page);
            }else{
               $businessesThatLinkedToTaxpayersAsOwners = $businessesThatLinkedToTaxpayersAsOwners->get();
            }

            if(count($businessesThatLinkedToTaxpayersAsOwners) >0){
                $status = true;
                $responseMessage = "Record found";
            }else{
                $responseMessage = "No record was found";
            }
           $responseData = $businessesThatLinkedToTaxpayersAsOwners;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#getEligibleBusiessesToBeAssessed'));
        return response()->json($res);
    }

    public function getBusinessPremisesAssessmentTypes(Request $request)
    {

        $responseData=null;
        $status=false;
        $responseMessage='';
        $error=null;
        $request->validate([
            'business_id'=>['required','integer','exists:businesses,id'],
            'transaction_type'=> ['required','string',Rule::in(BusinessPremisesService::transactionType())]
        ]);
        try{
        
          $premiseData = BusinessPremisesService::getBusinessPremiseAssessmentType($request);
          if($premiseData['status'] == true){
              $status=true;
            }
            $responseMessage =$premiseData['message'];
            $responseData = $premiseData['data'];
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#getBusinessPremisesAssessmentTypes'));
        return response()->json($res);
    }
}

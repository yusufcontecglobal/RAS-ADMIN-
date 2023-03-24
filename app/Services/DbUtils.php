<?php

namespace App\Services;

use App\Models\BuildingCompletion;
use App\Models\BuildingOccupancy;
use App\Models\BuildingOwnership;
use App\Models\BuildingPurpose;
use App\Models\BuildingType;
use App\Http\Controllers\BusinessLocationController;
use App\Http\Controllers\IndustrySectorController;
use App\Http\Controllers\LGATownWardController;
use App\Imports\LGAsImport;
use App\Imports\StampDutyInstrumentTypeImport;
use App\Imports\TaxpayerRoleImport;
use App\Imports\WithholdingTaxPaymentTypesImport;
use App\Models\Application;
use App\Models\AssetTaxpayerRelation;
use App\Models\AssetType;
use App\Models\AssetZone;
use App\Models\BusinessMobility;
use App\Models\BusinessOperation;
use App\Models\BusinessType;
use App\Models\CapitalGainTaxCalculation;
use App\Models\CompanyType;
use App\Models\EconomicActivity;
use App\Models\Faq;
use App\Models\FaqCategories;
use App\Models\Role;
use App\Models\TaxCalculator;
use App\Models\TaxOffice;
use App\Models\TaxpayerType;
use App\User;
use App\Models\State;
use App\Models\Postalcode;
use App\Models\HelpusQueryType;
use App\Models\IndustrySector;
use App\Models\LandAllocationType;
use App\Models\LandOccupancy;
use App\Models\LandOwnership;
use App\Models\LandPurpose;
use App\Models\RevenueType;
use App\Models\StampDutyInstrumentType;
use App\Models\TaxpayerRole;
use App\Models\Ward;
use App\Models\WHTPaymentType;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

final class DbUtils
{


    public static function getRecordsThatHasEmployees($businesses, $isPaginator) {
        if($isPaginator) {
            $businessCollection = collect();
            foreach($businesses as $business) {
                if($business->employees_count > 0) {
                    $businessCollection->add($business);
                }
            }
            $businesses->setCollection($businessCollection);   
        } else {
            $businessCollection = collect();
            foreach($businesses as $business) {
                if($business->employees_count > 0) {
                    $businessCollection->add($business);
                }
            }
            $businesses = $businessCollection;
        }    

        return $businesses;
    }

    /**
     *
     * create Tax Offices
     */
    public static function createTaxOffices()
    {

        try {
            $taxOffices = TaxOffice::defaults();

            for ($i = 0; $i < count($taxOffices); $i++) {
                $dbRecord = TaxOffice::where('name', $taxOffices[$i])->first();
                if ($dbRecord) {
                    $dbRecord->name = $taxOffices[$i];
                    $dbRecord->save();
                } else {
                    TaxOffice::create(['name' => $taxOffices[$i]]);
                }
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     *
     * create taxpayer types
     */
    public static function createTaxpayerTypes()
    {

        try {
            $taxpayerTypes = TaxpayerType::defaults();

            for ($i = 0; $i < count($taxpayerTypes); $i++) {
                $dbRecord = TaxpayerType::where('name', $taxpayerTypes[$i])->first();
                if ($dbRecord) {
                    $dbRecord->name = $taxpayerTypes[$i];
                    $dbRecord->save();
                } else {
                    TaxpayerType::create(['name' => $taxpayerTypes[$i]]);
                }
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     *
     * create Economic Activities
     */
    public static function createEconomicActivities()
    {

        try {
            $economicActivities = EconomicActivity::defaults();

            for ($i = 0; $i < count($economicActivities); $i++) {
                $dbRecord = EconomicActivity::where('name', $economicActivities[$i])->first();
                if ($dbRecord) {
                    $dbRecord->name = $economicActivities[$i];
                    $dbRecord->save();
                } else {
                    EconomicActivity::create(['name' => $economicActivities[$i]]);
                }
            }

            return true;
        } catch (Throwable $e) {
            write_log(LogUtils::getLogData(request(), $e->getMessage(), 'create account'));

            return false;
        }
    }

    /**
     *
     * create Company Types
     */
    public static function createCompanyTypes()
    {

        try {
            $companyTypes = CompanyType::defaults();

            for ($i = 0; $i < count($companyTypes); $i++) {
                $dbRecord = CompanyType::where('name', $companyTypes[$i])->first();
                if ($dbRecord) {
                    $dbRecord->name = $companyTypes[$i];
                    $dbRecord->save();
                } else {
                    CompanyType::create(['name' => $companyTypes[$i]]);
                }
            }

            return true;
        } catch (Throwable $e) {
            write_log(LogUtils::getLogData(request(), $e->getMessage(), 'create account'));

            return false;
        }
    }

    /**
     *
     * create applications
     */
    public static function createApplications()
    {

        // try {
        //     $applications = Application::defaults();

        //     for ($i = 0; $i < count($applications); $i++) {
        //         $dbRecord = Application::where('name', $applications[$i])->first();
        //         if ($dbRecord) {
        //             $dbRecord->name = $applications[$i];
        //             $dbRecord->save();
        //         } else {
        //             Application::create(['name' => $applications[$i]]);
        //         }
        //     }

        //     return true;
        // } catch (Throwable $e) {
        //     write_log(LogUtils::getLogData(request(), $e->getMessage(), 'create account'));

        //     return false;
        // }
    }

    /**
     *
     * create Roles
     */
    public static function createRoles()
    {

        // try {

        //     // Create manually, only once instead
            // $corporateApp = Application::where('unique_name', Application::UNIQUE_NAME_CORPORATE)->first();
            // $revenueApp =  Application::where('unique_name', Application::UNIQUE_NAME_ADMIN)->first();
            // $individualApp = Application::where('unique_name', Application::UNIQUE_NAME_INDIVIDUAL)->first();

        //     $roles = Role::USER_ROLES;
        //     $rolesDisplayName = Role::default_display_name();

        //     foreach ($roles as $roleName => $refId) {

        //         $roleBits = explode("_", $roleName);
        //         $prefix = $roleBits[0];

        //         if ($prefix === 'corporate') {
        //             $appId = $corporateApp->id;
        //         } else if($prefix === 'revenue') {
        //             $appId = $revenueApp->id;
        //         } else if($prefix === 'individual') {
        //             $appId = $individualApp->id;
        //         } else {
        //             $appId = $revenueApp->id;
        //         }

        //         Role::updateOrCreate([
        //             'name' => $roleName,
        //             'reference_id' => $refId,
        //         ],[
        //             'reference_id' => $refId,
        //             'name' => $roleName,
        //             'application_id' => $appId,
        //             'display_name' => $rolesDisplayName[$roleName]
        //         ]);
        //     }
        //     return true;
        // } catch (Throwable $e) {
        //     write_log(LogUtils::getLogData(request(), $e->getMessage(), 'create account'));

        //     return false;
        // }
    }

    /**
     *
     * create Roles
     */
    public static function createTaxRules()
    {

        try {
            $rules = TaxCalculator::defaults();
            for ($i = 0; $i < count($rules); $i++) {

                TaxCalculator::updateOrCreate([
                    'rule_step' => $rules[$i]['rule_step']
                ], $rules[$i]);
            }

            return true;
        } catch (Throwable $e) {
            write_log(LogUtils::getLogData(request(), $e->getMessage(), 'create account'));

            return false;
        }
    }

    public static function createFaqCategories()
    {
        try {
            $faqCategories = FaqCategories::defaults();

            for ($i = 0; $i < count($faqCategories); $i++) {
                $dbRecord = FaqCategories::where('category', $faqCategories[$i])->first();
                if ($dbRecord) {
                    $dbRecord->category = $faqCategories[$i];
                    $dbRecord->save();
                } else {
                    FaqCategories::create(['category' => $faqCategories[$i]]);
                }
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function createFaq()
    {
        try {
            $faqQuestion = Faq::questions();
            $faqAnswers = Faq::answers();

            for ($i = 0; $i < count($faqQuestion); $i++) {
                $dbRecord = Faq::where('question', $faqQuestion[$i])->first();
                if ($dbRecord) {
                    $dbRecord->question = $faqQuestion[$i];
                    $dbRecord->answer = $faqAnswers[$i];
                    $dbRecord->save();
                } else {
                    if ($i <= 21) {
                        $categoryId = 1;
                    } else if ($i > 20 && $i <= 38) {
                        $categoryId = 2;
                    } else if ($i == 39) {
                        $categoryId = 3;
                    } else if ($i == 40) {
                        $categoryId = 4;
                    } else if ($i == 41) {
                        $categoryId = 5;
                    } else if ($i == 42) {
                        $categoryId = 6;
                    } else if ($i == 43) {
                        $categoryId = 7;
                    } else {
                        $categoryId = 8;
                    }
                    Faq::create(['question' => $faqQuestion[$i], 'answer' => $faqAnswers[$i], 'faq_category_id' => $categoryId]);
                }
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function createDefaultUser() {
        try {
            $role = Role::where('name', 'system')->first();
            if(!$role) return false;

            $user = User::where('role_id', $role->id)->first();
            if($user) return true; // already exists

            $data = [
                'taxpayer_type_id' => TaxpayerType::first()->id,
                'role_id' => $role->id,
                'email' => 'system-no-valid-email',
                'phone' => '01234567890',
                'application_id' => Application::first()->id,
                'tax_office_id' => TaxOffice::first()->id,
                'name' => 'System',
                'activation_token' => bin2hex(random_bytes(60)),
                'password' => bcrypt(TokenGenerator::randStr(100)),
            ];

            User::create($data);

            return true;

        } catch(Throwable $e) {
            return false;
        }
    }

    public static function createStates()
    {
        try {
            $rows =  Excel::toArray(new WithholdingTaxPaymentTypesImport ,storage_path('files/local_governments.xlsx'));
         foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            $name = $row[0];
            $code = $row[1];
           
                State::updateOrCreate(
                    ['name' => $name], 
                    [
                        'name' => $name, 
                        'lga_code' => $code
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function createPostalcodes()
    {
        $status=false;
        $responseData=null;
        $request=new Request();
        try {

            $rows =  Excel::toArray(new WithholdingTaxPaymentTypesImport ,storage_path('files/postalcodes.xlsx'));
            foreach($rows[0] as $i => $row){

                if($row[1] ==null){//skip empty rows in the excel sheet
                    continue;
                }
                $City = $row[0];
                $Postalcode = $row[1];
                $stateName = $row[2];
                $state = State::where('name',$stateName)->first();
                Postalcode::updateOrCreate([
                    'city' => $City,
                    // 'postalcode' => $Postalcode,
                ],[
                    'city' => $City,
                    'postalcode' => $Postalcode,
                    'state_id' => $state->id
                ]);
            }

            return true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);

       $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Collector or Contributor businesses'));
            return false;
        }
    }

    public static function createQueryTypes()
    {

        try {
            $QueryTypes = HelpusQueryType::QueryTypes();

            for ($i = 0; $i < count($QueryTypes); $i++) {
                $dbRecord = HelpusQueryType::where('categories',$QueryTypes[$i])->first();

                if ($dbRecord) {
                    $dbRecord->categories = $QueryTypes[$i];
                    $dbRecord->save();
                } else {
                    HelpusQueryType::create(['categories' => $QueryTypes[$i]]);
                }

            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     *
     * create taxpayer types
     */
    public static function createTaxpayerRoles()
    {
        // try {

            $roles = Excel::toArray(new TaxpayerRoleImport(), storage_path('files/asset_taxpayer_roles.xlsx'))[0];
            foreach ($roles as $assetTaxpayer) {

                $taxpayerType = TaxpayerType::where('name', $assetTaxpayer[0])->first();
                $assetType = AssetType::where('name', $assetTaxpayer[1])->first();
                
                //This is to help check if the setup ran successfully
                if(!$taxpayerType || !$assetType) {
                    //print ('Asset type and taxpayer could not be created for '. $assetTaxpayer[1]. ' please retry ');
                    break;
                }

                TaxpayerRole::updateOrCreate([
                    'name' => $assetTaxpayer[2],
                    'assigned_id' => $assetTaxpayer[3],
                ],[
                    'name' => $assetTaxpayer[2],
                    'assigned_id' => $assetTaxpayer[3],
                    'taxpayer_type_id' => $taxpayerType->id,
                    'asset_type_id' => $assetType->id,
                ]);

            }
            return true;
    }

    public static function createIndustrySectorAndSubsectors(Request $request) {
         try{
            IndustrySectorController::storeIndusrySectorData($request);
             return true;
         }catch(Throwable $ex){
            return false;
         }
    }

    public static function createBusinessLocation(Request $request) {
        try{
           BusinessLocationController::storeBusinessLocation($request);
            return true;
        }catch(Throwable $ex){
           return false;
        }
   }

   public static function createWards() {
        try {
            $items = [
                'Ward 1'
            ];

            foreach ($items as $item) {
                Ward::updateOrCreate([
                    'name' => $item,
                ],
                [
                    'name' => $item,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function createLandOwnerships() {
        try {
            $items = [
                'Inheritance',
                "Company Owned",
                "Government Owned",
                "Individual Owned",
                "Religious Body Owned",
                "Unknown Owner"
            ];

            foreach ($items as $item) {
                LandOwnership::updateOrCreate([
                    'ownership' => $item,
                ],
                [
                    'ownership' => $item,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function createLandPurposes() {
        try {
            $items = [
                "Agricultural",
                "Commercial",
                "Industrial",
                "Public Institutions",
                "Residential",
                "Unused",
            ];

            foreach ($items as $item) {
                LandPurpose::updateOrCreate([
                    'purpose' => $item,
                ],
                [
                    'purpose' => $item,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
    public static function createLandOccupancy() {
        try {
            $items = [
                "Owner Occupied Residential (OWNER)",
                "Commercial Residentials (COMRES)",
                "Commercial Premises (COMM)",
                "Industrial Premises (IND)",
                "Institutional Premises (INST)",
                "Agricultural Concerns (AGRIC)",
                "Unused"
            ];

            foreach ($items as $item) {
                LandOccupancy::updateOrCreate([
                    'occupancy' => $item,
                ],
                [
                    'occupancy' => $item,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function createBuildingDependencies(Request $request){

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
          return true;
      } catch (Throwable $ex) {
         return false;
      }

    }

    public static function createAssetTypes() {
        try {
            $items = [
                'Business',
                'Land',
                'Building',
                // 'Vehicle'
            ];

            foreach ($items as $item) {
                AssetType::updateOrCreate([
                    'name' => $item,
                ],
                [
                    'name' => $item,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
    public static function createBusinessOperation() {
        try {
            $items = [
                'Enterprise',
                'Limited Liability',
                'Government',
            ];

            foreach ($items as $item) {
                BusinessOperation::updateOrCreate([
                    'name' => $item,
                ],
                [
                    'name' => $item,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
    public static function createWHTPaymentTypes(){
        try{
         $rows =  Excel::toArray(new WithholdingTaxPaymentTypesImport ,storage_path('files/wht-payment-types.xlsx'));
         foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            $name = $row[0];
            $rate = $row[1];
            WHTPaymentType::updateOrCreate(
                ['name'=>$name],
                ['name'=>$name, 'rate'=>$rate, 'wht_id'=> TokenGenerator::makeWHTPaymentTypeID()]
            );
        }
        return true;
        }catch(Throwable $ex){
            return false;
        }
    }
    public static function createStampDutyInstrumentTypes(Request $request){
        $responseData=null;
        $responseMessage='';
        $error=null;
        $status=false;
        try{
         $rows =  Excel::toArray(new StampDutyInstrumentTypeImport ,storage_path('files/stampduty-instrument-type.xlsx'));
         foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            $instrumentType = $row[0];
            $rate_type = $row[1];
            $rate = $row[2];
            $extra_copy_rate = $row[3];
            $etraCopy = substr($extra_copy_rate,1);
           $responseData = StampDutyInstrumentType::updateOrCreate(
                ['instrument_type'=>$instrumentType, 'rate_type'=>$rate_type],
                ['instrument_type'=>$instrumentType, 'rate_type'=>$rate_type,'rate'=>$rate,"extra_copy_rate"=>$etraCopy],
                
            );
        }
        $status=true;
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));
        return $status;
        
    }
    public static function createCapitalGainTaxPercentage(Request $request){
        $taxPercentage =10;
        $name = "Capital Gain assessment Generation Tax Calculation";
        try{
           CapitalGainTaxCalculation::updateOrCreate(
                ['tax_percentage'=>$taxPercentage],
                ['tax_percentage'=>$taxPercentage, "name"=>$name]
            );
            return true;
        } catch (Throwable $e) {
            return false;
        }
        
    }

    public static function createAssetZoneCode()
    {
        $zones =[
            "A" =>	["High Value" =>	"Urban"],
            "B"	=>  ["Upper Value"=>	"Urban"],
            "C" => 	["Medium Value"	=>"Semi - Urban"],
            "D"	=>  ["Low Income" =>  "Semi - Urban"],
            "E"	=>  ["Rural Areas" =>	"Rural"]

        ];
        try {

            foreach ($zones as $zone => $item) {
                $town_classification =implode(array_values($item));
                $zone_name =implode(array_keys($item));
                AssetZone::updateOrCreate([
                    'zone_code' => $zone,
                    'zone_name' => $zone_name
                ],
                [
                    'zone_code' => $zone,
                    'zone_name' => $zone_name,
                    'town_classification' => $town_classification,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
    public static function createLandAllocationType()
    {
        $allocationtypes =[
             'State',
             'Non-State'

        ];
        try {

            foreach ($allocationtypes as $allocationType) {
                LandAllocationType::updateOrCreate([
                    'land_allocation_type' => $allocationType,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
    public static function createRevenueType()
    {
        $types =[
             'IGR',
             'Revolving',
             "Traffic Management"
        ];
        try {

            foreach ($types as $type) {
                RevenueType::updateOrCreate([
                    'revenue_type' => $type,
                ]);
            }

            return true;
        } catch (Throwable $e) {
            return false;
        }
    }
}

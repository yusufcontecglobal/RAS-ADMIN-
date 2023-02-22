<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\BusinessPremise;
use App\Models\Role as ModelsRole;
use App\Models\TaxpayerType;
use App\Services\AppHttpUtils;
use App\Services\DbUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Throwable;

/**
 *
 * Handles CRUD operations for certain one-time setup tasks
 */
class ConfigController extends Controller
{
    /**
     *
     * get applicaton types. E.g. Admin Portal, Corporate PAYE
     */
    public function applications(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $responseData = Application::where('status', 1)->get();
            $responseMessage = 'Query ok.';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Applications'));

        return response()->json($res);
    }

    public function taxpayerTypes(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $responseData = TaxpayerType::where('active', true)->get();
            $responseMessage = 'Query ok.';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Applications'));

        return response()->json($res);
    }

    public function setUp(Request $request)
    {
        ini_set('max_execution_time', 120000);

        $responseData = null;
        $error = null;
        $status = true;
        $responseMessage = '';

        if (DbUtils::createTaxpayerTypes()) {
            $responseData[] = 'success: Taxpayer Types created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create Taxpayer Types';
        }

        if (DbUtils::createTaxOffices()) {
            $responseData[] = 'success: Tax Offices created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create Tax Offices';
        }

        if (DbUtils::createEconomicActivities()) {
            $responseData[] = 'success: Economic Activities created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create Economic Activities';
        }

        if (DbUtils::createCompanyTypes()) {
            $responseData[] = 'success: Company Types created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create Company Types';
        }

        if (DbUtils::createTaxRules()) {
            $responseData[] = 'success: Tax Rules created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create Tax Rules';
        }

        if (DbUtils::createFaqCategories()) {
            $responseData[] = 'success: FAQ Categories created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create FAQ Categories';
        }

        if (DbUtils::createFaq()) {
            $responseData[] = 'success: FAQs created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create FAQs';
        }

        if (DbUtils::createDefaultUser()) {
            $responseData[] = 'success: Default user created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create default user';
        }

        if (DbUtils::createTaxpayerRoles()) {
            $responseData[] = 'success: taxpayer roles created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create taxpayer roles';
        }

        if (DbUtils::createWards()) {
            $responseData[] = 'success: wards created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create wards';
        }

        if (DbUtils::createLandOwnerships()) {
            $responseData[] = 'success: land ownerships created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create land ownerships';
        }
        if (DbUtils::createLandOccupancy()) {
            $responseData[] = 'success: land Occupancy created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create land Occupancy';
        }

        if (DbUtils::createLandPurposes()) {
            $responseData[] = 'success: land purposes created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create land purposes';
        }

        if (DbUtils::createAssetZoneCode()) {
            $responseData[] = 'success: Asset zone codes created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create Asset zne code';
        }
        if (DbUtils::createLandAllocationType()) {
            $responseData[] = 'success: Land allocation type created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create land allocation';
        }
        if (DbUtils::createBusinessOperation()) {
            $responseData[] = 'success: Business operations created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create business operation';
        }
        // if (DbUtils::createBusinessTypesAndBusinessMobility()) {
        //     $responseData[] = 'success: Business types and mobolities created';
        // // } else {
        //     $status = false;
        //     $responseData[] = 'failure: Could not create business types and business mobility';
        // }

        if (DbUtils::createBuildingDependencies($request) == true) {
            $responseData[] = "success: Building dependencies created";
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create building dependencies';
        }


        if (DbUtils::createAssetTypes()) {
            $responseData[] = 'success: asset types created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create asset types';
        }

        // takes more time? comes last
        if (DbUtils::createIndustrySectorAndSubsectors($request) == true) {
            $responseData[] = 'success: Industry Sectors and Subsectors created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create Industry Sectors and Subsectors';
        }
        if (DbUtils::createBusinessLocation($request) == true) {
            $responseData[] = "success: Business location created";
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create business location';
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Industry Sectors'));

        return response()->json($res);
    }

    /**
     * API to setup postal codes
     * @param Request $request
     * @return type
     */
    public function setUpPostalCodes(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = true;
        $responseMessage = '';

        try {
            if (DbUtils::createStates()) {
                $responseData[] = 'success: States created';
            } else {
                $status = false;
                $responseData[] = 'failure: Could not create States';
            }

            if (DbUtils::createPostalcodes()) {
                $responseData[] = 'success: Postalcodes created';
            } else {
                $status = false;
                $responseData[] = 'failure: Could not create Postalcodes';
            }
            $responseMessage = 'statuses';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'ConfigController@setUpPostalCodes'));

        return response()->json($res);
    }

    public function setupQueryType(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = true;
        $responseMessage = '';

        try {
            if (DbUtils::createQueryTypes()) {
                $responseData[] = 'success: Query Type created';
            } else {
                $status = false;
                $responseData[] = 'failure: Could not create Query Type';
            }

            $responseMessage = 'statuses';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create All Postalcodes'));

        return response()->json($res);
    }

    public  function createTaxpayerRoles(Request $request)
    {
        $status = false;
        $error = null;
        $responseMessage = '';
        $responseData = null;
        try {
            if (DbUtils::createTaxpayerRoles()) {
                $responseMessage = "Taxpayer Roles create";
            } else {
                $responseMessage = "Could not create taxpayer roles";
            }
            $status = true;
        } catch (Throwable $ex) {

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create All Postalcodes'));

        return response()->json($res);
    }

    public function setupForOtherMasterData(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = true;
        $responseMessage = '';

        if (DbUtils::createWHTPaymentTypes()) {
            $responseData[] = 'success: WHT Payment Types created';
        } else {
            $status = false;
            $responseData[] = 'failure: Could not create Taxpayer Types';
        }
        if (DbUtils::createStampDutyInstrumentTypes($request)) {
            $responseData[] = 'success: Stamp Duty Instrument Types created';
        } else {
            $responseData[] = 'failure: Stamp Duty Instrument Types could not be created';
        }
        if (DbUtils::createCapitalGainTaxPercentage($request)) {
            $responseData[] = 'success: Capital Gain Tax Calculation created';
        } else {
            $responseData[] = 'failure: Capital Gain Tax Calculation could not be created';
        }
        if (DbUtils::createRevenueType($request)) {
            $responseData[] = 'success: Revenue Type created';
        } else {
            $responseData[] = 'failure: Revenue Type could not be created';
        }


        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Industry Sectors'));

        return response()->json($res);
    }
    public function createLandUseChargeAssessmentDependencies(Request $request)
    {
        ini_set('max_execution_time', 900);
        $responseData = null;
        $error = null;
        $status = true;
        $responseMessage = '';

        try {
            if (LandUseChargeDependencyDataController::createLandUseChargeAssessmentType()) {
                $responseData[] = 'success: Land Use Charge Assessment Types created';
            } else {
                $status = false;
                $responseData[] = 'failure: Could not create Land Use Charge Assessment Types';
            }
            if (LandUseChargeDependencyDataController::createGroundPropertyOccupancyData()) {
                $responseData[] = 'success: Ground Property Occupancy Data Created';
            } else {
                $responseData[] = 'failure: Ground Property Occupancy Data could not be created';
            }
        } catch (Throwable $ex) {

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'createLandUseChargeAssessmentDependencies'));

        return response()->json($res);
    }

    public function createBusinessPremiseData(Request $request)
    {
        $businessPremiseDependencies = new BusinessPremiseDependencyController;
        return $businessPremiseDependencies->createMasterData($request);
    }

    public function createBusinessTownType()
    {
        $premises = ['Urban', 'Rural'];
        $businessPremise = null;
        $responseMessage = '';
        foreach ($premises as $premise) {
            $businessPremise = BusinessPremise::updateOrCreate(
                ['name' => $premise]
            );
        }

        if ($businessPremise) {
            $responseMessage = "Premises created";
        } else $responseMessage = "Could not create premises";

        return response()->json($responseMessage);
    }



    public function createRoles(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $revenueApp =  Application::where('unique_name', Application::UNIQUE_NAME_ADMIN)->first();
            $corporateApp = Application::where('unique_name', Application::UNIQUE_NAME_CORPORATE)->first();
            $individualApp = Application::where('unique_name', Application::UNIQUE_NAME_INDIVIDUAL)->first();

            $roles = ModelsRole::USER_ROLES;
            $rolesDisplayName = ModelsRole::default_display_name();

            foreach ($roles as $roleName => $refId) {

                $roleBits = explode("_", $roleName);
                $prefix = $roleBits[0];

                if ($prefix === 'corporate') {
                    $appId = $corporateApp->id;
                } else if ($prefix === 'revenue' || $prefix === 'executive' || $prefix === 'director') {
                    $appId = $revenueApp->id;
                } else if ($prefix === 'individual') {
                    $appId = $individualApp->id;
                } else {
                    $appId = $revenueApp->id;
                }

                ModelsRole::updateOrCreate([
                    'name' => $roleName,
                    'reference_id' => $refId,
                ], [
                    'reference_id' => $refId,
                    'name' => $roleName,
                    'application_id' => $appId,
                    'display_name' => $rolesDisplayName[$roleName]
                ]);
            }

            // $responseData = null;
            $responseMessage = 'Roles Created.';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'ConfigController@createRoles'));

        return response()->json($res);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApproveLandUseChargeObjectionRequest;
use App\Http\Requests\GenerateLandUseChargeAssessmentRequest;
use App\Http\Requests\LandUseChargeObjectionRequest;
use App\Models\Land;
use App\Models\LandUseChargeAssessmentType;
use App\Services\AppHttpUtils;
use App\Services\LandUseChargeService;
use App\Services\LogUtils;
use App\Services\TimelineService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Throwable;

class LandUseChargeAssessmentController extends Controller
{
    public $landUserChargeService;
    public const FIXED ='Fixed';
    public const VARIABLE ='Variable';
    public const DEPENDENT ='Dependent';
    public const CERTIFICATEOFOCCUPANCY = "Certificate of Occupancy";
    public const PROPERTYTAX = "Property Tax";
    public const GROUNDRENT = "Ground Rent";
    public function __construct(LandUseChargeService $service)
    {
        $this->landUserChargeService = $service;
    }
    public function generateLandUseChargeAssessment(GenerateLandUseChargeAssessmentRequest $request){
        TimelineService::createTimeLineActivities("Generate Land Use Charge Assessment");
        return $this->landUserChargeService->generateLandUseChargeAssessment($request);
    }
    
    public function calculateAssessmentForCOfO(Request $request)
    {
        $error = null;
        $responseMessage ='';
        $status = false;
        $responseData = null;
        $request->validate([
            'land_id'=> 'required|integer|exists:lands,id|exists:asset_taxpayer,land_id',
            'assessment_type_id' => ['required'],
            'for_tenament_rate_or_property_tax' => ['nullable','boolean']
        ]);
        $assessmentType = LandUseChargeAssessmentType::find($request->assessment_type_id);
        $landInformation = Land::find($request->land_id);
        $value =0;
        try{
            if($assessmentType->computation_type == self::DEPENDENT && ($assessmentType->land_rate_type == self::PROPERTYTAX || $assessmentType->land_rate_type == LandUseChargeService::TENAMENTRATE) ){
                // Either they meet this or the else part they are all meant to accomplish same tax   
                if($request->for_tenament_rate_or_property_tax == true){
                    $value = $this->landUserChargeService->CalculateTaxValueByTheFrontEndWhenAssessmentTypeIsEitherTenamentRateOrPropertyTax($landInformation,$request->assessment_type_id);
                }
                else{
                    $request->validate(['amount'=>['required','numeric','min:10']]);
                    $assessmentAmount = $request->amount;
                    $value = $this->landUserChargeService->calculateAssessmentForPropertyTax($landInformation,$request->assessment_type_id,$assessmentAmount);
                }
            }
            if($assessmentType->computation_type == self::DEPENDENT && $assessmentType->land_rate_type == self::CERTIFICATEOFOCCUPANCY){
                $value = $this->landUserChargeService->calculateAssessmentForCOfO($landInformation,$request->assessment_type_id);
            }
            if($assessmentType->computation_type == self::DEPENDENT && $assessmentType->land_rate_type == self::GROUNDRENT){
                $value = $this->landUserChargeService->calculateAssessmentForGrondRent($landInformation,$request->assessment_type_id);
           }
         if($value){
             $status = true;
             $responseMessage = "Result found";
         }else{
             $responseMessage = "No data was found";
            }
            $responseData = $value;
        } catch (Throwable $ex) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }
        
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#calculateAssessmentForCOfO'));
        return $res;
    }
    
    
    public static function assessmentType()
    {
        return ['Fixed','Variable','Dependent'];
    }
    
    public function getLandUseChargeAssessmentlist(Request $request)
    {
        return $this->landUserChargeService->getLandUseChargeAssessmentlist($request);
    }
    
    public function getAssessmentRecords(Request $request,$id)
    {
        return $this->landUserChargeService->getAssessmentRecords($request,$id);
    }
    
    public function forwardObjection(LandUseChargeObjectionRequest $request)
    {
        TimelineService::createTimeLineActivities("Generate Land Use Charge Assessment Appeal Submission");
        return $this->landUserChargeService->forwardObjection($request);
    }
    
    public function inviteForMeeting(Request $request)
    {
        TimelineService::createTimeLineActivities("Generate Land Use Charge Assessment Appeal Meeting Invite");
        return $this->landUserChargeService->inviteForMeeting($request);
    }
    
    public function assessmentAppealsList(Request $request)
    {
        return $this->landUserChargeService->assessmentAppealsList($request);
    }
    
    public function assessmentAppealDetails(Request $request,$id)
    {
        return $this->landUserChargeService->assessmentAppealDetails($request,$id);
    }
    
    public function getAssessmentRecordsForObjectionApproval(Request $request)
    {
        return $this->landUserChargeService->getAssessmentRecordsForObjectionApproval($request);
    }
    
    public function approve(ApproveLandUseChargeObjectionRequest $request)
    {
        TimelineService::createTimeLineActivities("Generate Land Use Charge Assessment Appeal Approval");
        return $this->landUserChargeService->approve($request);
    }
}

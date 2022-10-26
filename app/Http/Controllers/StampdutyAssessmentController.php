<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateStampdutyAssessmentRequest;
use Illuminate\Http\Request;
use App\Services\StampdutyService;
use App\Services\TimelineService;

class StampdutyAssessmentController extends Controller
{
    public $stampdutyService ;
    public function __construct(StampdutyService $stampduty)
    {
        $this->stampdutyService= $stampduty;
    }

    public function getStamdutyDependencies(Request $request)
    {
        return $this->stampdutyService->getStamdutyDependencies($request);
    }

    public function generateAssessment(GenerateStampdutyAssessmentRequest $request){
      TimelineService::createTimeLineActivities("Generate Stamp Duty Tax Assessment");
      return $this->stampdutyService->generateAssessment($request);
    }

    public function getStampdutyAssessmentlist(Request $request)
    {
       return $this->stampdutyService->getStampdutyAssessmentlist($request);
    }

    public function getTaxpayerDetailsForAdminPortal(Request $request)
    {
      return $this->stampdutyService->getTaxpayerDetailsForAdminPortal($request);
    }

    public function getAssessmentRecords(Request $request,$id)
    {
        return $this->stampdutyService->getAssessmentRecords($request,$id);
    }

    public function getAssessmentRecordsForObjectionApproval(Request $request)
    {
      return $this->stampdutyService->getAssessmentRecordsForObjectionApproval($request);
    }
}

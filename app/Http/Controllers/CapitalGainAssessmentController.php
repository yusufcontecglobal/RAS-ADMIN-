<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateCapitalGainAsessmentRequest;
use App\Http\Requests\GenerateStampdutyAssessmentRequest;
use App\Services\CapitalGainService;
use App\Services\TimelineService;
use Illuminate\Http\Request;

class CapitalGainAssessmentController extends Controller
{
    public $capitalGainService;
    public function __construct(CapitalGainService $service)
    {
        $this->capitalGainService = $service;
    }

    public function generateCapitalGainAssessment(GenerateCapitalGainAsessmentRequest $request)
    {
        TimelineService::createTimeLineActivities("Capital Gain Assessment Generation Operation");
        return $this->capitalGainService->generateCapitalGainAssessment($request);
    }
    
    public function getCapitalGainAssessmentLists(Request $request)
    {
        return $this->capitalGainService->getCapitalGainAssessmentLists($request);
    }
    
    public function getCapitalGainAssessmentRecord(Request $request,$id)
    {
        return $this->capitalGainService->getCapitalGainAssessmentRecord($request,$id);
    }
    
    public function forwardObjection(Request $request)
    {
        TimelineService::createTimeLineActivities("Capital Gain Assessment Appeal Submission");
        return $this->capitalGainService->forwardObjection($request);
    }
    
    public function inviteForMeeting(Request $request)
    {
        TimelineService::createTimeLineActivities("Capital Gain Assessment Appeal Meeting Invite");
        return $this->capitalGainService->inviteForMeeting($request);
    }
    
    public function approveObjection(Request $request)
    {
        TimelineService::createTimeLineActivities("Capital Gain Assessment Appeal Approval");
      return $this->capitalGainService->approve($request);
    }

    public function assessmentAppealsList(Request $request)
    {
       return $this->capitalGainService->assessmentAppealsList($request);
    }

    public function getCapitalGainDependencies(Request $request)
    {
      return $this->capitalGainService->getCapitalGainDependencies($request);
    }

    public function capitalGainassessmentAppealDetail(Request $request,$id)
    {
        return $this->capitalGainService->assessmentAppealDetails($request,$id);
    }
}

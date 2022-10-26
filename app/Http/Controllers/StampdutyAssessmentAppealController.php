<?php

namespace App\Http\Controllers;

use App\Services\StampdutyService;
use App\Services\TimelineService;
use Illuminate\Http\Request;

class StampdutyAssessmentAppealController extends Controller
{
    public $stampdutyService;
    public function __construct(StampdutyService $service)
    {
        $this->stampdutyService = $service;
    }

    public function forwardObjection(Request $request)
    {
      TimelineService::createTimeLineActivities("Stamp Duty Assessment Objection Submission");
      return $this->stampdutyService->forwardObjection($request);
    }

    public function assessmentAppealsList(Request $request)
    {
      return $this->stampdutyService->assessmentAppealsList($request);
    }

    public function assessmentAppealDetails(Request $request, $id)
    {
      return $this->stampdutyService->assessmentAppealDetails($request, $id);
    }

    public function inviteForMeeting(Request $request)
    {
      TimelineService::createTimeLineActivities("Stamp Duty Assessment Appeal Meeting Invite");
      return $this->stampdutyService->inviteForMeeting($request);
    }
    
    public function invite(Request $request)
    {
      TimelineService::createTimeLineActivities("Stamp Duty Assessment Appeal Meeting Invite");
      return $this->stampdutyService->inviteForMeeting($request);
    }
    
    public function approve(Request $request)
    {
      TimelineService::createTimeLineActivities("Stamp Duty Assessment Appeal Approvala");
      return $this->stampdutyService->approve($request);
    }
}

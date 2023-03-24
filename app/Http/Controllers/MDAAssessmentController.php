<?php

namespace App\Http\Controllers;

use App\Http\Requests\MDAAssessmentRequest;
use App\Services\MDAServices;
use Illuminate\Http\Request;

class MDAAssessmentController extends Controller
{
    public $service;
    public function __construct(MDAServices $service)
    {
        $this->service = $service;
    }

    public function generateAssessment(MDAAssessmentRequest $request)
    {
        return $this->service->generateMDAAssessment($request);
    }
    
    public function getMDAsAssessments(Request $request)
    {
        return $this->service->getMDAsAssessments($request);
    }

    public function getMDAsAssessmentDetails(Request $request,$id)
    {
        return $this->service->getMDAsAssessmentDetails($request,$id);
    }

    public function forwardObjection(Request $request)
    {
        return $this->service->forwardObjection($request);
    }
    
    public function inviteForMeeting(Request $request)
    {
        return $this->service->inviteForMeeting($request);
    }

    public function getAssessmentAppealLists(Request $request)
    {
        return $this->service->assessmentAppealsList($request);
    }

    public function approve(Request $request)
    {
        return $this->service->approve($request);
    }

    public function assessmentAppealDetails(Request $request,$id)
    {
        return $this->service->assessmentAppealDetails($request,$id);
    }
    public function getAssessmentRecordsForObjectionApproval(Request $request)
    {
        return $this->service->getAssessmentRecordsForObjectionApproval($request);
    }
}

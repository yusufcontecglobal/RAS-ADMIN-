<?php

namespace App\Http\Controllers;

use App\Http\Requests\GenerateBusinessPremiseAssessementRequest;
use App\Http\Requests\GenerateBusinessPremiseBulkAssessmentRequest;
use App\Services\BusinessPremisesService;
use App\Services\TimelineService;
use Illuminate\Http\Request;

class BusinessPremiseAssessmentController extends Controller
{
    private $service ;
    public function __construct(BusinessPremisesService $service)
    {
         $this->service = $service;
    }
    public function generateBusinessSinglePremiseAssessment(GenerateBusinessPremiseAssessementRequest $request)
    {
      
      return $this->service->generateBusinessPremiseSingleAssessment($request);
    }

    public function getBusinessPremiseAssessmentLists(Request $request)
    {
        return $this->service->getBusinessPremiseAssessmentLists($request);
    }

    public function getBusinessesForBulkAssessmentGeneration(Request $request)
    {
      return $this->service->businessesForBulkAssessment($request);
    }

    public function generateBusinessPremiseBulkAssessment(GenerateBusinessPremiseBulkAssessmentRequest $request)
    {
      return $this->service->generateBusinessPremiseBulkAssessment($request);
    }

    public function getBusinessPremiseAssessmentRecords(Request $request,$id)
    {
      return $this->service->getBusinessPremiseAssessmentRecords($request,$id);
    }
}

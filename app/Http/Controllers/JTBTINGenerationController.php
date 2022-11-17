<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndividualBioDataUpdateRequest;
use App\Http\Requests\IndividualTINGenerationRequest;
use App\Http\Requests\NonIndividualTINGenerationRequest;
use App\Services\JTBTINGenerationService;
use Illuminate\Http\Request;

class JTBTINGenerationController extends Controller
{
    

    public function generateIndividualTIN(IndividualTINGenerationRequest $request)
    {
        return JTBTINGenerationService::individualTINGeneration($request);
    }
   
    public function generateNonIndividualTIN(NonIndividualTINGenerationRequest $request)
    {
        return JTBTINGenerationService::nonIndividualTINGeneration($request);
    }
    public function updateIndividualBioData(IndividualBioDataUpdateRequest $request)
    {
        return JTBTINGenerationService::updateIndividualBioData($request);
    }
}

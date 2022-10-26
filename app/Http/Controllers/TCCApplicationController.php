<?php

namespace App\Http\Controllers;

use App\Models\Test;
use App\Services\TCCService;
use Illuminate\Http\Request;

class TCCApplicationController extends Controller
{
    public $service;
    public function __construct(TCCService $service)
    {
        $this->service  = $service;
    }
    public function checkForEligibility(Request $request)
    {
        return $this->service->checkForEligibility($request);
    }

    public function applyForTCC(Request $request)
    {
        return $this->service->applyForTCC($request);
    }

    public function applicationStatusUpdate(Request $request)
    {
        return $this->service->applicationStatusUpdate($request);
    }

    public function applicationLists(Request $request)
    {
        return $this->service->applicationLists($request);
    }

    public function applicationDetails(Request $request, $id)
    {
        return $this->service->applicationDetails($request, $id);
    }

    public function approvedOrDeclinedApplicationLists(Request $request)
    {
        return $this->service->approvedOrDeclinedApplications($request);
    }

    public function downloadCertificate(Request $request)
    {
        return $this->service->downloadCertificate($request);
    }
    public function emailCertificate(Request $request)
    {
        return $this->service->emailCertificate($request);
    }
    public function getIncomeDetails(Request $request)
    {
        return $this->service->getIncomeDetailsForAParticularYear($request);
    }
}

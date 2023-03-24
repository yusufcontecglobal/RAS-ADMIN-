<?php

namespace App\Http\Controllers;

use App\Services\MDAServices;
use Illuminate\Http\Request;

class MDAReportsController extends Controller
{
    public $service;
    public function __construct(MDAServices $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        return $this->service->reportIndex($request);
    }

    public function reportByMDA(Request $request)
    {
        return $this->service->reportByMDA($request);
    }

}

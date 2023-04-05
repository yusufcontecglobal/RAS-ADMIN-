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

    public const PAYMENT_STATUS = [
      0 => ['value'=>0,'label'=>'Not Paid'],
      1 => ['value'=>1,'label'=>'Paid Fully'],
      2 => ['value'=>2,'label'=>'Partially Paid'],
    ];

    public function index(Request $request)
    {
        return $this->service->reportIndex($request);
    }

    public function getPaymentStatusList(Request $request)
    {
        return $this->service->paymentStatusList($request);
    }

    public function getMdaList(Request $request)
    {
        return $this->service->mdaList($request, true);
    }

    public function reportByMDA(Request $request)
    {
        return $this->service->reportByMDA($request);
    }

    public function showSingleMda(Request $request, $id)
    {
        return $this->service->showSingleMda($request, $id);
    }

    public function reportByAssessmentCollection(Request $request)
    {
        return $this->service->getReportByAssessmentCollection($request);
    }

    public function showSingleCollection(Request $request, $id)
    {
        return $this->service->showSingleCollection($request, $id);
    }

    public function reportByMdaAssessment(Request $request)
    {
        return $this->service->getReportByMdaAssessment($request);
    }

    public function showSingleMdaAssessment(Request $request, $id)
    {
        return $this->service->showSingleMdaAssessment($request, $id);
    }

    public function showSingleMdaAssessmentSubhead(Request $request, $mda_id, $mda_head_id)
    {
        return $this->service->showSingleMdaAssessmentSubhead($request, $mda_id, $mda_head_id);
    }

    public function showSingleMdaAssessmentSubheadItems(Request $request, $mda_id, $mda_head_id, $mda_subhead_id)
    {
        return $this->service->showSingleMdaAssessmentSubheadItems($request, $mda_id, $mda_head_id, $mda_subhead_id);
    }

    public function showSingleMdaAssessmentSubheadTransactions(Request $request, $mda_id, $mda_head_id, $mda_subhead_id, $item_id)
    {
        return $this->service->showSingleMdaAssessmentSubheadTransactions($request, $mda_id, $mda_head_id, $mda_subhead_id, $item_id);
    }

}

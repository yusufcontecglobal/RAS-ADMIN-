<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\Services\TCCService;
use Illuminate\Support\Facades\DB;
use App\User;
use App\Services\TimelineService;
use App\Models\TccApplicationTaxRecord;
use App\Models\TccApplicationTaxRecordDetail;
use App\Http\Requests\StoreTccApplicationTaxRecordRequest;
use Throwable;

class TCCApplicationTaxRecordController extends Controller
{
    /**
     * List tax records.
     *
     */
    public function taxRecords(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            // 'per_page' => ['nullable', 'integer'],
            'taxpayer_id' => ['required', 'string', 'exists:individuals']
        ]);

        try {

            $query = [
                ['tcc_application_tax_records.taxpayer_id', '=', $request->taxpayer_id],
            ];

            $taxRecords = TCCService::taxRecords($query)->get();

            $responseMessage = 'Tax records not found';
            if (count($taxRecords) > 0) {
                $responseMessage = 'Tax records found';
                $status = true;
                $responseData = [];
                $responseData['data'] = $taxRecords;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCApplicationTaxRecordController@taxRecords'));

        return response()->json($res);
    }
    /**
     * Store tax records.
     *
     */
    public function saveTaxRecords(StoreTccApplicationTaxRecordRequest $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $taxRecordData = DB::transaction(function () use ($request) {

                $timeLineAction = 'Created';

                if ($request->filled('tcc_application_tax_record_id')) {
                    $taxRecord = TccApplicationTaxRecord::find($request->tcc_application_tax_record_id);
                    TccApplicationTaxRecordDetail::where('tcc_application_tax_record_id', $taxRecord->id)->delete();
                    $timeLineAction = 'Updated';
                } else {
                    $taxRecord = $this->createTaxRecord($request);
                }

                $totalIncome = 0;
                $totalTaxDue = 0;
                $totalTaxPaid = 0;

                $totalRecords = count($request->tax_record_details);

                for ($i = 0; $i < $totalRecords; $i++) {
                    $taxRecordDetail = new TccApplicationTaxRecordDetail();

                    $taxRecordDetail->tcc_application_tax_record_id = $taxRecord->id;
                    $taxRecordDetail->business_id = $request->tax_record_details[$i]['business_id'];
                    $taxRecordDetail->total_income = $request->tax_record_details[$i]['total_income'];
                    $taxRecordDetail->total_tax_due = $request->tax_record_details[$i]['total_tax_due'];
                    $taxRecordDetail->total_tax_paid = $request->tax_record_details[$i]['total_tax_paid'];
                    $taxRecordDetail->taxpayer_id = $taxRecord->taxpayer_id;
                    $taxRecordDetail->tax_year = $taxRecord->tax_year;

                    $taxRecordDetail->save();

                    $totalIncome += $taxRecordDetail->total_income;
                    $totalTaxDue += $taxRecordDetail->total_tax_due;
                    $totalTaxPaid += $taxRecordDetail->total_tax_paid;
                }

                $taxRecord->total_income = $totalIncome;
                $taxRecord->total_tax_due = $totalTaxDue;
                $taxRecord->total_tax_paid = $totalTaxPaid;

                $taxRecord->save();

                $timeLineAction .= ' Tax Record - ID: ' . $taxRecord->id;

                TimelineService::createTimeLineActivities($timeLineAction);

                return $taxRecord->fresh();
            });

            if ($taxRecordData) {
                $taxRecordData->tax_record_details = TccApplicationTaxRecordDetail::where('tcc_application_tax_record_id', $taxRecordData->id)->get();
            }

            $responseData = $taxRecordData;
            $status = true;
            $responseMessage = 'Tax record changes saved.';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCApplicationTaxRecordController@saveTaxRecords'));

        return response()->json($res);
    }

    public function createTaxRecord(Request $request)
    {

        $taxRecord = new TccApplicationTaxRecord();
        $taxRecord->taxpayer_id = $request->taxpayer_id;
        $taxRecord->tax_year = $request->tax_year;
        $taxRecord->save();

        return $taxRecord->fresh();
    }
    /**
     * Get specific tax record details
     *
     */
    public function taxRecordDetails(Request $request, $id)
    {

        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;

        try {

            $responseData = DB::table('tcc_application_tax_record_details')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'tcc_application_tax_record_details.taxpayer_id')
                ->leftJoin('businesses', 'businesses.business_id', '=', 'tcc_application_tax_record_details.business_id')
                ->leftJoin('asset_types', 'asset_types.id', '=', 'businesses.asset_type_id') //??
                ->where('tcc_application_tax_record_details.tcc_application_tax_record_id', $id)
                ->select(
                    'tcc_application_tax_record_details.id',
                    'tcc_application_tax_record_details.tcc_application_tax_record_id',
                    'tcc_application_tax_record_details.business_id',
                    'tcc_application_tax_record_details.total_income',
                    'tcc_application_tax_record_details.total_tax_due',
                    'tcc_application_tax_record_details.total_tax_paid',
                    'tcc_application_tax_record_details.taxpayer_id',
                    'tcc_application_tax_record_details.tax_year',
                    'tcc_application_tax_record_details.created_at',

                    'individuals.id as individual_taxpayer_id',
                    'individuals.first_name',
                    'individuals.surname',

                    'businesses.id as business_primary_id',
                    'businesses.business_name',
                    'businesses.business_id',
                    'businesses.asset_type_id',

                    'asset_types.name as assetTypeName',
                )->get();

            if (!count($responseData)) {
                $responseMessage = 'Tax Record Details not found.';
            } else {
                $responseMessage = 'Tax Record Details found.';
                $status = true;
            }
        } catch (\Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCApplicationController@applicationDetails'));

        return response()->json($res);
    }
}

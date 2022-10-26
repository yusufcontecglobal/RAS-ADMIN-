<?php

namespace App\Http\Controllers;

use App\Models\AnnualReturnRecord;
use App\Models\AnnualReturn;
use App\Models\AnnualReturnSchedule;
use App\Models\AnnualReturnScheduleRecord;
use App\Models\Business;
use App\Models\Corporate;
use App\Models\Timeline;
use App\User;
use App\Services\AnnualReturnUtils;
use App\Services\AppHttpUtils;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * 
 * Handles CRUD operations for Annual Returns Assessment related actions
 */
class AnnualReturnController extends Controller
{

    /**
     * get list of annual returns and some associated data
     * 
     */
    public function list(Request $request)
    {
        $responseData = null; 
        $error = null;
        $status = false;
        $responseMessage = '';

        $corporateIds = [];
        
        $user = User::find(auth()->id());


        // For query filter
        if ($user->actingForCorporate()) {
            
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } else {
            if($user->hasRole('revenue_super_admin') ||  $user->hasRole('executive_chairman')) {
                $corporateIds = Corporate::pluck('id')->toArray();  
            } else {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
                $corporateIds = Corporate::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
            }
        }

        $request->validate([
            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'tax_year' => 'nullable|digits:4|integer|min:1900',
            'corporate_id' => 'nullable|integer|exists:corporates,id',

            // others
            'app_id' => 'nullable|integer|min:1',
            'tax_office_id' => 'nullable|integer',
        ]);

    
        // for filtering the queries
        $colEquals = $request->validate([
            'status' => 'nullable|integer|min:0',
            'revenue_board_approval_status' => 'nullable|integer|min:0|max:2'
        ]);

        // for filtering queries with sql LIKE
        $colLike = $request->validate([
            
        ]);

        try {
            $corporate = null;
            if($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $query = []; 

                if($request->tax_office_id) {
                    $query[] = ['corporates.tax_office_id', '=', $request->tax_office_id];
                }

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if($userInput === null) continue;

                    $query = array_merge($query, [
                        ['annual_return_assessments.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach($colLike as $safeTableCol => $userInput) {

                    if($userInput === null) continue;

                    $query = array_merge($query, [
                        ['annual_return_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                 // date filter
                 $monthQuery = [];
                 if($request->date_start && $request->date_end) {
                     $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);   
                     $dateStart = $dateStart->copy()->startOfDay();
                     $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end); 
                     $dateEnd = $dateEnd->copy()->endOfDay();
 
                     $monthQuery = [
                         ['annual_return_assessments.created_at', '>=', $dateStart],
                         ['annual_return_assessments.created_at', '<=', $dateEnd],
                     ];
                 }

                $yearQuery = [];
                if ($request->tax_year) {
                    
                    $dateStartTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateStart = $dateStartTemp->copy()->startOfYear();
                    $dateEndTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateEnd = $dateEndTemp->copy()->endOfYear();

                    $yearQuery = [
                        ['annual_return_assessments.due_date', '>=', $dateStart],
                        ['annual_return_assessments.due_date', '<=', $dateEnd],
                    ];
                }

                // filters that are not the table cols
                $queryUsers = [];
                if($request->app_id) {
                    $queryUsers = array_merge($queryUsers, [
                        ['users.application_id', '=', $request->app_id]
                    ]);
                }

                // filters that are not the table cols
                $businessIdQuery = [];
                if($request->business_id) {
                    $businessIdQuery = array_merge($businessIdQuery, [
                        ['businesses.business_id', '=', $request->business_id]
                    ]);
                }
                // filters that are not the table cols
                $businessNameQuery = [];
                if($request->business_name) {
                    $businessNameQuery = array_merge($businessNameQuery, [
                        ['businesses.business_name', '=', $request->business_name]
                    ]);
                }
                // find the annual returns, joining other required columns

                $annualReturns = DB::table('annual_return_assessments') 
                    ->leftJoin('corporates', 'corporates.id', '=', 'annual_return_assessments.corporate_id')
                    ->leftJoin('businesses', 'businesses.id', '=', 'annual_return_assessments.business_id')
                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'corporates.tax_office_id')
                    ->leftJoin('users', 'users.id', '=', 'annual_return_assessments.user_id')
                    ->whereIn('annual_return_assessments.corporate_id', $corporateIds)
                    ->where($query) // check for ambiguity
                    ->where($monthQuery)
                    ->where($yearQuery)
                    ->where($queryUsers)
                    ->where($businessIdQuery)
                    ->where($businessNameQuery)
                    ->select(
                        'annual_return_assessments.id',
                        'annual_return_assessments.corporate_id',
                        'annual_return_assessments.annual_tax_due',
                        'annual_return_assessments.expected_annual_tax',
                        'annual_return_assessments.under_remittance',
                        'annual_return_assessments.revenue_board_approval_status',

                        'annual_return_assessments.status',
                        'annual_return_assessments.created_at',
                        'annual_return_assessments.user_id',
                        'annual_return_assessments.due_date',

                        'annual_return_assessments.id as annual_return_id',
                        DB::raw('YEAR(annual_return_assessments.due_date) as year'),

                        'corporates.company_name',
                        'corporates.taxpayer_id',
                        'corporates.tax_office_id',

                        'businesses.business_name',
                        'businesses.id AS business_primary_id',
                        'businesses.business_id',
                        'businesses.business_address',

                        'tax_offices.name',
                        
                        'users.application_id',
                    )
                    ->groupBy('annual_return_assessments.id')
                    ->orderBy('annual_return_assessments.created_at', 'desc');

                    if($request->per_page) {
                        $annualReturns = $annualReturns->paginate((int)$request->per_page);
                        $responseData = $annualReturns;
                    } else {
                        $annualReturns = $annualReturns->get();
                        $responseData = [];
                        $responseData['data'] = $annualReturns;
                    }

                if ($annualReturns && $annualReturns->count() > 0) { // count method actually exists
                    $responseMessage = 'Annual returns found';
                } else {
                    $responseMessage = 'No annual returns found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Reassessments'));

        return response()->json($res);
    }
    
    /**
     * get resource collection of annual returns, with some relationships
     * 
     */
    public function index(Request $request)
    {
        $responseData = null; 
        $error = null;
        $status = false;
        $responseMessage = ''; 
        
        $corporateIds = null;

        $user = User::find(auth()->id());

        // filter query by corporate ID for corporate user
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } else {
            if($user->hasRole('revenue_super_admin')) {
                $corporateIds = Corporate::pluck('id')->toArray();  
            } else {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
                $corporateIds = Corporate::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
            }
        }

        $request->validate([
            'per_page' => 'nullable|integer',
        ]);

        // for filtering queries
        $colEquals = $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
        ]);

        // for filtering queries with sql LIKE
        $colLike = $request->validate([
            'user_id' => 'nullable|integer',
            'revenue_board_approval_status' => 'nullable|boolean',
            'status' => 'nullable|boolean',
            'annual_tax_due' => 'nullable|numeric',
            'annual_return_id' => 'nullable|integer',
        ]);

        $corporate = Corporate::find($request->corporate_id);

        try {

            $corporate = null;
            if ($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if(!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } 
            else {

                $query = [];

                foreach($colEquals as $safeTableCol => $userInput) {

                    if($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($colLike as $safeTableCol => $userInput) {

                    if($userInput === null) continue;
                    
                    $query = array_merge($query, [
                        [$safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                // find the records matching the query
                if($corporateIds) {
                    $annualReturns = AnnualReturn::where($query)
                        ->whereIn('corporate_id', $corporateIds)
                        ->with([
                            'business:id,business_id,business_name,business_address',
                            'annualReturnRecords'
                        ]);
                } else {
                    $annualReturns = AnnualReturn::where($query)
                        ->with([
                            'business:id,business_id,business_name,business_address',
                            'annualReturnRecords'
                        ]);
                }

                if($request->per_page) {
                    $annualReturns = $annualReturns->paginate((int)$request->per_page);
                    $responseData = $annualReturns;
                } else {
                    $annualReturns = $annualReturns->get();
                    $responseData = [];
                    $responseData['data'] = $annualReturns;
                }

                if ($annualReturns && $annualReturns->count() > 0) {
                    $responseMessage = 'annualReturns found';
                } else {
                    $responseMessage = 'No annual returns found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All AnnualReturns'));

        return response()->json($res);
    }

    /**
     * 
     * get the resource matching the id in the request
     * 
     */
    public function show(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        try {

            $corporate = Corporate::find($request->corporate_id);
            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {
                // get the corporate of the authenticated user
                // and find the annual return of interest            
                $annualReturn = AnnualReturn::where([
                    'id' => $id,
                    'corporate_id' => $request->corporate_id,
                ])->with([
                    'business:id,business_id,business_name,business_address',
                    'corporate'
                ])->first();

                if (!$annualReturn) {
                    $responseMessage = 'No such annual return for this organization';
                } else {

                    $annualReturnRecords = DB::table('annual_return_assessment_records')
                        ->leftJoin('annual_return_schedule_records', 'annual_return_schedule_records.taxpayer_id', '=', 'annual_return_assessment_records.taxpayer_id')
                        ->select(
                            'annual_return_assessment_records.id',
                            'annual_return_assessment_records.months',
                            'annual_return_schedule_records.taxpayer_id',
                            'annual_return_assessment_records.under_remittance',
                            'annual_return_assessment_records.expected_annual_tax',
                            'annual_return_assessment_records.annual_tax_paid',
                        'annual_return_assessment_records.total_annual_income as total_income', 
                         'annual_return_schedule_records.first_name', 'annual_return_schedule_records.middle_name', 'annual_return_schedule_records.surname', 'annual_return_schedule_records.designation', 'annual_return_schedule_records.nationality')
                        ->where('annual_return_id', $annualReturn->id)
                        ->where('annual_return_assessment_records.business_id', $annualReturn->business_id)
                        ->groupBy('annual_return_assessment_records.id')
                        ->get();

                    $annualReturn->annualReturnRecords = $annualReturnRecords;
                    $responseData = $annualReturn;
                    $responseMessage = 'Annual return found';
                    $status = true;
                }
            }
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All AnnualReturns'));

        return response()->json($res);
    }

    /**
     * 
     * create resource
     */
    public function store(Request $request)
    {
        // who is taking this action...
        // does the person have the right permissions
        $this->authorize('create', AnnualReturn::class);

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $amountReassessed =0;

        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        // validate input
        $request->validate([
            'due_date' => 'required|digits:4|integer|min:1900|max:'.(date('Y')+1),
            'corporate_id' => 'required|integer|exists:corporates,id',
            'business_id' => 'required|integer|exists:asset_taxpayer,business_id',
        ]);

        if($request->business_id && !AssetService::userAndBusinessBelongToSameTaxOffice($request->business_id)) {
            throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
        }

        $copyReqDueDate = $request->due_date;

        // Use transaction!
        DB::beginTransaction();

        try {
            $corporate = Corporate::find($request->corporate_id);
            $business = Business::find($request->business_id);


            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';

                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward Schedule'));

                return response()->json($res);
            }

            // parse data to format ok for comparison
            $carbonDueDate = new Carbon('last day of December ' . $request->due_date);
            $currentYear = new Carbon('first day of January now');

            if (!$currentYear->gt($carbonDueDate)) {
                $responseMessage = 'Annual returns must be for a previous year';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create AnnualReturn'));

                return response()->json($res);
            }

            $request->due_date = Carbon::parse($carbonDueDate)->endOfYear()->format('Y-m-d');

            // get the annual return schedule
            $annualReturnSchedule = AnnualReturnSchedule::where([
                'due_date' => $request->due_date,
                'corporate_id' => $request->corporate_id,
                'business_id' => $request->business_id,
            ])->first();

            // annual return already exist?
            $annualReturn = AnnualReturn::where([
                'due_date' => $request->due_date,
                'corporate_id' => $request->corporate_id,
                'business_id' => $request->business_id,
            ])->first();
            
            // if exists
            if ($annualReturn) {
                $responseMessage = 'Annual return assessment already generated for this corporate for due date ' . $request->due_date;
            }
            // check that the annual return exists. neccessary?
            elseif (!$annualReturnSchedule) {
                $responseMessage = "No annual return schedule created for $business->business_name for $copyReqDueDate";
            }
            // can generate new annualReturn
            else {
                // get annual return schedule records
                // $annualReturnScheduleRecords = AnnualReturnScheduleRecord::where(
                    // ['annual_return_schedule_id'=>$annualReturnSchedule->id]
                // )->get();
                $annualReturnScheduleRecords = $annualReturnSchedule->annualReturnScheduleRecords;
                if (!$annualReturnScheduleRecords || $annualReturnScheduleRecords->count() < 1) {
                    $responseMessage = "No such annual return schedule records found for $business->business_name";
                } else {

                    $annualReturnId = TokenGenerator::makeAssessmentId();

                    $data = [
                        'corporate_id' => $request->corporate_id,
                        'business_id' => $request->business_id,
                        'user_id' => auth()->id(),
                        'due_date' => $request->due_date,
                        'annual_return_id' => $annualReturnId,
                        'schedule_id' => $annualReturnSchedule->id
                    ];

                    // create annualReturn assessment
                    $annualReturn = AnnualReturn::create($data);
                    // return $annualReturn;

                    $annualTaxDue = 0;

                    // create annual return records
                    foreach ($annualReturnScheduleRecords as $scheduleRecord) {
                        $amountReassessed += $scheduleRecord->expected_annual_tax;
                        $remittance = $scheduleRecord->expected_annual_tax - $scheduleRecord->annual_tax_paid;
                        $annualReturnRecordItem = [
                            // identifiers
                            'employee_id' => $scheduleRecord->employee_id,
                            'taxpayer_id' => $scheduleRecord->taxpayer_id,
                            'annual_return_id' => $annualReturn->id,

                            // money
                            // 'monthly_income' => $scheduleRecord->monthly_income,
                            'annual_gross_income' => $scheduleRecord->annual_gross_income,
                            'annual_tax_paid' => $scheduleRecord->annual_tax_paid,
                            'months' => $scheduleRecord->months,
                            'business_id' => $scheduleRecord->business_id,
                            'expected_annual_tax' => $scheduleRecord->expected_annual_tax,
                            'expected_monthly_tax' => $scheduleRecord->expected_monthly_tax,
                            'total_annual_income' => $scheduleRecord->total_income,
                            'total_monthly_income' => $scheduleRecord->total_income / $scheduleRecord->months,
                            'annual_total_relief' => $scheduleRecord->annual_total_relief,
                            'monthly_total_relief' => $scheduleRecord->monthly_total_relief,
                            'under_remittance'  => $remittance                         
                        ];

                        AnnualReturnRecord::create($annualReturnRecordItem);

                        $annualTaxDue += $scheduleRecord->annual_tax_paid;
                    }

                    // update annualReturn
                    $underRemittance = $amountReassessed - $annualTaxDue;
                    $annualReturn->annual_tax_due = $annualTaxDue;
                    $annualReturn->expected_annual_tax = $amountReassessed;
                    $annualReturn->under_remittance = $underRemittance;
                    $annualReturn->save();

                    // update annual return assessment status for this schedule
                    $annualReturnSchedule->annual_return_assessment_status = 1;
                    $annualReturnSchedule->save();

                    // commit
                    DB::commit();

                    $responseData = $annualReturn;
                    $responseMessage = 'Annual return created.';
                    $status = true;

                    // review and issue reassessment if
                    $autoGenerateReassessment = AnnualReturnUtils::autoGenerateReassessment($annualReturn->id);
                    
                    if($autoGenerateReassessment['status']) {
                        $responseMessage .= ' ' . $autoGenerateReassessment['message'];
                    }
                }
            }
        } catch (Throwable $e) {
            
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create AnnualReturn'));

        return response()->json($res);
    }

    /**
     * 
     * Approve annual return
     * 
     */
    public function approve(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        $request->validate([
            'id' => 'required|integer|exists:annual_return_assessments,id',
            'corporate_id' => 'required|integer|exists:corporates,id',
            'business_id' => 'required|integer|exists:businesses,id',
        ]);

        try {

            $corporate = Corporate::find($request->corporate_id);

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $annualReturn = AnnualReturn::where([
                    'id' => $request->id,
                    'corporate_id' => $request->corporate_id,
                    'business_id' => $request->business_id,
                ])->first();

                if (!$annualReturn) {
                    $responseMessage = 'No such annual return for this organization';
                } elseif ($annualReturn->revenue_board_approval_status == AnnualReturn::APPROVED) {
                    $responseMessage = 'This annual return is already generated and also approved.';
                } else {

                    $annualReturn->revenue_board_approval_status = AnnualReturn::APPROVED;
                    $annualReturn->save();
                    $responseData = $annualReturn->fresh();

                    $responseMessage = 'Annual return approved';
                    $status = true;
                }
            }
        } catch (Throwable $e) {

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create AnnualReturn'));

        return response()->json($res);
    }
}

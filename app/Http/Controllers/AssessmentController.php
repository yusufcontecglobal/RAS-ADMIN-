<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssessmentRecord;
use App\Models\AssetTaxpayer;
use App\Models\Business;
use App\Models\Corporate;
use App\Models\EloquentDummyModel;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleRecord;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
use App\Services\EmailUtils;

/**
 * 
 * Handles CRUD operations for Assessment related actions
 */
class AssessmentController extends Controller
{

    /**
     * get all resource collection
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

        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } else {
            if($user->hasRole('revenue_super_admin') || $user->hasRole('executive_chairman')) {
                $corporateIds = Corporate::pluck('id')->toArray();  
            } else {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
                $corporateIds = Corporate::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
            }
        }

        // query filter
        $query = [];
        if($request->payment_status === -1 || $request->payment_status === '-1') {
            $query = [
                ['invoices.payment_status', '=', null],
            ];
            $request->merge([
                'payment_status' => null,
            ]);
        } 
        elseif($request->payment_status === 0 || $request->payment_status === '0') {
            $query = [
                ['invoices.payment_status', '=', 0],
                ['invoices.payment_status', '!=', null],
            ];
            $request->merge([
                'payment_status' => null,
            ]);
        }
        elseif($request->payment_status === 1 || $request->payment_status === '1') {
            $query = [
                ['invoices.payment_status', '=', 1],
                ['invoices.payment_status', '!=', null],
            ];
            $request->merge([
                'payment_status' => null,
            ]);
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
            'user_id' => 'nullable|integer',
            'status' => 'nullable|integer|min:0',
            'payment_status' => 'nullable|integer|min:-1',
        ]);

        // for filtering the queries
        $colLike = $request->validate([
            'monthly_tax_due' => 'nullable|numeric',
        ]);

        // for filtering the queries
        $invoiceColLike = $request->validate([
            'invoice_number' => 'nullable|string',
        ]);

        // for filtering the queries
        $corporateColLike = $request->validate([
            'company_name' => 'nullable|string',
        ]);

        try {

            $corporate = null;
            if ($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if ((!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                if($request->tax_office_id) {
                    $query[] = ['corporates.tax_office_id', '=', $request->tax_office_id];
                }

                foreach ($colEquals as $safeTableCol => $userInput) {
                    if($userInput === null) continue;
                    $query = array_merge($query, [
                        ['monthly_assessments.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($colLike as $safeTableCol => $userInput) {
                    if($userInput === null) continue;
                    $query = array_merge($query, [
                        ['monthly_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                foreach ($invoiceColLike as $safeTableCol => $userInput) {
                    if($userInput === null) continue;
                    $query = array_merge($query, [
                        ['invoices.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                foreach ($corporateColLike as $safeTableCol => $userInput) {
                    if($userInput === null) continue;
                    $query = array_merge($query, [
                        ['corporates.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                // date filter
                $monthQuery = [];
                if ($request->date_start && $request->date_end) {

                    $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_start);
                    $dateStart = $dateStartTemp->copy()->startOfDay();
                    $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_end);
                    $dateEnd = $dateEndTemp->copy()->endOfDay();

                    $monthQuery = [ // specify table name to avoid ambiguity
                        ['monthly_assessments.created_at', '>=', $dateStart],
                        ['monthly_assessments.created_at', '<=', $dateEnd],
                    ];
                }

                $yearQuery = [];
                if ($request->tax_year) {
                    
                    $dateStartTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateStart = $dateStartTemp->copy()->startOfYear();
                    $dateEndTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateEnd = $dateEndTemp->copy()->endOfYear();

                    $yearQuery = [ // specify table name to avoid ambiguity
                        ['monthly_assessments.due_date', '>=', $dateStart],
                        ['monthly_assessments.due_date', '<=', $dateEnd],
                    ];
                }

                // filters that are not the table cols
                $userQuery = [];
                if($request->app_id) {
                    $userQuery = array_merge($userQuery, [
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

                // order by unsettled assessments by default
                $orderByCol = 'monthly_assessments.created_at';
                $orderByOrder = 'desc';
                if(!$request->has('payment_status')) {
                    $orderByCol = 'invoices.payment_status';
                    $orderByOrder = 'asc';
                }

                $assessments = DB::table('monthly_assessments')
                    ->leftJoin('corporates', 'corporates.id', '=', 'monthly_assessments.corporate_id')
                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'corporates.tax_office_id') // NB
                    ->leftJoin('invoices', 'invoices.assessment_id', '=', 'monthly_assessments.id')
                    ->leftJoin('users', 'users.id', '=', 'monthly_assessments.user_id')
                    ->leftJoin('monthly_assessment_records', 'monthly_assessment_records.assessment_id', '=', 'monthly_assessments.id') 
                    ->leftJoin('businesses', 'businesses.id', 'monthly_assessments.business_id')
                    ->leftJoin('employees', 'employees.business_id', 'businesses.id')
                    ->whereIn('monthly_assessments.corporate_id', $corporateIds)
                    ->where($query) // check for ambiguity
                    ->where($monthQuery)
                    ->where($yearQuery)
                    ->where($userQuery)
                    ->where($businessIdQuery)
                    ->where($businessNameQuery)
                    ->select(
                        'monthly_assessments.id',
                        'businesses.business_name',
                        'businesses.business_id',
                        'businesses.id AS business_primary_id',
                        'monthly_assessments.assessment_id',
                        'monthly_assessments.due_date',
                        'monthly_assessments.corporate_id',
                        'monthly_assessments.monthly_tax_due',
                        'monthly_assessments.amount_paid',
                        'monthly_assessments.status',
                        'monthly_assessments.created_at',
                        'monthly_assessments.updated_at',

                        'corporates.company_name',
                        'corporates.taxpayer_id',
                        'corporates.tax_office_id',

                        'tax_offices.name',

                        'invoices.invoice_number',
                        'invoices.amount_due as invoice_amount_due',
                        'invoices.amount_paid as invoice_amount_paid',
                        'invoices.payment_status',

                        DB::raw('count(distinct employees.id) as employees_count'),

                        'users.application_id'
                    );

                    if($request->filled("month")){
                        $assessments = $assessments->whereMonth('due_date',"=",$request->month);
                    }
                  $assessments = $assessments->groupBy('monthly_assessments.assessment_id')
                    ->orderBy($orderByCol, $orderByOrder)
                    ->orderBy('monthly_assessments.created_at', 'desc');

                if($request->per_page) {
                    $assessments = $assessments->paginate((int)$request->per_page);
                    $responseData = $assessments;
                } else {
                    $assessments = $assessments->get();
                    $responseData = [];
                    $responseData['data'] = $assessments;
                }
                
                if ($assessments && $assessments->count() > 0) {
                    $responseMessage = 'Assessments found';

                    $status = true;
                } else {
                    $status = true;
                    $responseMessage = 'No assessments found';
                }

                
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Assessments'));

        return response()->json($res);
    }

    /**
     * get resource collection by corporate
     * 
     */
    public function index(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $corporateIds = [];

        $user = User::find(auth()->id());

        // for this user, get only information for their organization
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
                $corporateIds = Corporate::where('tax_office_id', $user->tax_office_id)
                                ->pluck('id')
                                ->toArray();
            }
        }

        $request->validate([
            'per_page' => 'nullable|integer',
        ]);

        // for filtering the queries
        $colEquals = $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
            'business_id' => 'nullable|integer|exists:businesses,id',
            'status' => 'nullable|integer|min:0',
        ]);

        // for filtering the queries
        $colLike = $request->validate([
            'user_id' => 'nullable|integer',
            'due_date' => 'nullable|date_format:Y-m',
            
            'monthly_tax_due' => 'nullable|numeric',
            'payment_status' => 'nullable|boolean',
        ]);

        try {

            $corporate = null;
            if ($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $query = [];

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if($userInput === null) continue;

                    $query = array_merge($query, [
                        ['monthly_assessments.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($colLike as $safeTableCol => $userInput) {

                    if($userInput === null) continue;
                    
                    $query = array_merge($query, [
                        ['monthly_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                // date filter
                $monthQuery = [];
                if ($request->date_start && $request->date_end) {

                    $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);
                    $dateStart = $dateStart->copy()->startOfDay();
                    $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end);
                    $dateEnd = $dateEnd->copy()->endOfDay();

                    $monthQuery = [
                        ['monthly_assessments.updated_at', '>=', $dateStart],
                        ['monthly_assessments.updated_at', '<=', $dateEnd],
                    ];
                }

                $assessments = DB::table('monthly_assessments')
                    ->leftJoin('corporates', 'corporates.id', '=', 'monthly_assessments.corporate_id')
                    ->leftJoin('businesses', 'businesses.id', '=', 'monthly_assessments.business_id')
                    ->leftJoin('invoices', 'invoices.assessment_id', '=', 'monthly_assessments.id')
                    ->leftJoin('users', 'users.id', '=', 'monthly_assessments.user_id')
                    ->leftJoin('monthly_assessment_records', 'monthly_assessment_records.assessment_id', '=', 'monthly_assessments.id') 
                    ->leftJoin('employees', 'employees.business_id', 'businesses.id')
                    ->where($query)
                    ->where($monthQuery)
                    ->select(
                        'monthly_assessments.*',
            
                        'corporates.company_name',
                        'corporates.taxpayer_id',
                        'corporates.tax_office_id',
                        'businesses.business_name',
                        'invoices.invoice_number',
                        'invoices.amount_due as invoice_amount_due',
                        'invoices.amount_paid as invoice_amount_paid',

                        DB::raw('count(distinct employees.id) as employees_count'),

                        'users.application_id'
                    )
                    ->groupBy('monthly_assessments.assessment_id')
                    ->orderBy('monthly_assessments.created_at', 'desc');

                // find the records matching the query
                if ($corporateIds) {
                    
                    $assessments->whereIn('monthly_assessments.corporate_id', $corporateIds);
                        
                }


                if($request->per_page) {
                    $assessments = $assessments->latest()->paginate((int)$request->per_page);
                    $responseData = $assessments;
                } else {
                    $assessments = $assessments->latest()->get();
                    $responseData = [];
                    $responseData['data'] = $assessments;
                }                

                if ($assessments && $assessments->count() > 0) {
                    $responseMessage = 'Assessments found';
                } else {
                    $responseMessage = 'No assessments found';
                }

                $status = true;
            }
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Assessments'));

        return response()->json($res);
    }

    /**
     * 
     * get the resource matching the id in the request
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
            
            // get the corporate of the authenticated user
            // and find the assessment of interest

            $corporate = Corporate::find($request->corporate_id);
            $assessment = Assessment::where([
                'id' => $id,
                'corporate_id' => $request->corporate_id,
                'business_id' => $request->business_id,
            ])
            ->with([
                'invoice', 
                'corporate',
                'business',
            ])
            ->first();

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } 
            elseif(!$assessment) {
                $responseMessage = 'No such assessment for your organization';
            }
            else {
               

                $monthlySchedule = Schedule::find($assessment->monthly_schedule_id);

                $assessmentRecordData = DB::table('monthly_assessment_records')
                // ->leftJoin('monthly_assessment_records', 'monthly_assessment_records.employee_id', 'monthly_schedule_records.employee_id')
                ->leftJoin('employees', 'employees.id', 'monthly_assessment_records.employee_id')
                // ->where('monthly_schedule_records.schedule_id', $monthlySchedule->id)
                ->where('monthly_assessment_records.assessment_id', $assessment->id)
                // ->where('employees.corporate_id', $request->corporate_id)
                // ->where('employees.business_id', $request->business_id)
                ->select(
                    'monthly_assessment_records.*',
                    'employees.id as employee_id',
                    'employees.first_name',
                    'employees.last_name',
                    'employees.taxpayer_id',
                    'employees.nhis',
                    'employees.nhf',
                    'employees.pension',
                    'employees.cra',
                    'employees.life_assurance',
                    'employees.total_income',
                )
                ->groupBy('monthly_assessment_records.id')
                ->get();
                // $assessmentRecordData = DB::table('monthly_schedule_records')
                //                     ->leftJoin('monthly_assessment_records', 'monthly_assessment_records.employee_id', 'monthly_schedule_records.employee_id')
                //                     ->leftJoin('employees', 'employees.id', 'monthly_assessment_records.employee_id')
                //                     ->where('monthly_schedule_records.schedule_id', $monthlySchedule->id)
                //                     ->where('monthly_assessment_records.assessment_id', $assessment->id)
                //                     ->where('employees.corporate_id', $request->corporate_id)
                //                     ->where('employees.business_id', $request->business_id)
                //                     ->select(
                //                         'monthly_assessment_records.*',
                //                         'employees.id as employee_id',
                //                         'employees.first_name',
                //                         'employees.last_name',
                //                         'employees.taxpayer_id',
                //                         'monthly_schedule_records.nhis',
                //                         'monthly_schedule_records.nhf',
                //                         'monthly_schedule_records.pension',
                //                         'monthly_schedule_records.cra',
                //                         'monthly_schedule_records.life_assurance',
                //                         'monthly_schedule_records.total_income',
                //                     )
                //                     ->groupBy('monthly_schedule_records.id')
                //                     ->get();

                if(!$assessment->schedule) {
                    $assessment->schedule = new EloquentDummyModel();
                }
                $assessment->schedule->schedule_records = $assessmentRecordData;
                

                if (!$assessment) {
                    $responseMessage = 'No such assessment for your organization';
                } else {
                    $responseData = $assessment;
                    $responseMessage = 'assessment found';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get an Assessment'));

        return response()->json($res);
    }

    /**
     * 
     * create resource
     * 
     */
    public function store(Request $request)
    {

        // who is taking this action...
        // does the person have the permissions
        $this->authorize('create', Assessment::class);

        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        // validate input
        $request->validate([
            'due_date' => 'required|date_format:Y-m|before_or_equal:now',
            'corporate_id' => 'required|integer|exists:corporates,id',
            'business_id' => 'required|integer|exists:businesses,id',
        ]);

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $corporate = Corporate::find($request->corporate_id);
            $business = Business::find($request->business_id);
          //check for corporate active status
            if($corporate && $corporate->active_status == AssetTaxpayer::TAXPAYER_INACTIVE){
                
                $responseMessage = 'The selected corporate is not active';
    
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward Schedule'));
                return response()->json($res);
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';

                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward Schedule'));

                return response()->json($res);
            }

            // parse data to format ok for comparison
            $request->due_date = Carbon::parse($request->due_date)->endOfMonth()->format('Y-m-d');

            // get the schedule
            $schedule = Schedule::where([
                'due_date' => $request->due_date,
                'corporate_id' => $request->corporate_id,
                'business_id' => $request->business_id,
            ])->first();

            // assessment already exist?
            $assessment = Assessment::where([
                'due_date' => $request->due_date,
                'corporate_id' => $request->corporate_id,
                'business_id' => $request->business_id,
            ])->first();

            // if exists
            if ($assessment) {
                $responseMessage = Carbon::parse($assessment->due_date)->format('F Y') . ' Paye assessment has previously been generated.';
            }

            // check that the schedule exists. neccessary?
            elseif (!$schedule) {
                $responseMessage = "No such schedule for Business $business->business_name for Corporate $corporate->company_name for due date $request->due_date";
            } 
            // You can't edit schedule for different platform
            elseif ($schedule && $schedule->created_by_app_id !== $user->application_id) {
                $responseMessage = 'The schedule for corporate ' . $corporate->taxpayer_id . ' was created from a different platform, hence, you cannot edit it.';
            }
            elseif ($schedule && $schedule->forwarded_to === Role::TO_EDITOR) { // schedule is with editor
                $responseMessage = 'This schedule was forwarded to editor.';
            } else { // can generate new assessment

                // get the schedule records
                $scheduleRecords = $schedule->scheduleRecords;
                if (!$scheduleRecords || $scheduleRecords->count() < 1) {
                    $responseMessage = 'No schedule data found for this due date';
                } else {

                    $assessmentId = TokenGenerator::makeAssessmentId();

                    $data = [
                        'corporate_id' => $request->corporate_id,
                        'business_id' => $request->business_id,
                        'user_id' => auth()->id(),
                        'due_date' => $request->due_date,
                        'assessment_id' => $assessmentId,
                        'monthly_schedule_id' => $schedule->id
                    ];

                    DB::beginTransaction();

                    try {

                        // create assessment
                        $assessment = Assessment::create($data);
                        $monthlyTaxDue = 0;

                        // create assessment records
                        foreach ($scheduleRecords as $scheduleRecord) {

                            $assessmentUtils = new AssessmentUtils($scheduleRecord);

                            $due = $assessmentUtils->getMontlyTaxDue();
                            $monthlyTaxDue += $due;

                            $assessmentRecordItem = [
                                // identifiers
                                'employee_id' => $scheduleRecord->employee_id,
                                'assessment_id' => $assessment->id,

                                // money
                                'gross_income' => $scheduleRecord->gross_income,

                                // calculated values
                                'nontaxable_income' => $assessmentUtils->getNonTaxableIncome(),
                                'taxable_income' => $assessmentUtils->getTaxableIncome(),
                                'monthly_tax_due' => $due,
                            ];

                            AssessmentRecord::create($assessmentRecordItem);
                        }

                        // update assessment
                        $assessment->monthly_tax_due = $monthlyTaxDue;
                        $assessment->save();

                        // update schedule status
                        $schedule->assessment_status = 1;
                        $schedule->save();

                        DB::commit();

                    } catch (\Throwable $e) {
                        DB::rollback();
                        throw $e;
                    }

                    $responseData = Assessment::where([
                        'id' => $assessment->id,
                        'corporate_id' => $assessment->corporate_id,
                        'business_id' => $assessment->business_id,
                    ])->with('corporate', 'assessmentRecords')->first();

                    $responseMessage = 'Assessment generated.';

                    $status = true;
                }
            }
        } catch (Throwable $e) {

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Assessment'));

        return response()->json($res);
    }
    
    /**
     * 
     * update resource
     */
    public function update(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $assessment = null;

        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        // validate assessment id to edit
        $request->validate([
            'id' => 'required|integer|exists:assessments,id',
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        try {

            $corporate = Corporate::find($request->corporate_id);
            
            //check for corporate active status
            if($corporate && $corporate->active_status == AssetTaxpayer::TAXPAYER_INACTIVE){
                
                $responseMessage = 'The selected corporate is not active';
    
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward Schedule'));
                return response()->json($res);
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {
                // get assessment
                $corporate = $corporate->corporate;
                if ($corporate && $corporate->assessments) {
                    $assessment = $corporate->assessments->find($request->id);
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        if (!$assessment) {
            $responseMessage = 'No such assessment in your organization';
        } else {
            // validate input
            $validatedData = $request->validate([
                'due_date' => 'required|date_format:Y-m|before_or_equal:now',
            ]);
        }

        if ($assessment) {
            $this->authorize('update', $assessment);

            // update assessment
            $responseData = $assessment->update($validatedData);

            $responseMessage = 'Assessment updated';
            $status = true;
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Assessment'));

        return response()->json($res);
    }

    /**
     * 
     * delete resource matching the id
     * 
     */
    public function destroy(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            // get assessment 
            $assessment = Assessment::find($id);

            if (!$assessment) {
                $responseMessage = 'No such assessment';
            } else {
                $assessment->delete();
                $responseMessage = 'resource deleted';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Delete Assessment'));

        return response()->json($res);
    }

    public function pendingAssessmentPaymentNotification(Request $request)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        // Query for unique email of corporates that are yet to pay

        try {
            $corporateDetails = DB::table('monthly_assessments')
                ->join('corporates', 'monthly_assessments.corporate_id', '=', 'corporates.id')
                ->distinct('corporates.email')
                ->where('monthly_assessments.payment_status', '0')
                ->pluck('corporates.company_name', 'corporates.email');

            if ($corporateDetails->count() < 1) {
                $responseMessage = "No pending assessment";
            } else {

                foreach ($corporateDetails as $email => $companyName) {

                    $email = $email;
                    $companyName = $companyName;
                    $sendEmail = EmailUtils::sendEmail(
                        config('mail.from.address'),
                        $email,
                        'pending-payment-notification',
                        [
                            'name' => $companyName,
                            'link_notification_options' =>  url(config('const.appHomeUrl')),
                            'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                            'image_1' => 'images/email/logo.jpg',
                            'image_2' => 'images/email/banner.jpg'
                        ]
                    );
                }


                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage = "Email not sent";
                    if(isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $status = true;
                    $response = "success";
                    $responseMessage = 'Notification sent';
                }
            }
        } catch (Throwable $e) {
            $status = false;
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Pending Assessment Notification Payment'));

        return response()->json($res);
    }
}

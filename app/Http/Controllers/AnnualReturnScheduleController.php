<?php

namespace App\Http\Controllers;

use App\Events\AnnualReturnScheduleEvent;
use App\Imports\AnnualReturnUploadImport;
use App\Models\AnnualReturn;
use App\Models\Employee;
use App\Models\AnnualReturnSchedule;
use App\Models\AnnualReturnScheduleComment;
use App\Models\AnnualReturnScheduleRecord;
use App\Models\AnnualReturnUpload;
use App\Models\AssetTaxpayer;
use App\Models\Business;
use App\Models\Corporate;
use App\Models\Individual;
use App\Models\Role;
use App\Models\ScheduleJobData;
use App\Models\ScheduleJobDataList;
use App\Models\ScheduleTypes;
use App\Models\Timeline;
use App\User;
use App\Services\AnnualReturnUtils;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\AssetService;
use App\Services\AuthUitls;
use App\Services\EmployeeService;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * 
 * Handles CRUD operations for Annual returns schedule related actions
 */
class AnnualReturnScheduleController extends Controller
{

    /**
     * get resource collection
     * 
     */
    public function index(Request $request)
    { 

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if ($user->actingForRevenue()) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'per_page' => 'nullable|integer',
        ]);

        // for filtering the queries
        $colEquals = $request->validate([
            'business_id' => 'nullable|integer',
        ]);

        $colLike = $request->validate([
            'due_date' => 'nullable|date_format:Y-m',
            "date_forwarded" => 'nullable|date_format:Y-m',
        ]);

        $corporate = Corporate::find($request->corporate_id);

        try {
            if (!$user->actingForCorporate() && !$user->actingForRevenue()) {
                $responseMessage = "You don't have the right permissions to query employee list.";
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = "The selected corporate does not belong to your tax office.";
            } else {

                // for query filter
                $query = [
                    ['corporate_id', '=', $request->corporate_id],
                    ['created_by_app_id', '=', $user->application_id],
                ];

                foreach ($colEquals as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;
                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput],
                    ]);
                }
                foreach ($colLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;
                    $query = array_merge($query, [
                        [$safeTableCol, 'LIKE', '%' . $userInput . '%'],
                    ]);
                }

                $annualReturnSchedules = AnnualReturnSchedule::where($query)->with([
                    'business:id,business_id,business_name,business_address',
                    'annualReturnScheduleRecords',
                ]);

                if($request->per_page) {
                    $annualReturnSchedules = $annualReturnSchedules
                                ->orderBy('annual_return_schedules.created_at', 'desc')
                                ->paginate((int)$request->per_page);
                    $responseData = $annualReturnSchedules;
                } else {
                    $annualReturnSchedules = $annualReturnSchedules
                                ->orderBy('annual_return_schedules.created_at', 'desc')
                                ->get();
                    $responseData = [];
                    $responseData['data'] = $annualReturnSchedules;
                }

                if ($annualReturnSchedules && $annualReturnSchedules->count() > 0) {
                    $responseMessage = 'Annual return schedules found';
                } else {
                    $responseMessage = 'No annual return schedules found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All AnnualReturnSchedules'));

        return response()->json($res);
    }

    /**
     * get Annual Return collection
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
        // for this user, get only information for their organization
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

        $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
            'per_page' => 'nullable|integer',
            'tax_year' => 'nullable|digits:4|integer|min:1900',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',

            // others
            'app_id' => 'nullable|integer|min:1',
            'tax_office_id' => 'nullable|integer',
        ]);

        // for filtering queries
        $colEquals = $request->validate([
            'business_id' => 'nullable|integer',
        ]);

        $colLike = $request->validate([
            'due_date' => 'nullable|date_format:Y-m',
            "date_forwarded" => 'nullable|date_format:Y-m',
        ]);

        if($request->business_id && !AssetService::userAndBusinessBelongToSameTaxOffice($request->business_id)) {
            throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA);
        }

        try {

            $corporate = null;
            if ($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $query = [
                    ['annual_return_schedules.created_by_app_id', '=', $user->application_id],
                ];

                if($request->tax_office_id) {
                    $query[] = ['corporates.tax_office_id', '=', $request->tax_office_id];
                }

                foreach ($colEquals as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;
                    $query = array_merge($query, [
                        ['annual_return_schedules.' . $safeTableCol, '=', $userInput],
                    ]);
                }
                foreach ($colLike as $safeTableCol => $userInput) {
                    if ($userInput === null) continue;
                    $query = array_merge($query, [
                        ['annual_return_schedules.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
                    ]);
                }

                // date filter
                $monthQuery = [];
                if ($request->date_start && $request->date_end) {

                    $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_start);
                    $dateStart = $dateStartTemp->copy()->startOfDay();
                    $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_end);
                    $dateEnd = $dateEndTemp->copy()->endOfDay();

                    $monthQuery = [
                        ['annual_return_schedules.created_at', '>=', $dateStart],
                        ['annual_return_schedules.created_at', '<=', $dateEnd],
                    ];
                }

                $yearQuery = [];
                if ($request->tax_year) {

                    $dateStartTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateStart = $dateStartTemp->copy()->startOfYear();
                    $dateEndTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateEnd = $dateEndTemp->copy()->endOfYear();

                    $yearQuery = [
                        ['annual_return_schedules.due_date', '>=', $dateStart],
                        ['annual_return_schedules.due_date', '<=', $dateEnd],
                    ];
                }

                // filters that are not the table cols
                $queryUsers = [];
                if ($request->app_id) {
                    $queryUsers = array_merge($queryUsers, [
                        ['users.application_id', '=', $request->app_id]
                    ]);
                }

                $schedules = DB::table('annual_return_schedules')
                    ->leftJoin('corporates', 'corporates.id', '=', 'annual_return_schedules.corporate_id')
                    ->leftJoin('businesses', 'businesses.id', '=', 'annual_return_schedules.business_id')
                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'corporates.tax_office_id')
                    ->leftJoin('annual_return_schedule_records', 'annual_return_schedule_records.annual_return_schedule_id', '=', 'annual_return_schedules.id')
                    ->leftJoin('annual_return_assessments', 'annual_return_assessments.schedule_id', '=', 'annual_return_schedules.id')
                    ->leftJoin('users', 'users.id', '=', 'annual_return_schedules.user_id')
                    ->whereIn('annual_return_schedules.corporate_id', $corporateIds)
                    ->where($query) // check for ambiguity
                    ->where($monthQuery)
                    ->where($yearQuery)
                    ->where($queryUsers)
                    ->select(
                        'annual_return_schedules.id',
                        'annual_return_schedules.due_date',
                        'annual_return_schedules.corporate_id',
                        'annual_return_schedules.business_id as business_primary_id',
                        'annual_return_schedules.created_at',
                        'annual_return_schedules.updated_at',

                        'annual_return_schedules.forwarded_to',
                        'annual_return_schedules.date_forwarded',
                        'annual_return_schedules.annual_return_assessment_status',
                        'annual_return_schedules.created_by_app_id',

                        'annual_return_assessments.annual_tax_due',
                        'annual_return_assessments.revenue_board_approval_status as assessment_approval_status',

                        'corporates.company_name',
                        'corporates.taxpayer_id',
                        'corporates.tin',
                        'corporates.phone',
                        'corporates.tax_office_id',

                        'businesses.business_name',
                        'businesses.business_id',
                        'businesses.business_address',

                        'tax_offices.name',

                        DB::raw('count(distinct annual_return_schedule_records.id) as employees_count'),
                        'users.application_id'
                    )
                    ->groupBy('annual_return_schedules.id')
                    ->orderBy('annual_return_schedules.created_at', 'desc');

                    
                if($request->per_page) {
                    $schedules = $schedules->paginate((int)$request->per_page);
                    $responseData = $schedules;
                } else {
                    $schedules = $schedules->get();
                    $responseData = [];
                    $responseData['data'] = $schedules;
                }

                if ($schedules && $schedules->count() > 0) {
                    $responseMessage = 'Schedules found';
                } else {
                    $responseMessage = 'No schedules found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Schedules'));

        return response()->json($res);
    }

    /**
     * get resource collection
     * 
     */
    public function annualReturnUploads(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if ($user->actingForRevenue()) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
            'tax_office_id' => 'required|integer|exists:tax_offices,id',
        ]);

        $corporate = Corporate::find($request->corporate_id);
        // return $request->business_id;

        try {
            
            if (!$user->actingForCorporate() && !$user->actingForRevenue()) {
                $responseMessage = "You don't have the right permissions to query employee list.";
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = "The selected corporate does not belong to your tax office.";
            } else {
                // find the annual return uploads of corporate of the user making this request
                $annualReturnUploads = DB::table('annual_return_uploads')
                    ->leftJoin('businesses', 'businesses.id', '=', 'annual_return_uploads.business_id')
                    ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'annual_return_uploads.taxpayer_id')
                    ->where([
                        'annual_return_uploads.corporate_id' => $request->corporate_id, 
                        'annual_return_uploads.business_id' => $request->business_id, 
                    ])
                    ->select('annual_return_uploads.*', 
                        'businesses.business_name', 
                        'individuals.phone', 
                        // 'employees.last_name'
                    )
                    ->get();
                    

                if ($annualReturnUploads && $annualReturnUploads->count() > 0) {
                    $responseMessage = 'Annual return uploads found';
                    $responseData = $annualReturnUploads;
                    $status = true;
                } else {
                    $responseMessage = 'No annual return uploads found';
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All AnnualReturnSchedules'));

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
                'corporate_id' => $user->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if ($user->actingForRevenue()) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
            'tax_office_id' => 'required|integer|exists:tax_offices,id',
        ]);

        $corporate = Corporate::find($request->corporate_id);

        try {
            
            if (!$user->actingForCorporate() && !$user->actingForRevenue()) {
                $responseMessage = "You don't have the right permissions to query employee list.";
            } elseif ((!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = "The selected corporate does not belong to your tax office.";
            } else {
                // get the corporate of the authenticated user
                // and find the annual return dchedule of interest            
                $annualReturnSchedule = AnnualReturnSchedule::where([
                    'id' => $id,
                    'corporate_id' => $request->corporate_id,
                ])->with([
                    'business:id,business_id,business_name,business_address',
                    'annualReturnScheduleRecords',
                ])->first(); 

                if ($annualReturnSchedule && $annualReturnSchedule->created_by_app_id !== $user->application_id) {
                    $responseMessage = 'This annual return schedule for corporate ' . $corporate->taxpayer_id . ' was created from a different platform, hence, you cannot view/edit it.';
                } 
                elseif (!$annualReturnSchedule) {
                    $responseMessage = 'No such annual return schedule for your organization';
                } else {

                    $comments = DB::table('annual_return_schedule_comments')
                                ->leftJoin('users', 'users.id', '=', 'annual_return_schedule_comments.user_id')
                                ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                                ->select('annual_return_schedule_comments.*', 'users.name', 'roles.name as role')
                                ->where('schedule_id', $annualReturnSchedule->id)
                                ->get();
                    
                    
                    $annualReturnSchedule->comments = $comments;
                    $responseData = $annualReturnSchedule;

                    $responseMessage = 'annual return schedule found';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All AnnualReturnSchedules'));

        return response()->json($res);
    }

    /**
     * forward annualReturn
     */
    public function forward(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // get user that is taking this action
        $user = User::find(auth()->id());

        $validatedData = $request->validate([
            // "corporate_ids"    => "required|array|max:10",
            // "corporate_ids.*"  => "required|integer|distinct|exists:corporates,id",

            'businesses' => 'required|array|max:10',
            "businesses.*"  => "required|array|min:2|max:2",
            "businesses.*.business_id"  => "required|integer|distinct|exists:businesses,id",
            "businesses.*.corporate_id"  => "required|integer|distinct|exists:corporates,id",

            'due_date' => 'required|digits:4|integer|min:1900|max:'.(date('Y')+1),
        ]);
         $year = $request->due_date;
        $corporatesBusinesses = $request->businesses;

        $rowCount = 0;
        foreach($corporatesBusinesses as $row) {
            $rowCount++;
            if($row['business_id'] && !AssetService::userAndBusinessBelongToSameTaxOffice($row['business_id'])) {
                throw new AuthorizationException('Access denied to Business at row ' . $rowCount);
            }
        }

        // get the authenticated user taking this action
        $user = User::find(auth()->id());

        // important to use transaction here so we can rollback in case of failure
        DB::beginTransaction();

        try {

            $scheduleJobDataList = new ScheduleJobDataList();
            $count = 0;

            $customErrors = [];

            foreach ($corporatesBusinesses as $corporateBusiness) {

                $business = Business::find($corporateBusiness['business_id']);
                $corporate = Corporate::find($corporateBusiness['corporate_id']);
                $corporateId = $corporate->id;

                //----------------------------------------------------------------------------
                $shouldReturn = false;

                // if is reveune user, user must belong to the same tax office as the corporate
                if ((!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                    $responseMessage = 'The selected corporate \'' . $corporate->company_name . '\' with taxpayer ID' . $corporate->taxpayer_id . ' does not belong to your tax office.';
                    $shouldReturn = true;
                }

                if($user->actingForCorporate() && $user->corporate_id !== $corporate->id) {
                    $responseMessage = "Access denied to Corporate: " . $corporate->company_name;
                    $shouldReturn = true;
                }
                
                //----------------------------------------------------------------------------

                // check if user has permissions to business
                $assetTaxpayer = AssetTaxpayer::where([
                    'business_id' => $business->id,
                    'corporate_id' => $corporate->id,
                ])->first();
                if(!$assetTaxpayer) {
                    $responseMessage = "The business " . $business->business_name . " is not linked to the Corporate " . $corporate->company_name;

                    $shouldReturn = true;
                }

                if($shouldReturn) {
                     // so many if-else, just return here please...
                     $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                     write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward Schedule'));
 
                     return response()->json($res);
                }

                //----------------------------------------------------------------------------

                // put the date in valid format, setting the month and day to the last day of Decenmber
                $carbonDueDate = new Carbon('last day of December ' . $request->due_date);
                $currentYear = new Carbon('first day of January now');

                // year must not be greater than the current year
                if (!$currentYear->gt($carbonDueDate)) {
                    $responseData =
                        [
                            [
                                "field" => "due_date",
                                "message" => "Annual returns must be for a previous year. $request->due_date is invalid",
                            ]
                        ];

                    // avoid too many if-else... return early
                    $responseMessage = 'validation not passed';
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create AnnualReturn'));

                    return response()->json($res);
                }

                // put due date in a valid formate
                $request->due_date = Carbon::parse($carbonDueDate)->endOfYear()->format('Y-m-d');

                // set the next value of forwarded to
                $forwardTo = AuthUitls::isEditorAnyApp($user) ? Role::TO_MANAGER : Role::TO_EDITOR; // 1: to editor, 2: to manager

                // get the annual return schedule of interest
                $annualReturnSchedule = AnnualReturnSchedule::where([
                    'due_date' => $request->due_date,
                    'corporate_id' => $corporateId,
                    'business_id' => $business->id,
                ])->first();

                // is this annual return schedule open?: why fetch the annual return again though?
                $annualReturnScheduleOpen = AnnualReturnSchedule::where([
                    'corporate_id' => $corporateId,
                    'annual_return_assessment_status' => false,
                ])->first();

                // annual return already exist? 
                $annualReturn = AnnualReturn::where([
                    'due_date' => $request->due_date,
                    'corporate_id' => $request->corporate_id,
                    'business_id' => $request->business_id,
                ])->first();

                // if exists
                if ($annualReturn) {
                    if ($annualReturnSchedule && $annualReturnSchedule->annual_return_assessment_status != 1) {
                        $annualReturnSchedule->annual_return_assessment_status = 1;
                        $annualReturnSchedule->save();
                        DB::commit();
                    }
                    $responseMessage = 'Annual return assessment already generated for  \'' . $corporate->company_name . '\' with taxpayer ID' . $corporate->taxpayer_id . ' for due date ' . $request->due_date;
                }
                // You can't edit schedule for different platform
                elseif ($annualReturnSchedule && $annualReturnSchedule->created_by_app_id !== $user->application_id) {
                    $responseMessage = 'The annual return schedule for corporate ' . $corporate->taxpayer_id . ' was created from a different platform, hence, you cannot edit it.';
                }
                // if annual return assessment generated, no more action
                elseif ($annualReturnSchedule && $annualReturnSchedule->annual_return_assessment_status === AnnualReturn::APPROVED) {
                    $responseMessage = 'Similar Annual Returns already generated for Corporate \'' . $corporate->company_name . ' for Business ' . $business->business_name;
                }
                // only editors can create NEW schedule
                elseif (!$annualReturnSchedule && AuthUitls::isManagerAnyApp($user)) { // manager cannot create new schedule
                    $responseMessage = 'User with ' . $user->role->display_name . ' role cannot create a NEW schedule for \'' . $corporate->company_name . '\' with taxpayer ID ' . $corporate->taxpayer_id;
                }
                // pending scheule/assessment has to be taken care of first
                // I commented out this code today 24-01-2022 because the product team requested it
                // elseif (
                //     $annualReturnScheduleOpen &&
                //     $annualReturnScheduleOpen->due_date->format('Y-m') !=
                //     Carbon::parse($request->due_date)->format('Y-m')
                // ) {
                //     $responseMessage = 'You have a pending assessment due for ' . date('Y-m-d', strtotime($annualReturnScheduleOpen->due_date)) . ' for corporate \'' . $corporate->company_name;
                // }
                // check that schedule forwading rules are maintained
                elseif (
                    // dear editor,          annual return dchedule is with manager
                    (AuthUitls::isEditorAnyApp($user) && $annualReturnSchedule && $annualReturnSchedule->forwarded_to === Role::TO_MANAGER) ||
                    // dear manager,         annual return dchedule is with editor
                    (AuthUitls::isManagerAnyApp($user) && $annualReturnSchedule && $annualReturnSchedule->forwarded_to === Role::TO_EDITOR)
                ) {
                    $responseMessage = 'This annual return schedule for \'' . $corporate->company_name . '\' with taxpayer ID ' . $corporate->taxpayer_id . ' is already forwarded';
                    if (AuthUitls::isManagerAnyApp($user)) $responseMessage .= ' to Tax Officer';
                    elseif (AuthUitls::isEditorAnyApp($user)) $responseMessage .= ' to Head Of Station';
                } elseif (
                    // editor cannot        forward to editor desk
                    AuthUitls::isEditorAnyApp($user) && $forwardTo === Role::TO_EDITOR ||
                    // manager cannot       forward to manager desk
                    $user->role->name === 'corporate_viewer' && $forwardTo === Role::TO_MANAGER
                ) {
                    $responseMessage = 'you cannot forward annual return schedule to yourself for \'' . $corporate->company_name;
                }
                // all checks passess
                else {
                    // get employees
                    $annualReturnUploads = AnnualReturnUpload::where([
                        'corporate_id' => $corporateId,
                        'business_id' => $business->id
                    ])->get();

                    if (!$annualReturnUploads || $annualReturnUploads->count() < 1) {
                        $responseMessage = 'No employees found for  \'' . $corporate->company_name;

                        // return early... avoid too many if-else
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward AnnualReturnSchedule'));

                        return response()->json($res);
                    }

                    // if annual return dchedule exists, update
                    if ($annualReturnSchedule) {
                        $annualReturnSchedule->date_forwarded = now();
                        $annualReturnSchedule->forwarded_to = $forwardTo;
                        $annualReturnSchedule->user_id = auth()->id();
                        $annualReturnSchedule->save();
                    } else {
                        // create
                        $annualReturnSchedule = AnnualReturnSchedule::create(array_merge($validatedData, [
                            'due_date' => Carbon::createFromDate($request->due_date),
                            'date_forwarded' => now(),
                            'forwarded_to' => $forwardTo,
                            'user_id' => auth()->id(),
                            'corporate_id' => $corporateId,
                            'business_id' => $business->id,
                            'created_by_app_id' => $user->application_id
                        ]));
                    }

                    // update annual return schedule records
                    foreach ($annualReturnUploads as $annualReturnUpload) {
                       
                        $employee = Employee::where([
                            'taxpayer_id'=>$annualReturnUpload->taxpayer_id,
                            'business_id' => $annualReturnUpload->business_id
                        ])->first();
                        
                        //determin the amount this employee was paid montly by dividing total income by the month worked
                        $monthWorked = $annualReturnUpload->months;
                        
                        $monthlyIncome = round($annualReturnUpload->total_income / $monthWorked,2); //convert to month
                        
                        $pension = $annualReturnUpload->pension;
                        $nhf = $annualReturnUpload->nhf;
                        $nhis = $annualReturnUpload->nhis;
                        $life_assurance = $annualReturnUpload->life_assurance;
                        
                        // $totalIncome = $annualReturnUpload->total_income;
                       
                        $nonTaxableIncome = $pension + $life_assurance + $nhis + $nhf ;
                       
                        $monthlyNonTaxableIncome = $nonTaxableIncome / $monthWorked;//convert to months
                       
                        $monthlyGrossIncome =  $monthlyIncome - $monthlyNonTaxableIncome;
                       
                        $cra =  EmployeeService::calculateCRA($monthlyGrossIncome);

                       
                        $monthlyTotalRelief = $monthlyNonTaxableIncome + $cra;
                       
                        $monthlyTaxableIncome = $monthlyIncome - $monthlyTotalRelief;
                       
                        $monthlyTaxDue = AssessmentUtils::getMonthlyTaxDueForAnnualReturns($monthlyTaxableIncome);
                        // return
                        // ['month_total'=>$monthlyIncome, 'mont_gross'=>$monthlyGrossIncome, 'month_non_taxable'=> $monthlyNonTaxableIncome,'cra'=> $cra,'month_total_relief'=> $monthlyTotalRelief, "monthly_taxable_income"=> $monthlyTaxableIncome, 'monthly_tax'=> $monthlyTaxDue];
                       
                        $annualTaxDue = $monthlyTaxDue * $monthWorked;
                       
                        $annualTotalRelief = $monthlyTotalRelief * $monthWorked;
                       
                        if ($employee) {
                            $annualReturnScheduleRecordItem = [
                                // identifiers
                                'employee_id' => $employee->id,
                                'taxpayer_id' => $annualReturnUpload->taxpayer_id,
                                'annual_return_schedule_id' => $annualReturnSchedule->id,

                                // money
                                // 'monthly_income' => $annualReturnUpload->monthly_income,
                                'annual_gross_income' => $annualReturnUpload->annual_gross_income,
                                'annual_tax_paid' => $annualReturnUpload->annual_tax_paid,
                                'months' => $annualReturnUpload->months,

                                // other cols
                                'surname' => $annualReturnUpload->surname,
                                'first_name' => $annualReturnUpload->first_name,
                                'middle_name' => $annualReturnUpload->middle_name,
                                'designation' => $annualReturnUpload->designation,
                                'nationality' => $annualReturnUpload->nationality,
                                'nhf' => $annualReturnUpload->nhf,
                                'nhis' => $annualReturnUpload->nhis,
                                'pension' => $annualReturnUpload->pension,
                                'cra' => $annualReturnUpload->cra,
                                'life_assurance' => $annualReturnUpload->life_assurance,

                                'tin' => $annualReturnUpload->tin,
                                'basic' => $annualReturnUpload->basic,
                                'rent' => $annualReturnUpload->rent,
                                'transport' => $annualReturnUpload->transport,
                                'total_income' => $annualReturnUpload->total_income,
                                'other_income' => $annualReturnUpload->other_income,
                                'business_id' => $annualReturnUpload->business_id,
                                'expected_annual_tax' => $annualTaxDue,
                                'expected_monthly_tax' => $monthlyTaxDue,
                                'monthly_total_relief'   => $monthlyTotalRelief,
                                'annual_total_relief'   => $annualTotalRelief,
                                'year' => $year
                                // 'date_promoted' => $annualReturnUpload->date_promoted,

                            ];

                            // create or update (if this record exists)
                            AnnualReturnScheduleRecord::updateOrCreate([
                                'employee_id' => $employee->id,
                                'annual_return_schedule_id' => $annualReturnSchedule->id,
                            ], $annualReturnScheduleRecordItem);

                        } else {

                            $customErrors[] = [
                                "field" => "taxpayer_id",
                                "message" => 'Employee with taxpayer ID: ' . $annualReturnUpload->taxpayer_id . ' not found for \'' . $business->business_name,
                            ];
                        }
                    }

                    // save comment
                    if ($request->comment) {
                        AnnualReturnScheduleComment::create([
                            'comment' => $request->comment,
                            'schedule_id' => $annualReturnSchedule->id,
                            'corporate_id' => $corporateId,
                            'user_id' => $user->id,
                        ]);
                    }

                    $count++;

                    //  for sending email
                    $item = new ScheduleJobData($user, $corporate, $annualReturnSchedule);
                    $scheduleJobDataList->addItem($item);
                }
            }

            if (count($customErrors) > 0) {
                $responseData = $customErrors;
                $responseMessage = 'Invalid data.';
            } elseif ($count === count($request->businesses)) {

                // all good, commit the transaction
                DB::commit();

                event(new AnnualReturnScheduleEvent($annualReturnSchedule, $user));

                dispatch((new \App\Jobs\SendScheduleQueueEmail($scheduleJobDataList, ScheduleTypes::ANNUALE_RETURN_SCHEDULE))->delay(now()->addSeconds(5))); 

                $responseData = $annualReturnSchedule;
                $responseMessage = 'Annual return schedules forwarded';

                if (AuthUitls::isManagerAnyApp($user)) {
                    $rolesDisplayName = Role::default_display_name();
                    $responseMessage = 'Schedule sent back to '.$rolesDisplayName['revenue_editor'].'.';
                }

                $status = true;
            } else {
            }
        } catch (Throwable $e) {
            DB::rollback();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward AnnualReturnSchedule'));

        return response()->json($res);
    }

    /**
     * forwarding statuses and what they mean
     */
    public function annualReturnScheduleForwadingValues(Request $request)
    {
        $responseData = [
            [
                'value' => 0,
                'description' => 'never forwarded (default)',
            ],
            [
                'value' => Role::TO_EDITOR,
                'description' => 'forwarded to editor',
            ],
            [
                'value' => Role::TO_MANAGER,
                'description' => 'forwarded to manager',
            ],
        ];
        $res = AppHttpUtils::responseStructure('ok', true, $responseData);
        write_log(LogUtils::getLogData($request, $res, 'annual return schedule forwading values'));

        return response()->json($res);
    }

    /**
     * Import annual return schedule
     */
    public function import(Request $request)
    {
        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        $rules = [
            'annual_returns' => 'required|mimetypes:xlsx,xls,csv,txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|max:1024',
            'corporate_id' => 'required|integer|exists:corporates,id',

            'business_id' => 'required|integer|exists:businesses,id',
        ];

        $messages = [
            'required' => 'The :attribute field must be supplied.',
            'mimetypes' => 'The :attribute file must be a valid Microsoft Excel, csv, or txt file.',
        ];

        Validator::make($request->all(), $rules, $messages)->validate();

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        DB::beginTransaction();

        try {

            $fileToImport = $request->file('annual_returns');
            $corporate = Corporate::find($request->corporate_id);

            $assetTaxpayer = AssetTaxpayer::where([
                'business_id' => $request->business_id,
                'corporate_id' => $request->corporate_id,
            ])->first();

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } elseif(!$assetTaxpayer) {
                $responseMessage = "No such business linked to the selected corporate.";
            } else {
                // check if user has the right previleges to take this action
                $this->authorize('createEmployee', $corporate);

                // manually insert
                $rows = Excel::toArray(new AnnualReturnUploadImport($request->corporate_id), $fileToImport);
                $updatedCount = 0;
                $createdCount = 0;
                $rowCount = 0;
                $validationErrors = [];
                $hasValidationErrors = false;

                $recordRules = [
                    'taxpayer_id' => 'nullable|string|size:11',
                    'annual_gross_income' => 'required|numeric',
                    'annual_tax_paid' => 'required|numeric',
                    'pension' => 'nullable|numeric',
                    'cra' => 'nullable|numeric',
                    'nhis' => 'nullable|numeric',
                    'nhf' => 'nullable|numeric',
                    'transport' => 'nullable|numeric',
                    'rent' => 'nullable|numeric',
                    'other_income' => 'nullable|numeric',
                    'basic' => 'required|numeric',
                    'months' => 'required|integer|min:1|max:12',
                    "phone" => "nullable|string"

                ];

                foreach ($rows[0] as $row) {

                    $rowCount++;                    
                    // skip empty row
                    if (!isset($row[0])) {
                        continue;
                    }
                    $totalMonthsWorked = isset($row[22]) ? trim($row[22]) : 12;
                    $pension = isset($row[16]) ? trim($row[16]):0;
                    $nhf = isset($row[17]) ? trim($row[17]):0;
                    $nhis = isset($row[18]) ? trim($row[18]):0;
                    $lifeAssurance = isset($row[19]) ? trim($row[19]):0;
                    $cra = isset($row[20]) ? trim($row[20]):0;
                    $annualTaxpaid = isset($row[21]) ? trim($row[21]) : null;
                    $rent = isset($row[23])? trim($row[23]):null;
                    $transport = isset($row[24])? trim($row[24]):null;
                    $basic = isset($row[25])? trim($row[25]):null;
                    $other_income = isset($row[26])? trim($row[26]):null;
                    $totalIncome = $basic + $rent + $transport + $other_income;
                    $annualGrossIncome = $totalIncome - ($pension + $nhis + $nhf + $lifeAssurance);
                    $businessID = $request->business_id;
                    $data = [
                        'corporate_id'            => $corporate->id,
                        'business_id'             => $businessID,
                        'taxpayer_id'             => isset($row[7]) ? trim($row[7]) : null,
                        'annual_gross_income'     => $annualGrossIncome,
                        "pension"                 => $pension,               
                        "nhf"                     => $nhf,
                        "nhis"                    => $nhis,
                        "life_assurance"          => $lifeAssurance,
                        "cra"                     => $cra,
                        'annual_tax_paid'         => $annualTaxpaid,
                        'months'                  => $totalMonthsWorked,
                        'basic'                   => $basic,
                        'total_income'            => $totalIncome,
                        'other_income'            => $other_income,
                        'rent'                    => $rent,
                        'transport'               => $transport,
                    ];

                    $dataInEmployees = [
                        'name'                    => isset($row[2]) ? trim($row[2]) : null,
                        'designation'             => isset($row[15]) ? trim($row[15]) : "Staff",
                        'tin'                     => isset($row[8]) ? trim($row[8]) : null,
                        'nationality'             => isset($row[11]) ? trim($row[11]) : null,
                    ];

                    $createEmployeeData = array_merge($data,$dataInEmployees);
                    $createEmployeeData['title'] = isset($row[1])? trim($row[1]):null;
                    $createEmployeeData['first_name'] = isset($row[2])? trim($row[2]):null;
                    $createEmployeeData['last_name'] = isset($row[3])? trim($row[3]):null;
                    $createEmployeeData['other_name'] = isset($row[4])? trim($row[4]):null;
                    $createEmployeeData['phone'] = isset($row[5])? trim($row[5]):null;
                    $createEmployeeData['email'] = isset($row[6])? trim($row[6]):null;
                    $createEmployeeData['rent'] = $rent;
                    $createEmployeeData['transport'] = $transport;
                    $createEmployeeData['tin'] = isset($row[8])? trim($row[8]):null;
                    $createEmployeeData['nin'] = isset($row[9])? trim($row[9]):null;
                    $createEmployeeData['bvn'] = isset($row[10])? trim($row[10]):null;
                    $createEmployeeData['home_address'] = isset($row[12])? trim($row[12]):null;
                    $createEmployeeData['zip_code'] = isset($row[13])? trim($row[13]):null;
                    $createEmployeeData['lga_code'] = isset($row[14])? trim($row[14]):null;
                    $createEmployeeData['total_income'] = ($totalIncome/12) * $totalMonthsWorked;
                    // $startYear = Carbon::now()->subYear()->year;
                
                    // $createEmployeeData['start_month'] = Carbon::createFromDate($startYear,(12-(int) $row[23]), 1)->month;
                    $createEmployeeData['start_month'] = 12 - intval($totalMonthsWorked) +1;
            
                    if(!EmployeeService::employeeExistsInOurSystemForThisBusiness($createEmployeeData) && !Individual::individualExistsInOurSystem($createEmployeeData)){
                        $hasValidationErrors = true;
                        $responseMessage="At row $rowCount, the taxpayer information supplied is not valid please capture same for this business before proceeding";
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Upload Annual Return Schedules'));
                        return response()->json($res);
                    }


                    if(Individual::individualExistsInOurSystem($createEmployeeData) && !EmployeeService::employeeExistsInOurSystemForThisBusiness($createEmployeeData)){
                        $individual = Individual::individualExistsInOurSystem($createEmployeeData);
                        $createEmployeeData['email'] = $createEmployeeData['email'] !=null?$createEmployeeData['email']: $individual->email;
                        $createEmployeeData['taxpayer_id'] = $individual->taxpayer_id;
                        $createEmployeeData['nin'] = $individual->nin;
                        $createEmployeeData['bvn'] = $individual->bvn;
                        $createEmployeeData['tin'] = $individual->tin;
                        $createEmployeeData['home_address'] = $individual->home_address;
                        EmployeeService::createEmployeeIfNotFound($createEmployeeData);
                        $data['taxpayer_id'] = $individual->taxpayer_id;
                    }
                    $validator = Validator::make(
                        $data,
                        $recordRules
                    );

                    if ($validator->fails()) {
                        $hasValidationErrors = true;
                        $validationErrors['row_' . $rowCount] = $validator->errors()->all();
                    } else{
                        
                        // employee must exist as long as the validation prior ensures that
                        // $employee = Employee::where('taxpayer_id', trim($row[7]))->withTrashed()->first();
                        $employee = EmployeeService::employeeExistsInOurSystemForThisBusiness($createEmployeeData);
                        $recordEmployeeRules = [
                            'designation' => 'nullable|string|max:255',
                            'tin' => 'nullable|numeric|digits:10|unique:corporates,tin,' . $employee->id,
                            'nationality' => 'nullable|string|max:255',
                        ];

                        $validatorEmployee = Validator::make(
                            $dataInEmployees,
                            $recordEmployeeRules
                        );
                    
                        if ($validatorEmployee->fails()) {
                            $hasValidationErrors = true;
                            $validationErrors['row_' . $rowCount] = $validatorEmployee->errors()->all();
                        } else {

                            $data['designation'] = $employee->designation ? $employee->designation : $dataInEmployees['designation'];
                            $data['tin'] = $employee->tin ? $employee->tin : $dataInEmployees['tin'];
                            $data['nationality'] = $employee->nationality ? $employee->nationality : $dataInEmployees['nationality'];
                            
                            $data['surname'] = $employee->last_name;
                            $data['first_name'] = $employee->first_name;
                            $data['middle_name'] = $employee->middle_name;

                            // add business id
                            $data['business_id'] = $request->business_id;
                            $annualReturnUpload = AnnualReturnUpload::where(['taxpayer_id'=>$employee->taxpayer_id,'business_id'=>$businessID])->first();
                            $data['taxpayer_id'] = $employee->taxpayer_id;//overide the previous one
                            if ($annualReturnUpload) {
                                $annualReturnUpload->update($data);
                                // update schedule record
                                AnnualReturnUtils::updateAnnualReturnRecord($annualReturnUpload);
                                $updatedCount++;
                            } else {
                                $annualReturnUpload = AnnualReturnUpload::create($data);
                                // update schedule record
                                AnnualReturnUtils::updateAnnualReturnRecord($annualReturnUpload);

                                $createdCount++;
                            }
                        }
                    }
                }

                if ($hasValidationErrors) {
                    DB::rollBack();
                    $responseMessage = 'Validation not passed.';
                    $responseData = $validationErrors;
                } else {

                    DB::commit();

                    // create
                    Timeline::create([
                        'title' => $createdCount . ' Annual return schedule record created; ' . $updatedCount . ' updated by ' . auth()->user()->name,
                        'user_id' => auth()->id(),
                        'corporate_id' => $corporate->id,
                        'tax_office_id' => $user->tax_office_id,

                        'role_id' => auth()->user()->role_id,
                        'application_id' => auth()->user()->application_id,
                    ]);

                    $responseMessage = $createdCount . ' Annual return schedule record created; ' . $updatedCount . ' updated.';
                    $status = true;
                }
            }
        } catch (AuthorizationException $e) {
            DB::rollBack();
            $responseMessage = "You don't have the right permissions to edit this organisation's annual returns.";
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Upload Annual Return Schedules'));

        return response()->json($res);
    }
    
}



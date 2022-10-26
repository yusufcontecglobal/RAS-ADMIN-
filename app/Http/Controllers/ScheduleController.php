<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\MonthlyScheduleComment;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleJobData;
use App\Models\ScheduleJobDataList;
use App\Models\ScheduleRecord;
use App\Models\ScheduleTypes;
use App\Models\Timeline;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\AuthUitls;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Handles CRUD operations for Schedule related actions
 * 
 */
class ScheduleController extends Controller
{

    /**
     * get schedule collection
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
                'corporate_id' => $user->corporate_id
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
            'business_id' => 'required|integer|exists:businesses,id',
            'per_page' => 'nullable|integer',
            'due_date' => 'nullable|date_format:Y-m',
        ]);

        // for query filter
        $colEquals = $request->validate([
            'assessment_status' => 'nullable|integer|min:0|max:1'
        ]);
        
        try {

            $corporate = Corporate::find($request->corporate_id);

            if ((!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman'))  && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                // for query filter
                $query = [
                    ['corporate_id', '=', $request->corporate_id],
                    ['business_id', '=', $request->business_id],
                    ['created_by_app_id', '=', $user->application_id],
                ];

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput],
                    ]);
                }

                // query date filter
                $monthQuery = [];
                if ($request->due_date) {

                    $dateStartTemp = Carbon::createFromFormat('Y-m', $request->due_date);
                    $dateStart = $dateStartTemp->copy()->startOfMonth();
                    $dateEndTemp = Carbon::createFromFormat('Y-m', $request->due_date);
                    $dateEnd = $dateEndTemp->copy()->endOfMonth();

                    $monthQuery = [
                        ['due_date', '>=', $dateStart],
                        ['due_date', '<=', $dateEnd],
                    ];
                }

                $schedules = Schedule::where($query)
                    ->where($monthQuery)
                    ->with('scheduleRecords', 'monthlyScheduleComments','business:id,business_name,business_id');
                
                if($request->per_page) {
                    $schedules = $schedules->latest()->paginate((int)$request->per_page);
                    $responseData = $schedules;
                } else {
                    $schedules = $schedules->latest()->get();
                    $responseData = [];
                    $responseData['data'] = $schedules;
                }
                
                if ($schedules && $schedules->count() > 0) {
                    $responseMessage = 'schedules found';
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
     * get schedule list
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

            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d', 
            'tax_year' => 'nullable|digits:4|integer|min:1900',
        ]);

        // for query filter
        $colEquals = $request->validate([
            'assessment_status' => 'nullable|integer|min:0|max:1',
//            'tax_office_id' => 'nullable|integer'
        ]);

        // for query filter
        $colLike = $request->validate([
            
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

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                // for query filter
                $query = [
                    ['monthly_schedules.created_by_app_id', '=', $user->application_id],
                ];

                foreach ($colLike as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, 'LIKE', '%' . $userInput . '%'],
                    ]);
                }

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput],
                    ]);
                } 

                foreach ($corporateColLike as $safeTableCol => $userInput) {
                    if($userInput === null) continue;
                    $query = array_merge($query, [
                        ['corporates.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                // date query filter
                $monthQuery = [];
                if ($request->date_start && $request->date_end) {

                    $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_start);
                    $dateStart = $dateStartTemp->copy()->startOfDay();
                    $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_end);
                    $dateEnd = $dateEndTemp->copy()->endOfDay();

                    $monthQuery = [
                        ['monthly_schedules.due_date', '>=', $dateStart],
                        ['monthly_schedules.due_date', '<=', $dateEnd],
                    ];
                }

                $yearQuery = [];
                if ($request->tax_year) {
                    
                    $dateStartTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateStart = $dateStartTemp->copy()->startOfYear();
                    $dateEndTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateEnd = $dateEndTemp->copy()->endOfYear();

                    $yearQuery = [ // specify table name to avoid ambiguity
                        ['monthly_schedules.due_date', '>=', $dateStart],
                        ['monthly_schedules.due_date', '<=', $dateEnd],
                    ];
                }

                // order by "no assessments" by default
                $orderByCol = 'monthly_schedules.created_at';
                $orderByOrder = 'desc';
                if(!$request->has('assessment_status')) {
                    $orderByCol = 'monthly_schedules.assessment_status';
                    $orderByOrder = 'asc';
                }
                $schedules = DB::table('monthly_schedules')
                    ->leftJoin('corporates', 'corporates.id', '=', 'monthly_schedules.corporate_id')
                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'corporates.tax_office_id') // NB
                    ->leftJoin('monthly_schedule_records', 'monthly_schedule_records.schedule_id', '=', 'monthly_schedules.id')
                    ->leftJoin('businesses', 'businesses.id', 'monthly_schedules.business_id')
                    ->where($query) // check for ambiguity
                    ->where($monthQuery)
                    ->where($yearQuery)
                    ->where('monthly_schedules.business_id','>',0)
                    ->whereIn('monthly_schedules.corporate_id', $corporateIds)
                    ->select(
                        'monthly_schedules.id',
                        'businesses.business_name',
                        'businesses.business_id',
                        'businesses.id AS business_primary_id',
                        'monthly_schedules.due_date',
                        'monthly_schedules.corporate_id',
                        'monthly_schedules.created_at',
                        'monthly_schedules.updated_at',
                        'monthly_schedules.forwarded_to',
                        'monthly_schedules.date_forwarded',
                        'monthly_schedules.status', 
                        'monthly_schedules.assessment_status', 
                        'monthly_schedules.created_by_app_id',

                        'corporates.company_name',
                        'corporates.taxpayer_id',
                        'corporates.tin',
                        'corporates.phone',
                        'corporates.tax_office_id',
                        'tax_offices.name',

                        DB::raw('count(distinct monthly_schedule_records.employee_id) as employees_count')
                    )
                    ->groupBy('monthly_schedules.id')
                    ->orderBy($orderByCol, $orderByOrder)
                    ->orderBy('monthly_schedules.created_at', 'desc');

                if($request->per_page) {
                    $schedules = $schedules->paginate((int)$request->per_page);
                    $responseData = $schedules;
                } else {
                    $schedules = $schedules->get();
                    $responseData = [];
                    $responseData['data'] = $schedules;
                }  

                if ($schedules && $schedules->count() > 0) {
                    $responseMessage = 'schedules found';
                } else {
                    $responseMessage = 'No schedules found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.'.$e;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Schedules'));

        return response()->json($res);
    }

    /**
     * 
     * get the single schedule matching the id in the request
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
            'business_id' => 'required|integer|exists:businesses,id',
        ]);
//dd($request->all());
        try {
            $corporate = Corporate::find($request->corporate_id);
            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {
                // get the corporate of the authenticated user
                // and find the schedule of interest            
                $schedule = Schedule::where([
                    'id' => $id,
                    'corporate_id' => $request->corporate_id,
                ])->with('business:id,business_id,business_name')->first();

                if (!$schedule) {
                    $responseMessage = 'No such schedule for your organization';
                } elseif ($schedule && $schedule->created_by_app_id !== $user->application_id) {
                    $responseMessage = 'The schedule for corporate ' . $corporate->taxpayer_id . ' was created from a different platform, hence, you cannot view/edit it.';
                } else {
                    $scheduleRecord = DB::table('monthly_schedule_records')
                        ->leftJoin('employees', 'employees.id', '=', 'monthly_schedule_records.employee_id')
                        ->select('monthly_schedule_records.*', 'employees.taxpayer_id', 'employees.first_name', 'employees.last_name')
                        ->where('monthly_schedule_records.schedule_id', $schedule->id)
                        ->where('employees.business_id', $request->business_id)
                        ->get(); 

                    $comments = DB::table('monthly_schedule_comments')
                                ->leftJoin('users', 'users.id', '=', 'monthly_schedule_comments.user_id')
                                ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                                ->select('monthly_schedule_comments.*', 'users.name', 'roles.name as role')
                                ->where('schedule_id', $schedule->id)
                                ->get();

                    $responseData = [
                        'schedule' => $schedule,
                        'schedule_records' => $scheduleRecord,
                        'comments' => $comments,
                    ];
                    $responseMessage = 'Schedule found';
                    $status = true;
                }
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
     * forward one or more monthly schedules
     */
    public function forward(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // get user that is taking this action
        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_ids' => [$user->corporate_id]
            ]);
        }

        // validate input and get input data of interest
        $validatedData = $request->validate([
            "corporate_ids"    => "required|array|max:10",
            "corporate_ids.*"  => "required|integer|distinct|exists:corporates,id",
            'due_date' => 'required|date_format:Y-m|before_or_equal:now',
            'business_id' => 'required|integer|exists:businesses,id'
        ]); 

        $request->validate([
            'comment' => 'nullable|string|max:10000',
        ]);
//dd($request->all());
        // important to use transaction here so we can rollback in case of failure
        DB::beginTransaction();

        try {

            // for dispatching job when schedule is forwarded
            $scheduleJobDataList = new ScheduleJobDataList();

            // number of schedules forwarded
            $count = 0;

            foreach ($request->corporate_ids as $corporateId) {
                // get corporate this action is to be taken for
                $corporate = Corporate::find($corporateId);

                // if is reveune user, user must belong to the same tax office as the corporate
                if (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                    $responseMessage = 'The selected corporate \'' . $corporate->company_name . '\' with taxpayer ID' . $corporate->taxpayer_id . ' does not belong to your tax office.';

                    // so many if-else, just return here please...
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward Schedule'));

                    return response()->json($res);
                }

                // put due date in valid format
                $request->due_date = Carbon::parse($request->due_date)->endOfMonth()->format('Y-m-d');

                // set the next value of forwarded to
                $forwardTo = AuthUitls::isEditorAnyApp($user) ? Role::TO_MANAGER : Role::TO_EDITOR; // 2 means forward to manager, 1 means forward to editor.

                // is this for an existsing schedule?
                $schedule = Schedule::where([
                    'due_date' => $request->due_date,
                    'corporate_id' => $corporateId,
                    'business_id' => $request->business_id,
                ])->first();

                // is assessment already generated for this schedule?
                $scheduleIsOpen = Schedule::where([
                    'corporate_id' => $corporateId,
                    'business_id' => $request->business_id,
                    'assessment_status' => false,
                ])->first();

                // assessment already exist?
                $assessment = Assessment::where([
                    'due_date' => $request->due_date,
                    'corporate_id' => $corporateId,
                    'business_id' => $request->business_id,
                ])->first();

                // if exists
                if ($assessment) {
                    if ($schedule && $schedule->assessment_status != 1) {
                        $schedule->assessment_status = 1;
                        $schedule->save();
                    } 

                    $responseMessage = Carbon::parse($assessment->due_date)->format('F Y') . ' Paye assessment has previously been generated.';
                }
                // You can't edit schedule for different platform
                elseif ($schedule && $schedule->created_by_app_id !== $user->application_id) {
                    $responseMessage = 'The schedule for corporate ' . $corporate->taxpayer_id . ' was created from a different platform, hence, you cannot edit it.';
                }
                // if assessment generated, no more action
                elseif ($schedule && $schedule->assessment_status === Schedule::ASSESSMENT_GENERATED) {
                    $responseMessage = Carbon::parse($schedule->due_date)->format('F Y') . ' Paye assessment has previously been generated for corporate ' . $corporate->taxpayer_id;
                }
                // manager cannot create new schedule but can forward to editor
                elseif (!$schedule && AuthUitls::isManagerAnyApp($user)) { // manager cannot create new schedule
                    $responseMessage = 'User with ' . $user->role->display_name . ' role cannot create a NEW schedule for \'' . $corporate->company_name . '\' with taxpayer ID' . $corporate->taxpayer_id . ' . Editor can create the schedule first.';
                }
                // pending schedule/assessment has to be taken care of first before generating another one
                // elseif ($scheduleIsOpen && $scheduleIsOpen->due_date->format('Y-m') != Carbon::parse($request->due_date)->format('Y-m')) { //this check was asked to be removed tody, 1/20/2021
                //     $responseMessage = 'There is a pending assessment due for ' . $scheduleIsOpen->due_date . ' for \'' . $corporate->company_name;
                // }
                // check who can forward to who
                elseif (
                    // dear editor,          schedule is with manager
                    (AuthUitls::isEditorAnyApp($user) && $schedule && $schedule->forwarded_to === Role::TO_MANAGER) ||
                    // dear manager,         schedule is with editor
                    (AuthUitls::isManagerAnyApp($user) && $schedule && $schedule->forwarded_to === Role::TO_EDITOR)
                ) {
                    $responseMessage = 'This schedule for \'' . $corporate->company_name . '\' with taxpayer ID ' . $corporate->taxpayer_id . ' is already forwarded';
                    if (AuthUitls::isManagerAnyApp($user)) $responseMessage .= ' to Tax Officer';
                    elseif (AuthUitls::isEditorAnyApp($user)) $responseMessage .= ' to Head Of Station';
                } elseif (
                    // editor cannot        forward to editor desk
                    AuthUitls::isEditorAnyApp($user) && $forwardTo === Role::TO_EDITOR ||
                    // manager cannot       forward to manager desk
                    AuthUitls::isManagerAnyApp($user) && $forwardTo === Role::TO_MANAGER
                ) {
                    $responseMessage = 'You cannot forward schedule to yourself for corporate  \'' . $corporate->company_name;
                }
                // every check passess, then...
                else {
                    // get employees
                    $employees = Employee::where('corporate_id', $corporateId)->get();
                    if (!$employees || $employees->count() < 1) {
                        $responseMessage = 'No employees found for corporate \'' . $corporate->company_name;

                        // so many if-else, just return here please...
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward Schedule'));

                        return response()->json($res);
                    }
//dd($request->all(),$schedule,"dd");
                    // if schedule exists, update
                    if ($schedule) {
                        $schedule->date_forwarded = now();
                        $schedule->forwarded_to = $forwardTo;
                        $schedule->user_id = auth()->id();
                        $schedule->save();
                    } else {
                        // create new schedule
                        $schedule = Schedule::create(array_merge($validatedData, [
                            'due_date' => Carbon::createFromDate($request->due_date),
                            'date_forwarded' => now(),
                            'forwarded_to' => $forwardTo,
                            'user_id' => auth()->id(),
                            'corporate_id' => $corporateId,
                            'business_id' => $request->business_id,
                            'created_by_app_id' => $user->application_id
                        ]));
                    }

                    Timeline::create([
                        'title' => auth()->user()->name . ' forwarded schedule',
                        'corporate_id' => $corporateId,
                        'business_id' => $request->business_id,
                        'user_id' => $user->id,
                        'tax_office_id' => auth()->user()->tax_office_id,

                        'role_id' => auth()->user()->role_id,
                        'application_id' => auth()->user()->application_id,
                    ]);

                    // update schedule records
                    foreach ($employees as $employee) {
                        $scheduleRecordItem = [
                            // identifiers
                            'employee_id' => $employee->id,
                            'schedule_id' => $schedule->id,

                            // money
                            'gross_income' => $employee->gross_income,
                            'total_income' => $employee->total_income,
                            'life_assurance' => $employee->life_assurance,

                            'pension' => $employee->pension,
                            'cra' => $employee->cra,
                            'nhis' => $employee->nhis,
                            'nhf' => $employee->nhf,
                        ];
                        
                        /*
                         * Previously we were updating employee records but in new requirement we are creating each time new records
                         */
//                        $scheduleRecord = ScheduleRecord::where([
//                            'employee_id' => $employee->id,
//                        ])->first();

//                        if ($scheduleRecord) {
//                            $scheduleRecord->update($scheduleRecordItem);//////
//                        } else {
                            ScheduleRecord::create($scheduleRecordItem);
//                        }
                    }

                    // save comment
                    if ($request->comment) {
                        MonthlyScheduleComment::create([
                            'comment' => $request->comment,
                            'schedule_id' => $schedule->id,
                            'corporate_id' => $corporateId,
                            'business_id' => $request->business_id,
                            'user_id' => $user->id,
                        ]);
                    }

                    $count++;

                    //  for sending email
                    $item = new ScheduleJobData($user, $corporate, $schedule);
                    $scheduleJobDataList->addItem($item);
                }
            }

            if ($count === count($request->corporate_ids)) {

                dispatch((new \App\Jobs\SendScheduleQueueEmail($scheduleJobDataList, ScheduleTypes::MONTHLY_SCHEDULE))->delay(now()->addSeconds(5))); 

                // all good, commit transaction
                DB::commit();

                $responseData = $schedule;
                $responseMessage = 'Schedule forwaded';
                if (AuthUitls::isManagerAnyApp($user)) {
                    $rolesDisplayName = Role::default_display_name();
                    $responseMessage = 'Schedule sent back to '.$rolesDisplayName['revenue_editor'].'.';
                }

                $status = true;
            }

        } catch (Throwable $e) {
            
            DB::rollback();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        // return
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward Schedule'));

        return response()->json($res);
    }

    /**
     * forwarding statuses and what they mean
     */
    public function scheduleForwadingValues(Request $request)
    {
        $responseData = [
            [
                'value' => 0,
                'description' => 'never forwarded (default)',
            ],
            [
                'value' => 1,
                'description' => 'forwarded to editor',
            ],
            [
                'value' => 2,
                'description' => 'forwarded to manager',
            ],
        ];

        $res = AppHttpUtils::responseStructure('ok', true, $responseData);
        write_log(LogUtils::getLogData($request, $res, 'Schedule forwading values'));

        return response()->json($res);
    }
}

<?php

namespace App\Http\Controllers;

use App\Jobs\DASendScheduleQueueEmail;
use App\Models\DASchedule;
use App\Models\DAScheduleComment;
use App\Models\DirectAssessment;
use App\Models\Individual;
use App\Models\Role;
use App\Models\ScheduleTypes;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class DAScheduleController extends Controller
{

    public function forward(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $validatedData = $request->validate([
            'taxpayer_id' => 'required|string|exists:individuals,taxpayer_id',
            'due_date' => 'required|digits:4|integer|min:1900|max:'.(date('Y')+1),
            'assessment_type' => ['required', 'string', Rule::in(DirectAssessment::TYPES)],
            'comment' => 'nullable|string|max:10000',
        ]);

        DB::beginTransaction();

        try {

            $individual = Individual::where('taxpayer_id', $request->taxpayer_id)->first();

            // put date to format ok for comparison
            $carbonDueDate = new Carbon('last day of December ' . $request->due_date);
            $currentYear = new Carbon('first day of January now');

            $shouldReturn = false;
            
            if($individual->tax_office_id != $user->tax_office_id) {
                $shouldReturn = true;
                $responseMessage = 'The selected taxpayer does not belong to your tax office - ' . $user->taxOffice->name;
            } elseif (!$currentYear->gt($carbonDueDate)) {
                $shouldReturn = true;
                $responseMessage = 'Assessment must be for a previous year';
            }

            if($shouldReturn) {
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward DA Schedule'));

                return response()->json($res);
            }

            // Assessment record
            //----------------------------------

            // get records for this assessment
            $dARecordData = AssessmentUtils::getDaRecordData($individual);
            
            if(!$dARecordData['status']) {
                $responseMessage = $dARecordData['message'];
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward DA Schedule'));

                return response()->json($res);
            }

            // put date in the right table format
            $request->due_date = Carbon::parse($carbonDueDate)->endOfYear()->format('Y-m-d');
            $validatedData['due_date'] = $request->due_date;
            $schedule = DASchedule::where(['individual_id' => $individual->id, 'due_date' =>    $request->due_date,])->first();

            $nextForwardedTo = $user->hasRole('revenue_editor') ? Role::TO_MANAGER : Role::TO_EDITOR;
            $rolesDisplayName = Role::default_display_name();

            // check that the assessment dont already exists
            $assessment = DirectAssessment::where(['taxpayer_id' => $individual->taxpayer_id, 'due_date' =>    $request->due_date,])->first();
            if($assessment) {
                $shouldReturn = true;
                $responseMessage = "Assessment already exists for $individual->first_name  $individual->surname for the year " . Carbon::parse($request->due_date)->format('Y') . '.';
            } elseif($schedule && $schedule->forwarded_to == $nextForwardedTo) {
                $shouldReturn = true;
                
                $to = $schedule->forwarded_to == Role::TO_EDITOR ? 'editor.' : 'manager.';
                if($to=='editor'){
                    $to = $rolesDisplayName['revenue_editor'];
                } elseif($to=='manager'){
                    $to = $rolesDisplayName['revenue_manager'];
                }
                $responseMessage = 'Schedule already forwarded to ' . $to;
                
            } elseif(!$schedule && (!$user->hasRole('revenue_editor') && !$user->hasRole("individual_user"))) {
                $shouldReturn = true;
                $responseMessage = 'Only '.$rolesDisplayName['revenue_editor'].' can create a new schedule.';
                
            }

            if($shouldReturn) {
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Direct Assessment'));

                return response()->json($res);
            }

            $scheduleData = array_merge($validatedData, [
                'forwarded_to'          => $nextForwardedTo, // 1: to editor, 2: to manager,
                'date_forwarded'        => now(),
                'individual_id'         => $individual->id,
                'tax_office_id'         => $individual->tax_office_id,
                'created_by_user_id'    => auth()->id(),
            ]);

            if($request->due_date) {
                $scheduleData['due_date'] = $request->due_date;
            }

            // check that the schedule dont already exists
            if($schedule) {
                // update
                $schedule->update($scheduleData);
            } else {
                // create
                $schedule = DASchedule::create($scheduleData);
            }

            // save comment
            if($request->comment) {
                DAScheduleComment::create([
                    'user_id' => auth()->id(),
                    'comment' => $request->comment,
                    'd_a_schedule_id' => $schedule->id,
                    'role_id' => $user->role_id,
                ]);
            }

            dispatch((new \App\Jobs\DASendScheduleQueueEmail($schedule)));             

            DB::commit();

            $status = true;
            $responseMessage = 'Schedule forwarded.';

            $schedule->comments;
            $responseData = $schedule;

        } catch(Throwable $e) {
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
       
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward DA Schedule'));

        return response()->json($res);
    }

    /**
     * 
     * Get assessments
     */
    public function index(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // merge the user's taxpayer ID if user is Individual taxpayer
        if(auth()->user()->role->reference_id === 8 && auth()->user()->individual) { // individual taxpayer
            $request->merge([
                'taxpayer_id' => auth()->user()->individual->taxpayer_id,
            ]);
        } elseif(!$user->hasRole('revenue_super_admin')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        $request->validate([
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'taxpayer_name' => 'nullable|string|max:255',
        ]);

        // for filtering the queries
        $colEqualsData = $request->validate([
            'due_date' => 'nullable|digits:4|integer|min:1900',
            'assessment_status' => 'nullable|integer',
            'tax_office_id' => 'nullable|integer',
        ]);

        // for filtering the queries
        $colLikeData = $request->validate([
            'individual_id' => 'nullable|integer',
        ]);

        $query = [
            
        ];

        // filter by individual_id if...
        if(auth()->user()->role->reference_id === 8) {
            $query[] = ['d_a_schedules.individual_id', '=', $user->individual->id];
        }
        
        // put date in the right format
        if($request->due_date) {
            $carbonDueDate = new Carbon('last day of December ' . $request->due_date);
            $request->due_date = Carbon::parse($carbonDueDate)->endOfYear()->format('Y-m-d');
            $colEqualsData['due_date'] = $request->due_date;
        }
 
        // set query filters
        foreach ($colEqualsData as $safeTableCol => $userInput) {

            if($userInput === null) continue;

            $query = array_merge($query, [
                ['d_a_schedules.' . $safeTableCol, '=', $userInput]
            ]);
        }

        // set query filters
        foreach ($colLikeData as $safeTableCol => $userInput) {

            if($userInput === null) continue;

            $query = array_merge($query, [
                ['d_a_schedules.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
            ]);
        }

        // date filter
        $dateFilter = [];
        if ($request->date_start && $request->date_end) {

            $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_start);
            $dateStart = $dateStartTemp->copy()->startOfDay();
            $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_end);
            $dateEnd = $dateEndTemp->copy()->endOfDay();

            $dateFilter = [ // specify table name to avoid ambiguity
                ['d_a_schedules.created_at', '>=', $dateStart],
                ['d_a_schedules.created_at', '<=', $dateEnd],
            ];
        }

        $taxpayerNameQuery = array();
        $taxpayer_name = "";
        if ($request->taxpayer_name) {
            $taxpayer_name = str_replace(' ', '', $request->taxpayer_name);
            $taxpayerNameQuery = [
                [DB::raw('REPLACE(CONCAT(individuals.first_name,individuals.surname)," ","")'), '=', $taxpayer_name]
            ];
        }
        // Get the data
        $scheduleQueryResult = DB::table('d_a_schedules')
            ->leftJoin('individuals', 'individuals.id', '=', 'd_a_schedules.individual_id')
            ->leftJoin('users', 'users.individual_id', '=', 'individuals.id')
            ->groupBy('d_a_schedules.id')
            ->where($query)
            ->where($dateFilter)
            ->where(function($q) use ($taxpayerNameQuery, $taxpayer_name) {
                $q->where($taxpayerNameQuery)
                ->orWhere('individuals.first_name', 'LIKE', '%' . str_replace(" ", "", $taxpayer_name) . '%')
                ->orWhere('individuals.surname', 'LIKE', '%' . str_replace(" ", "", $taxpayer_name) . '%');
            })
            ->select('d_a_schedules.*', 'individuals.first_name', 'individuals.surname', 'individuals.taxpayer_id')
            ->orderBy('d_a_schedules.created_at', 'desc');

        if($request->per_page) {
            $schedulesResult = $scheduleQueryResult->paginate((int)$request->per_page);
        } else {
            $schedulesResult = $scheduleQueryResult->get();
        }

        if($request->per_page) {
            $responseData = $schedulesResult;
        } else {
            $responseData = [];
            $responseData['data'] = $schedulesResult;
        }
        
        if ($schedulesResult->count() > 0) {
            $responseMessage = 'Direct Assessment Schedules found.';
            $status = true;
        } else {
            $responseMessage = 'No Direct Assessment Schedules found.';
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Direct Assessment Schedules'));

        return response()->json($res);
    }

    /**
     * 
     * Get single schedule
     */
    public function show(Request $request, $id) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // merge the user's taxpayer ID if user is Individual taxpayer
        if($user->role->reference_id === 8 && $user->individual) {
            $query = [
                'id' => $id,
                'taxpayer_id' => auth()->user()->individual->taxpayer_id,
            ]; 
        } else {
            $query = [
                'id' => $id,
            ];
        }

        $schedule = DASchedule::where($query)->first(); 

        if ($schedule && !$user->hasRole('revenue_super_admin') && $schedule->tax_office_id != $user->tax_office_id) {
            $responseMessage = 'No such schedule found in your tax office.';
        } elseif ($schedule) {

            $comments = DB::table('d_a_schedule_comments')
                ->leftJoin('roles', 'roles.id', '=', 'd_a_schedule_comments.role_id')
                ->leftJoin('users', 'users.id', '=', 'd_a_schedule_comments.user_id')
                ->groupBy('d_a_schedule_comments.id')
                ->where('d_a_schedule_id', $schedule->id)
                ->select('d_a_schedule_comments.comment', 'd_a_schedule_comments.created_at', 'users.name', 'roles.name as role')
                ->orderBy('d_a_schedule_comments.created_at', 'desc')
                ->get();
            
            $responseData = $schedule;
            $responseData['comments'] = $comments;

            $individual = Individual::where('id', $schedule->individual_id)->first();


            $dARecordData = AssessmentUtils::getDaRecordData($individual);
            $taxCalculations = AssessmentUtils::getDirectAssessmentComputedData($dARecordData['data']);

            $inputData = $dARecordData['data'];
            $inputData->first_name = $individual->first_name;
            $inputData->surname = $individual->surname;

            $responseData['direct_assessment_input_data'] = [$inputData];
            $responseData['tax_calculations'] = $taxCalculations['data'];

            $responseMessage = 'Schedule found.';
            $status = true;
        } else {
            $responseMessage = 'No such schedule.';
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Direct Assessment schedule'));

        return response()->json($res);
    }
}

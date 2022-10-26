<?php

namespace App\Http\Controllers;

use App\Models\Assessment;
use App\Models\AssetTaxpayer;
use App\Models\DAAppeal;
use App\Models\DARecord;
use App\Models\DASchedule;
use App\Models\DirectAssessment;
use App\Models\DirectAssessmentUpdate;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\Timeline;
use App\User;
use App\Services\AppDateUtils;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\LogUtils;
use App\Services\SmsUtils;
use App\Services\TimelineService;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;
use Illuminate\Support\Facades\Validator;

class DirectAssessmentController extends Controller
{

    /**
     * 
     * Get assessments
     */
    public function index(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // merge the user's taxpayer ID if user is Individual taxpayer
        if (auth()->user()->role->reference_id === 8 && auth()->user()->individual) { // Direct Assessment user
            $request->merge([
                'taxpayer_id' => auth()->user()->individual->taxpayer_id,
            ]);
        }

        $request->validate([
            'taxpayer_id' => 'required|string|exists:individuals,taxpayer_id',
            'overdue' => 'nullable|boolean',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
        ]);

        // get individual entity, used below
        $individual = Individual::where('taxpayer_id', $request->taxpayer_id)->first();

        // for filtering the queries
        $colEqualsData = $request->validate([
            'due_date' => 'nullable|digits:4|integer|min:1900',
            'payment_status' => 'nullable|integer',
            'approval_status' => 'nullable|integer|min:0|max:2',
            'assessment_type' => ['nullable', 'string', Rule::in(DirectAssessment::TYPES)],
        ]);

        // for filtering the queries
        $colLikeData = $request->validate([]);

        $invoiceColLikeData = $request->validate([
            'invoice_number' => 'nullable|string',
        ]);

        $query = [];

        // filter by individual_id if...
        if (auth()->user()->role->reference_id === 8) {
            $query[] = ['direct_assessments.individual_id', '=', $individual->id];
        }

        // remove appealed assessments from the list
        $query[] = ['direct_assessments.status', '!=', 1];

        // put date in the right format
        if ($request->due_date) {
            $carbonDueDate = new Carbon('last day of December ' . $request->due_date);
            $request->due_date = Carbon::parse($carbonDueDate)->endOfYear()->format('Y-m-d');
            $colEqualsData['due_date'] = $request->due_date;
        }

        // set query filters
        foreach ($colEqualsData as $safeTableCol => $userInput) {

            if ($userInput === null) continue;

            $query = array_merge($query, [
                ['direct_assessments.' . $safeTableCol, '=', $userInput]
            ]);
        }

        // set query filters
        foreach ($colLikeData as $safeTableCol => $userInput) {

            if ($userInput === null) continue;

            $query = array_merge($query, [
                ['direct_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
            ]);
        }

        foreach ($invoiceColLikeData as $safeTableCol => $userInput) {

            if ($userInput === null) continue;

            $query = array_merge($query, [
                ['invoices.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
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
                ['direct_assessments.created_at', '>=', $dateStart],
                ['direct_assessments.created_at', '<=', $dateEnd],
            ];
        }

        $this->setOverdues($individual);

        // Get the data
        $assessmentQueryResult = DB::table('direct_assessments')
            ->leftJoin('invoices', 'invoices.direct_assessment_id', '=', 'direct_assessments.id')
            ->leftJoin('individuals', 'individuals.id', '=', 'direct_assessments.individual_id')
            ->groupBy('direct_assessments.assessment_id')
            ->where($query)
            ->where($dateFilter)
            ->select(
                'direct_assessments.id',
                'direct_assessments.taxpayer_id',
                'direct_assessments.due_date',
                'direct_assessments.assessment_id',
                'direct_assessments.status',
                DB::raw('Round(direct_assessments.gross_income,2) as gross_income'),
                DB::raw('Round(direct_assessments.non_taxable_income,2) as non_taxable_income'),
                DB::raw('Round(direct_assessments.taxable_income,2) as taxable_income'),
                DB::raw('Round(direct_assessments.amount_due,2) as amount_due'),
                DB::raw('Round(direct_assessments.amount_paid,2) as amount_paid'),
                'direct_assessments.assessment_type',
                'direct_assessments.individual_id',
                'direct_assessments.created_by',
                'direct_assessments.created_by_app_id',
                'direct_assessments.created_at',
                'direct_assessments.updated_at',
                'direct_assessments.editable',
                'direct_assessments.reminder_sent_at',
                'direct_assessments.reminder_count',
                'direct_assessments.d_a_schedule_id',
                'direct_assessments.approval_status',
                'invoices.invoice_number',
                'invoices.amount_paid as invoice_amount_paid',
                'invoices.payment_status as payment_status',
            )
            ->orderBy('direct_assessments.created_at', 'desc');

        if ($request->per_page) {
            $assessmentsResult = $assessmentQueryResult->paginate((int)$request->per_page);
        } else {
            $assessmentsResult = $assessmentQueryResult->get();
        }

        if ($request->per_page) {
            $responseData = $assessmentsResult;
        } else {
            $responseData = [];
            $responseData['data'] = $assessmentsResult;
        }

        if ($assessmentsResult->count() > 0) {

            $responseMessage = 'Direct Assessments found.';
            $status = true;
        } else {
            $responseMessage = 'No Direct Assessments found.';
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Direct Assessments'));

        return response()->json($res);
    }

    /**
     * get list of direct assessments and some associated data
     * 
     */
    public function list(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // For query filter
        if (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        // query filter
        $query[] = ['direct_assessments.status', '!=', 1];

        // for assessments that has no invoice
        if ($request->payment_status === -1 || $request->payment_status === '-1') {
            $query = array_merge($query, [['invoices.payment_status', '=', null],]);
            $request->merge([
                'payment_status' => null,
            ]);
        }

        $request->validate([
            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'tax_year' => 'nullable|digits:4|integer|min:1900',

            // others
            'app_id' => 'nullable|integer|min:1',
            'tax_office_id' => 'nullable|integer',
            'taxpayer_name' => 'nullable|string|min:3|max:255',
        ]);

        // for filtering the queries
        $colEquals = $request->validate([
            'individual_id' => 'nullable|integer|exists:individuals,id',
            'status' => 'nullable|integer|min:0',
            'created_by_app_id' => 'nullable|integer|min:0',
            'assessment_type' => ['nullable', 'string', Rule::in(DirectAssessment::TYPES)],
            'approval_status' => 'nullable|integer|min:0|max:2',
            'payment_status' => 'nullable|integer|min:-1',
        ]);

        // for filtering queries with sql LIKE
        $colLike = $request->validate([
            'taxpayer_id' => 'nullable|string',
            'amount_due' => 'nullable|numeric',
        ]);

        try {

            $individual = null;
            if ($request->individual_id) {
                $individual = Individual::find($request->individual_id);
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $individual && $user->tax_office_id != $individual->tax_office_id) {
                $responseMessage = 'The selected taxpayer does not belong to your tax office.';
            } else {

                if ($request->tax_office_id) {
                    $query[] = ['individuals.tax_office_id', '=', $request->tax_office_id];
                }

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['direct_assessments.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($colLike as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['direct_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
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
                        ['direct_assessments.created_at', '>=', $dateStart],
                        ['direct_assessments.created_at', '<=', $dateEnd],
                    ];
                }

                $yearQuery = [];
                if ($request->tax_year) {

                    $dateStartTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateStart = $dateStartTemp->copy()->startOfYear();
                    $dateEndTemp = Carbon::createFromFormat('Y', $request->tax_year);
                    $dateEnd = $dateEndTemp->copy()->endOfYear();

                    $yearQuery = [
                        ['direct_assessments.due_date', '>=', $dateStart],
                        ['direct_assessments.due_date', '<=', $dateEnd],
                    ];
                }

                // filters that are not the table cols
                $queryUsers = [];
                if ($request->app_id) {
                    $queryUsers = array_merge($queryUsers, [
                        ['users.application_id', '=', $request->app_id]
                    ]);
                }

                // order by unsettled assessments by default
                $orderByCol = 'direct_assessments.created_at';
                $orderByOrder = 'desc';
                if (!$request->has('payment_status')) {
                    $orderByCol = 'invoices.payment_status';
                    $orderByOrder = 'asc';
                }

                if ($request->invoice_number) {
                    $query[] = ['invoices.invoice_number', '=', $request->invoice_number];
                }

                $taxpayerNameSearch = $request->taxpayer_name;

                // find the direct assessments, joining other required columns
                $assessments = DB::table('direct_assessments')
                    ->leftJoin('individuals', 'individuals.id', '=', 'direct_assessments.individual_id')
                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'individuals.tax_office_id')
                    ->leftJoin('invoices', 'invoices.direct_assessment_id', '=', 'direct_assessments.id')
                    ->where($query) // check for ambiguity
                    ->where($monthQuery)
                    ->where($yearQuery)
                    ->where($queryUsers);

                // search in multiple columns
                if ($request->taxpayer_name) {
                    $assessments->where('first_name', 'LIKE', $taxpayerNameSearch . "%")
                        ->orWhere('surname', 'LIKE', $taxpayerNameSearch . "%")
                        ->orWhere(function ($q) use ($taxpayerNameSearch) {

                            // use binding for raw queries
                            $q->orWhereRaw("? LIKE CONCAT(individuals.first_name, '%') OR ? LIKE CONCAT(individuals.surname, '%')")
                                ->setBindings([
                                    $taxpayerNameSearch,
                                    $taxpayerNameSearch
                                ]);
                        });
                }

                $assessments->select(
                    'direct_assessments.id',
                    'direct_assessments.taxpayer_id',
                    'direct_assessments.due_date',
                    'direct_assessments.assessment_id',
                    'direct_assessments.status',
                    DB::raw('Round(direct_assessments.gross_income,2) as gross_income'),
                    DB::raw('Round(direct_assessments.non_taxable_income,2) as non_taxable_income'),
                    DB::raw('Round(direct_assessments.taxable_income,2) as taxable_income'),
                    DB::raw('Round(direct_assessments.amount_due,2) as amount_due'),
                    DB::raw('Round(direct_assessments.amount_paid,2) as amount_paid'),
                    'direct_assessments.assessment_type',
                    'direct_assessments.individual_id',
                    'direct_assessments.created_by',
                    'direct_assessments.created_by_app_id',
                    'direct_assessments.created_at',
                    'direct_assessments.updated_at',
                    'direct_assessments.editable',
                    'direct_assessments.reminder_sent_at',
                    'direct_assessments.reminder_count',
                    'direct_assessments.d_a_schedule_id',
                    'direct_assessments.approval_status',
                    DB::raw('YEAR(direct_assessments.due_date) as year'),

                    'individuals.first_name',
                    'individuals.surname',

                    'invoices.invoice_number',
                    'invoices.amount_paid as invoice_amount_paid',

                    DB::raw(
                        '(
                            CASE
                             WHEN invoices.payment_status is not null THEN invoices.payment_status
                             WHEN invoices.payment_status is  null THEN 0
                            END
                        ) AS payment_status'
                    ),
                    'tax_offices.name as tax_office_name'
                )
                    ->groupBy('direct_assessments.id')
                    ->orderBy($orderByCol, $orderByOrder)
                    ->orderBy('direct_assessments.created_at', 'desc');

                if ($request->per_page) {
                    $assessments = $assessments->paginate((int)$request->per_page);
                    $responseData = $assessments;
                } else {
                    $assessments = $assessments->get();
                    $responseData = [];
                    $responseData['data'] = $assessments;
                }

                if ($assessments && $assessments->count() > 0) {
                    $responseMessage = 'Direct assessments found';
                } else {
                    $responseMessage = 'No direct assessments found';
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

    private function setOverdues(Individual $individual)
    {
        // get the overdues IDs
        $assessments = DirectAssessment::where([
            'individual_id' => $individual->id,
            'payment_status' => 0
        ])->get();

        $overdueIds = [];
        foreach ($assessments as $assessment) {
            $tenthNextMonthFromDueDate = $assessment->due_date->addMonth()->startOfMonth()->addDays(9);

            if (Carbon::now()->gt($tenthNextMonthFromDueDate)) {
                $overdueIds[] = $assessment->id;
            }
        }

        // update all in one query
        DirectAssessment::whereIn('id', $overdueIds)->update(['payment_status' => 2]);
    }

    /**
     * 
     * Generate Direct Assessment
     */
    public function store(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // merge/override user's taxpayer ID if user is Individual taxpayer
        if (auth()->user()->role->reference_id === 8) { // Direct Assessment user
            $request->merge([
                'taxpayer_id' => auth()->user()->individual->taxpayer_id,
            ]);
        }

        $rules = array(
            'taxpayer_id' => 'required|string|exists:individuals,taxpayer_id',
            'due_date' => 'required|digits:4|integer|min:1900|max:' . (date('Y') + 1),
        );

        $attributes = array(
            'due_date' => 'Tax Year'
        );

        $message = array(
            'due_date.min' => 'The :attribute should not be less than :min.',
            'due_date.max' => 'The :attribute should not be greater than :max.',
        );
        $validatedData = Validator::make($request->all(), $rules, $message, $attributes)->validate();

        // get individual entity, used below
        $individual = Individual::where('taxpayer_id', $request->taxpayer_id)->first();

        if ($individual && $individual->active_status == AssetTaxpayer::TAXPAYER_INACTIVE) {
            $res = AppHttpUtils::responseStructure('This taxpayer is not active', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create direct assesment'));

            return response()->json($res);
        }

        DB::beginTransaction();
        try {

            // put date to format ok for comparison
            $carbonDueDate = new Carbon('last day of December ' . $request->due_date);
            $currentYear = new Carbon('first day of January now');

            $shouldReturn = false;

            if ($individual->tax_office_id !== $user->tax_office_id) {
                $shouldReturn = true;
                $responseMessage = 'The selected taxpayer does not belong to your tax office.';
            } elseif (!$currentYear->gt($carbonDueDate)) {
                $shouldReturn = true;
                $responseMessage = 'Assessment must be for a previous year';
            }

            if ($shouldReturn) {
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Direct Assessment'));

                return response()->json($res);
            }

            // put date in the right table format
            $request->due_date = Carbon::parse($carbonDueDate)->endOfYear()->format('Y-m-d');
            $validatedData['due_date'] = $request->due_date;

            // check that the assessment dont already exists
            $assessment = DirectAssessment::where(['taxpayer_id' => $individual->taxpayer_id, 'due_date' =>    $request->due_date,])->first();
            if ($assessment) {
                $responseMessage = 'Assessment already exists for the year ' . Carbon::parse($request->due_date)->format('Y');
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Direct Assessment'));

                return response()->json($res);
            }

            // assessment record
            //----------------------------------

            // get records for this assessment
            $dARecordData = AssessmentUtils::getDaRecordData($individual);

            if (!$dARecordData['status']) {
                $responseMessage = $dARecordData['message'];
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Direct Assessment'));

                return response()->json($res);
            }

            // DARecord instance exists via 'data' key, for success status
            if (!$dARecordData['data']) {
                $responseMessage = 'Could not get assessment information for the selected taxpayer.';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Direct Assessment'));

                return response()->json($res);
            }

            // DARecord instance exists via 'data' key, for success status
            $dARecord = $dARecordData['data'];

            // create assessment
            //----------------------------

            $validatedData['assessment_id'] = TokenGenerator::makeAssessmentId();
            $validatedData['individual_id'] = $individual->id;
            $validatedData['taxpayer_id'] = $individual->taxpayer_id;
            $validatedData['created_by'] = auth()->id();
            $validatedData['created_by_app_id'] = auth()->user()->application_id;
            $validatedData['taxpayer_id'] = $individual->taxpayer_id;

            // get schedule for the assessment
            $schedule = DASchedule::where([
                'individual_id' => $individual->id,
                'due_date' => AppDateUtils::getDateYmdFromString($request->due_date),
            ])->first();

            $assessmentType = $schedule ? $schedule->assessment_type : DirectAssessment::TYPE_NORMAL;

            // get calculated values for the assessment
            $record = AssessmentUtils::getDirectAssessmentComputedData($dARecord, $assessmentType);
            if (!$record['status']) {
                $responseMessage = $record['message'];
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Direct Assessment'));
                return response()->json($res);
            }

            // merge gross_income, taxable_income, non_taxable_income and amount_due
            $validatedData = array_merge($validatedData, $record['data']);
            $validatedData['d_a_schedule_id'] = $schedule ? $schedule->id : null;
            $validatedData['assessment_type'] = $assessmentType;
            $assessment = new DirectAssessment($validatedData);

            // subtract PAYE amount paid for this taxpayer for the tax year
            $payeAmountPaid = AssessmentUtils::getIndividualPayeTax(
                $individual,
                $carbonDueDate->startOfYear(),
                $carbonDueDate->endOfYear()
            );
            $assessment->amount_due = $assessment->amount_due - $payeAmountPaid;

            $assessment->save();

            // update schedule if any
            if ($schedule) {
                $schedule->assessment_status = 1;
                $schedule->save();
            }

            // set dependency column for DARecord and save
            $dARecord->direct_assessment_id = $assessment->id;
            $dARecord->save();

            $timelineData = [
                'title' => auth()->user()->name . ' generated an assessment.',
                'individual_id' => $individual->id,
                'user_id' => auth()->id(),
                'tax_office_id' => auth()->user()->tax_office_id,
                'role_id' => auth()->user()->role_id,
                'application_id' => auth()->user()->application_id,
            ];

            Timeline::create($timelineData);

            DB::commit();

            //SEND SMS NOTIFICATION
            $indTaxPayer = User::where('individual_id', $individual->id)->first();
            $invoice = Invoice::where('direct_assessment_id', $assessment->id)->first();
            $assessmentSmsData = array(

                'mobile_number' => $indTaxPayer->phone,
                'template_name' => 'assessment_notification',
                'message_body_substitues' =>  [
                    'taxpayer_name' => $indTaxPayer->name,
                    'taxpayer_id' => $individual->taxpayer_id,
                    'income_stream_name' => 'Direct Assessment',
                    'amount_due' => $assessment->amount_due,
                    'assessment_month_year' => $assessment->due_date,
                    'invoice_no' => $invoice ? $invoice->invoice_number : "",
                    'due_date' => $assessment->due_date,
                ],
            );

            SmsUtils::dispatch($assessmentSmsData);
            //END SMS

            $status = true;
            $responseMessage = 'Assessment generated.';
            $responseData = $assessment;
        } catch (Throwable $e) {
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Generate Direct Assessment'));

        return response()->json($res);
    }

    /**
     * 
     * Edits Direct assessment approval status
     */
    public function approvalHandler(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $request->validate([
            'id' => 'required|integer|exists:direct_assessments,id',
            'approval_status' => 'required|integer|min:1|max:2',
        ]);

        $assessment = DirectAssessment::find($request->id);
        $individual = Individual::find($assessment->individual_id);

        if ($user->tax_office_id != $individual->tax_office_id) {
            $responseMessage = 'The taxpayer that owns the selected assessment does not belong to your tax office.';
        } elseif ($assessment->approval_status != 0) {
            $responseMessage = $assessment->approval_status == DirectAssessment::APPROVED ? 'Assessment already approved' : 'Assessment already rejected';
        } else {

            $assessment->approval_status = $request->approval_status;
            $assessment->save();

            $responseData = $assessment;
            $status = true;
            $responseMessage = 'Approval status saved.';
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Direct Assessment Approval'));

        return response()->json($res);
    }

    /**
     * 
     * Edit assessment
     */
    public function update(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // merge/override user's taxpayer ID if user is Individual taxpayer
        if (auth()->user()->role->reference_id === 8) { // Direct Assessment user
            $request->merge([
                'taxpayer_id' => auth()->user()->individual->taxpayer_id,
            ]);
        }

        $request->validate([
            'taxpayer_id' => 'required|string|exists:individuals,taxpayer_id',
            'due_date' => 'required|digits:4|integer|min:1900|max:' . (date('Y') + 1),
            'assessment_type' => ['required', 'string', Rule::in(DirectAssessment::TYPES)],
        ]);

        // assessment declaration
        $declaration = $request->validate([
            'trade_business_income'         => 'numeric|min:0',
            'other_income'                  => 'numeric|min:0',
            'terminal_bonus'                => 'numeric|min:0',
            'profit_sharing'                => 'numeric|min:0',
            'employment'                    => 'numeric|min:0',
            'director_fees'                 => 'numeric|min:0',
            'contract'                      => 'numeric|min:0',
            'commission'                    => 'numeric|min:0',
            'consultancy_fee'               => 'numeric|min:0',
            'benefit_of_kind'               => 'numeric|min:0',
            'allowance'                     => 'numeric|min:0',
            // 'dividend'                      => 'numeric|min:0',
            'rent'                          => 'numeric|min:0',
            'interest'                      => 'numeric|min:0',
            'balancing_charge'              => 'numeric|min:0',
            'royalty'                       => 'numeric|min:0',
            'gratuities'                    => 'numeric|min:0',
            'other_deductions'              => 'numeric|min:0',
            'bonus'                         => 'numeric|min:0',
            'losses'                        => 'numeric|min:0',
            'capital_allowance'             => 'numeric|min:0',
            'balancing_allowance'           => 'numeric|min:0',
            'cra'                           => 'numeric|min:0',
            'nhis'                          => 'numeric|min:0',
            'life_assurance'                => 'numeric|min:0',
            // 'personal_allowance'            => 'numeric|min:0',
            // 'pra'                           => 'numeric|min:0',
            'nhf'                           => 'numeric|min:0',
            'nps'                           => 'numeric|min:0',
            // 'ordinary_share'                => 'numeric|min:0',
        ]);

        // get individual entity, used below
        $individual = Individual::where('taxpayer_id', $request->taxpayer_id)->first();

        if ($individual && $individual->active_status == AssetTaxpayer::TAXPAYER_INACTIVE) {
            $res = AppHttpUtils::responseStructure('This taxpayer is not active', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create direct assesment'));

            return response()->json($res);
        }


        DB::beginTransaction();

        try {

            // put date to format ok for comparison
            $carbonDueDate = new Carbon('last day of December ' . $request->due_date);
            $currentYear = new Carbon('first day of January now');

            // check validity of date
            if (!$currentYear->gt($carbonDueDate)) {
                $responseMessage = 'Assessment must be for a previous year';
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create AnnualReturn'));

                return response()->json($res);
            }

            // put date in the right table format
            $request->due_date = Carbon::parse($carbonDueDate)->endOfYear()->format('Y-m-d');

            // check that the assessment already exists
            $assessment = DirectAssessment::where([
                'taxpayer_id' => $individual->taxpayer_id,
                'due_date' =>    $request->due_date,
            ])->first();

            $existingAssessment = null;

            if ($assessment) {
                // Another assessment already exists for the due date?
                $existingAssessment = DirectAssessment::where([
                    ['id', '!=', $assessment->id],
                    ['taxpayer_id', '=', $individual->taxpayer_id],
                    ['due_date', '=', $request->due_date],
                ])->first();
            }

            if (!$assessment || $existingAssessment || ($assessment && !$assessment->editable)) {
                if ($existingAssessment) {
                    $responseMessage = 'Another assessment already exists for the selected date.';
                } elseif (!$assessment) {
                    $responseMessage = 'No assessment found for the selected date.';
                } elseif ($assessment && $assessment->editable === 0) {
                    $responseMessage = $assessment->status == DirectAssessment::APPEALED ? 'No verdict has been passed on the Objection for this assessment.' : 'The assessment for the selected date is not editable.';
                }

                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Edit Direct Assessment'));

                return response()->json($res);
            }

            // only appealed assessment, that the Objection is approved, can be edited
            $appeal = DAAppeal::where(['direct_assessment_id' => $assessment->id,])->first();

            if (!$appeal || $appeal->status !== DAAppeal::APPROVED) {
                $responseMessage = $appeal ?
                    ($appeal->status == DAAppeal::REJECTED ? 'Objection for this assessment was rejected.' : 'No verdict has been passed on the Objection for this assessment.')
                    :
                    'No Objection generated for the assessment for ' . Carbon::parse($request->due_date)->format('F Y');

                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Edit Direct Assessment'));

                return response()->json($res);
            }

            // edit assessment
            //----------------------------

            // get record for this assessment
            $dARecord = DARecord::where([
                'direct_assessment_id' => $assessment->id,
            ])->first();

            $dARecord->update($declaration);
            $dARecord->fresh();

            // get calculated values for the assessment
            $record = AssessmentUtils::getDirectAssessmentComputedData($dARecord);

            if (!$record['status']) {
                $responseMessage = $record['message'];
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Edit Direct Assessment'));

                return response()->json($res);
            }

            // update gross_income, taxable_income, non_taxable_income and amount_due            
            $assessment->update(array_merge($record['data'], [
                'editable' => false,
                'status' => 0,
            ]));

            // set dependency column for DARecord and save
            $dARecord->direct_assessment_id = $assessment->id;
            $dARecord->save();

            // update Objection to show that its assessment has been updated
            $appeal->edit = DAAppeal::EDIT; // since 0: default, 1: approved, and 2: rejected statuses already taken; 3: assessment edited
            $appeal->save();

            // commit if all OK 
            DB::commit();

            $status = true;
            $responseMessage = 'Assessment edited.';
            $assessment->dARecords = $dARecord;
            $responseData = $assessment;
            TimelineService::createTimeLineActivities("Direct Assessment Updates");
        } catch (Throwable $e) {
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Edit Direct Assessment'));

        return response()->json($res);
    }


    /**
     * 
     * create Best of Judgement assessment
     */
    public function createBojAssessment(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $rules = [
            'direct_assessment_id'      => 'required|integer|exists:direct_assessments,id',
            'estimated_total_income'    => 'required|numeric',
            'reassessment_reason'       => 'required|string|max:10000',
        ];
        $request->validate($rules);

        $assessment = DirectAssessment::find($request->direct_assessment_id);
        $individual = Individual::find($assessment->individual_id)->first();
        $dARecord = DARecord::where('direct_assessment_id', $assessment->id)->first();

        DB::beginTransaction();
        try {

            // get calculated values for the assessment
            $record = AssessmentUtils::getDirectAssessmentComputedData(
                $dARecord,
                $assessment->assessment_type,
                $request->estimated_total_income
            );

            $shouldReturn = false;
            if (DirectAssessmentUpdate::where([
                'direct_assessment_id'  => $assessment->id,
                'is_boj'       => true,
            ])->exists()) {
                $responseMessage = 'A BOJ assessment aready exists for the selected Direct Assessment';
            } elseif (!$record['status']) {
                $shouldReturn = true;
                $responseMessage = $record['message'];
            }
            if ($shouldReturn) {
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create BOJ Direct Assessment'));
                return response()->json($res);
            }

            // if updated previosuly, keep using the original self_assessed_income and self_assessed_tax
            // $selfAssessedIncome = null;
            // $selfAssessedTax = null;
            // $existingUpdate = DirectAssessmentUpdate::where('direct_assessment_id', $assessment->id)->first();
            // if($existingUpdate) {
            //     $selfAssessedIncome = $existingUpdate->self_assessed_income;
            //     $selfAssessedTax = $existingUpdate->self_assessed_tax;
            // }
            // $directAssessmentUpdate = new DirectAssessmentUpdate([
            //     'direct_assessment_id'          => $assessment->id,
            //     'individual_id'                 => $individual->id,
            //     'tax_office_id'                 => $individual->tax_office_id,
            //     'self_assessed_income'          => $selfAssessedIncome ?? $dARecord->total_income,
            //     'self_assessed_tax'             => $selfAssessedTax ?? $assessment->amount_due,
            //     'amount_paid'                   => $assessment->amount_paid,
            //     'is_boj'                        => true,
            // ]);

            $directAssessmentUpdate = AssessmentUtils::getAssesmentUpdate($assessment, $individual, $dARecord);

            // Save updated assessment
            $directAssessmentUpdate->revised_assessment_income = $request->estimated_total_income;
            $directAssessmentUpdate->revised_assessment_tax = $record['data']['amount_due'];
            $directAssessmentUpdate->reassessment_date = now();
            $directAssessmentUpdate->reassessment_reason = $request->reassessment_reason;
            $directAssessmentUpdate->save();

            $assessment->amount_due = $record['data']['amount_due'] - $assessment->amount_paid;
            $assessment->non_taxable_income = $record['data']['non_taxable_income'];
            $assessment->taxable_income = $record['data']['taxable_income'];
            $assessment->gross_income = $record['data']['gross_income'];
            $assessment->editable = false;
            $assessment->approval_status = DirectAssessment::REASSESSED;
            $assessment->save();

            $assessment->directAssessmentUpdates;

            // update DARecod to hold the latest update value
            $dARecord->total_income = $record['data']['total_income'];
            $dARecord->gross_income = $record['data']['gross_income'];
            $dARecord->cra = $record['data']['cra'];
            $dARecord->save();

            // commit if all OK
            DB::commit();

            $status = true;
            $responseMessage = 'Assessment edited.';
            $assessment->dARecords;
            $responseData = $assessment;
        } catch (Throwable $e) {
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create BOJ Direct Assessment'));

        return response()->json($res);
    }

    /**
     * 
     * Get an assessment
     */
    public function show(Request $request, $id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // merge the user's taxpayer ID if user is Individual taxpayer
        if ($user->role->reference_id === 8 && $user->individual) {
            $query = [
                'id' => $id,
                'taxpayer_id' => auth()->user()->individual->taxpayer_id,
            ];
        } else {
            $query = [
                'id' => $id,
            ];
        }

        $assessment = DirectAssessment::where($query)
            ->with(['individual', 'dARecords', 'invoice'])
            ->first();

        $updates = DB::table('direct_assessment_updates')
            ->leftJoin('tax_offices', 'tax_offices.id', 'direct_assessment_updates.tax_office_id')
            // ->leftJoin('old_invoices', 'old_invoices.direct_assessment_id', 'direct_assessment_updates.direct_assessment_id')
            ->leftJoin('invoices', 'invoices.direct_assessment_id', 'direct_assessment_updates.direct_assessment_id')
            ->select(
                'direct_assessment_updates.*',
                'tax_offices.name as tax_office_name',
                'invoices.id as invoice_id',
                'invoices.invoice_number',
                'invoices.invoice_preview_url'
            )
            ->where('direct_assessment_updates.direct_assessment_id', $assessment->id)
            ->get();
        $assessment->updates = $updates;

        if ($assessment && (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) &&  $assessment->individual->tax_office_id != $user->tax_office_id) {
            $responseMessage = 'No such assessment found in your tax office.';
        } elseif ($assessment) {

            $responseData = $assessment;
            $dARecord = DARecord::where('direct_assessment_id', $assessment->id)->first();

            // just because front-end wants this in this format
            $responseData['calculated_values'] = [[
                'gross_income' => $assessment->gross_income,
                'non_taxable_income' => $assessment->non_taxable_income,
                'cra' => $dARecord->cra,
                'taxable_income' => $assessment->taxable_income,
                'amount_due' => $assessment->amount_due,
                'amount_paid' => $assessment->amount_paid,
                'total_income' => $dARecord ? $dARecord->total_income : null,
            ]];

            $responseMessage = 'Assessment found.';
            $status = true;
        } else {
            $responseMessage = 'No such assessment.';
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Direct Assessment'));

        return response()->json($res);
    }

    /**
     * 
     * Get assessment types
     */
    public function assessmentTypes(Request $request)
    {

        $responseData = DirectAssessment::TYPES;
        $error = null;
        $status = false;
        $responseMessage = 'OK.';

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Direct Assessment Types'));

        return response()->json($res);
    }

    public function adminCreateAssessment(Request $request)
    {

        $request->validate([
            'direct_assessment_schedule_id' => 'required|integer|exists:d_a_schedules,id',
        ]);

        $schedule = DASchedule::find($request->direct_assessment_schedule_id);

        $dueDate = Carbon::parse($schedule->due_date)->endOfYear()->format('Y');

        $request->merge([
            'taxpayer_id' => $schedule->individual->taxpayer_id,
            'due_date' => $dueDate,
            'assessment_type' => $schedule->assessment_type,
            'schedule_id' => $schedule->id,
        ]);

        return $this->store($request);
    }
}

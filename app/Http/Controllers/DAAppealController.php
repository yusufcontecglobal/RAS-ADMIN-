<?php

namespace App\Http\Controllers;

use App\Models\DAAppeal;
use App\Models\FileUploadAppeal;
use App\Models\InviteAppeal;
use App\Models\DirectAssessment;
use App\Models\Individual;
use App\Models\DARecord;
use App\Models\DirectAssessmentUpdate;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use App\Services\AssessmentUtils;
use App\Services\TimelineService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
use Illuminate\Support\Facades\Validator;

class DAAppealController extends Controller
{
 
    /**
     * 
     * create or update direct assessment appeal
     */
    public function store(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // merge the user's taxpayer ID if user is Individual taxpayer
        if(auth()->user()->role->reference_id === 8 && auth()->user()->individual) { // Direct Assessment user
            $request->merge([
                'individual_id' => auth()->user()->individual->id,
            ]);
        }

        if(!$request->submitted) {
            $request->merge([
                'submitted' => false, // avoiding null issues for a boolean col
            ]);
        }

        $request->validate([
            'file_url' => 'nullable|array',
            'file_url.*' => 'url|max:255'
        ]);
        $rules = array(
            "direct_assessment_id" => 'required|integer|exists:direct_assessments,id',
            "individual_id" => 'required|integer|exists:individuals,id',
            'message_title' => 'required|string|max:255',
            'message' => 'required|string',
            'submitted' => 'nullable|boolean',
        );
        $attributes = array(
            'message_title' => 'Reason for Objection',
            'message' => 'Objection Description',
        );

        $data = Validator::make($request->all(), $rules, array(),$attributes)->validate();

        // get individual entity, used below
        $individual = Individual::find($request->individual_id);
        $assessment = DirectAssessment::find($request->direct_assessment_id);

        // get the appeal, if exists
        if(auth()->user()->role->reference_id === 8) {
            $appeal = DAAppeal::where([
                'direct_assessment_id' => $request->direct_assessment_id,
                'individual_id' => auth()->user()->individual_id,
            ])->first();
    
        } else {
            $appeal = DAAppeal::where([
                'direct_assessment_id' => $request->direct_assessment_id,
                'individual_id' => $request->individual_id,
            ])->first();
        }

        if($request->individual_id !== $assessment->individual_id) {
            $responseMessage = 'The selected assessment does not belong to the taxpayer.';
        } elseif($individual->tax_office_id != auth()->user()->tax_office_id) { // paid?
            $responseMessage = 'The taxpayer does not belong to your tax office.';
        } elseif($assessment && $assessment->payment_status == DirectAssessment::PAID) { // paid?
            $responseMessage = 'This assessment has already been paid for.';
        } elseif($appeal && $appeal->submitted) {
            $responseMessage = 'Objection already submitted for the selected assessment.';
        } else {
            $data['taxpayer_id'] = $individual->taxpayer_id;
            $data['user_id'] = auth()->id();

            $appeal = DAAppeal::updateOrCreate(
                [
                    'direct_assessment_id' => $request->direct_assessment_id,
                    'individual_id' => $individual->id,
                ],
                $data
            );

            /**
             * File URLs saved corresponding to appeals
             */
            
            if ($request->has('file_url')) {
                $file_urls = $request->file_url;
                foreach ($file_urls as $file) {
                    $file_data['file_url'] = $file;
                    FileUploadAppeal::create(
                        [
                            'da_appeals_id' => $appeal->id,
                            'file_url' => $file,
                        ]
                    );
                }
            }

            $assessment->status = 1; // appealed
            $assessment->save();

            $status = true;
            $responseMessage = 'Objection sent.';
            $responseData = $appeal;
        
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Objection Direct Assessment'));

        return response()->json($res);
    } 
 
    /**
     * 
     * approve or reject a direct assessment appeal
     */
    public function passVerdict(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'id' => 'required|integer|exists:d_a_appeals,id',
            'approved' => 'required|boolean',
            'admin_message' => 'nullable|string',
            'input_new_income' => 'required|boolean',
        ]);

        if($request->input_new_income){
            $request->validate([
                'estimated_total_income' => 'required|numeric',
            ]);
            $request->merge([
                'estimated_total_income' => $request->estimated_total_income,
            ]);
        }
        try {

            // get individual entity, used below
            $appeal = DAAppeal::find($request->id);
            $individual = Individual::find($appeal->individual_id);
            $assessment = DirectAssessment::find($appeal->direct_assessment_id);

            if($individual->tax_office_id !== auth()->user()->tax_office_id) {
                $responseMessage = 'The selected Objection does not belong to a taxpayer under your tax office.';
            } elseif($assessment->payment_status == DirectAssessment::PAID) { // paid?
                $responseMessage = 'This assessment has already been paid for.';
            } elseif($appeal->status != 0 && $appeal->status != DAAppeal::INVITED_MEETING) {
                $responseMessage = 'Verdict has already been passed for the selected appeal.';
            } else {
                /**
                 * Update direct assessment update 
                 * and approve objection for New Input Income
                 */
                if($request->input_new_income){
                    $this->approveWithNewIncomeAssessment($assessment->id, $request);
                }

                $appeal->status = $request->approved ? DAAppeal::APPROVED : DAAppeal::REJECTED;
                $appeal->admin_message = $request->admin_message;
                $appeal->save();

                $assessment->editable = $request->approved ? true : false;
                $assessment->status = $request->approved ? DirectAssessment::APPEAL_APPROVED : DirectAssessment::APPEAL_REJECTED;
                $assessment->save();

                $status = true;
                $responseMessage = 'Objection verdict saved.';
                $responseData = $appeal;

                if($assessment->status == DirectAssessment::APPEAL_APPROVED) {
                    $verdict = 'Accpted';
                } else {
                    $verdict = 'Rejected';
                }

                // send email for Objection verdict
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $individual->email,
                    'appeal_verdict', 
                    [
                        'name' => $individual->first_name,
                        'verdict' => $verdict,
                        'comment' => $request->admin_message ? $request->admin_message : 'none.',
                        'due_date' => Carbon::parse($assessment->due_date)->format('Y'),
                        'link_login' => config('const.appHomeUrl'),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send notification email.';
                    if(isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Email notification sent.';
                }
            }

            TimelineService::createTimeLineActivities("Direct Assessment Appeal Verdict");

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Pass Direct Assessment Objection Verdict'));

        return response()->json($res);

    }

    /**
     * 
     * @param type $da_assesment_id
     * @param type $request
     * @return type
     */
    public function approveWithNewIncomeAssessment($da_assesment_id, $request) {
        $status = false;
        $responseData = null;
        $assessment = DirectAssessment::find($da_assesment_id);
        $individual = Individual::find($assessment->individual_id)->first();
        $dARecord = DARecord::where('direct_assessment_id', $assessment->id)->first();
        
        // get calculated values for the assessment
        $record = AssessmentUtils::getDirectAssessmentComputedData(
            $dARecord, 
            $assessment->assessment_type, 
            $request->estimated_total_income
        );

        $shouldReturn = false;
        if (DirectAssessmentUpdate::where([
                    'direct_assessment_id' => $assessment->id,
                    'is_boj' => false,
                ])->exists()) {
            $responseMessage = 'An assessment aready exists for the selected Direct Assessment';
        } elseif (!$record['status']) {
            $shouldReturn = true;
            $responseMessage = $record['message'];
        }
        if ($shouldReturn) {
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            // write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create BOJ Direct Assessment'));
            return response()->json($res);
        }

        $ttt = $assessment->update(array_merge($record['data'], [
            'approval_status' => DirectAssessment::APPROVED,
        ]));

        // $directAssessmentUpdate = new DirectAssessmentUpdate([
        //     'direct_assessment_id' => $assessment->id,
        //     'individual_id' => $individual->id,
        //     'tax_office_id' => $individual->tax_office_id,
        //     'self_assessed_income' => $dARecord->total_income,
        //     'self_assessed_tax' => $assessment->amount_due,
        //     'amount_paid' => $assessment->amount_paid,
        //     'is_boj' => false,
        // ]);
        // update gross_income, taxable_income, non_taxable_income and amount_due            

        // Save updated assessment
        // $directAssessmentUpdate->revised_assessment_income = $request->estimated_total_income;
        // $directAssessmentUpdate->revised_assessment_tax = $assessment->amount_due;
        // $directAssessmentUpdate->reassessment_date = now();
        // $directAssessmentUpdate->reassessment_reason = $request->reassessment_reason;
        // $directAssessmentUpdate->save();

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
    }

    /**
     * 
     * Get appeals
     */
    public function index(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // merge the user's individual id if user is Individual taxpayer
        if($user->hasRole('revenue_super_admin')) {

        } else {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if(auth()->user()->role->reference_id === 8) { // Direct Assessment user
            $request->merge([
                'individual_id' => auth()->user()->individual->id,
            ]);
        }
        
        $request->validate([
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'application_id' => 'nullable|integer|min:0',
            'tax_year' => 'nullable|digits:4|integer|min:1900|max:' . (date('Y') + 1),
        ]);

        // for filtering the queries
        $colEqualsData = $request->validate([
            'status' => 'nullable|integer',
            'individual_id' => 'nullable|integer',
        ]);

        // for filtering the queries
        $colLikeData = $request->validate([
            
        ]);

        $assessmentColLikeData = $request->validate([
            
        ]);

        $individualColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer',
        ]);

        try {

            $query = [
                ['d_a_appeals.edit', '!=', DAAppeal::EDIT] // @TODO status when the assessment edited
            ];

            // put date in the right format
            if($request->due_date) {
                $carbonDueDate = new Carbon('last day of December ' . $request->due_date);
                $request->due_date = Carbon::parse($carbonDueDate)->endOfYear()->format('Y-m-d');
                $colEqualsData['d_a_appeals.due_date'] = $request->due_date;
            }
    
            if($request->application_id) {
                $query[] = ['users.application_id', '=', $request->application_id];
            }
                
            // set query filters
            foreach ($colEqualsData as $safeTableCol => $userInput) {

                if($userInput === null) continue;

                $query = array_merge($query, [
                    ['d_a_appeals.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($individualColEquals as $safeTableCol => $userInput) {

                if($userInput === null) continue;

                $query = array_merge($query, [
                    ['individuals.' . $safeTableCol, '=', $userInput]
                ]);
            }

            // set query filters
            foreach ($colLikeData as $safeTableCol => $userInput) {

                if($userInput === null) continue;

                $query = array_merge($query, [
                    ['d_a_appeals.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            foreach ($assessmentColLikeData as $safeTableCol => $userInput) {

                if($userInput === null) continue;

                $query = array_merge($query, [
                    ['d_a_appeals.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            // date filter
            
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

            $monthQuery = [];
            if ($request->date_start && $request->date_end) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->date_start);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->date_end);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [ // specify table name to avoid ambiguity
                    ['d_a_appeals.created_at', '>=', $dateStart],
                    ['d_a_appeals.created_at', '<=', $dateEnd],
                ];
            }

            // Get the data

            $assessments = DB::table('d_a_appeals')
                ->leftJoin('direct_assessments', 'direct_assessments.id', '=', 'd_a_appeals.direct_assessment_id')
                ->leftJoin('invoices', 'direct_assessments.id', '=', 'invoices.direct_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'd_a_appeals.user_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'd_a_appeals.individual_id')
                ->groupBy('direct_assessments.assessment_id')
                ->where($query)
                ->where($monthQuery)
                ->where($yearQuery)
                ->select('d_a_appeals.*', 'direct_assessments.payment_status', 'users.application_id',
                'individuals.first_name', 'individuals.surname', 'direct_assessments.due_date', 'direct_assessments.amount_due')
                ->orderBy('d_a_appeals.created_at', 'desc');

            if($request->per_page) {
                $assessments = $assessments->paginate((int)$request->per_page);
                $responseData = $assessments;
            } else {
                $assessments = $assessments->get();
                $responseData = [];
                $responseData['data'] = $assessments;
            }

            if ($assessments && $assessments->count() > 0) {
                $responseMessage = 'Appeals found.';
                $status = true;
            } else {
                $responseMessage = 'No appeals found.';
            }
            TimelineService::createTimeLineActivities("Direct Assessment Appeal Approval");
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Direct Assessments Appeals'));

        return response()->json($res);
    }

    /**
     * 
     * get a direct assessment appeal
     */
    public function show(Request $request, $id) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // get individual entity, used below
        $appeal = DAAppeal::where(['id' =>$id])->with('files', 'invites')->first();
        $invite_validity = 0;
        if($appeal->invites && isset($appeal->invites[0]->invite_time)){
            $currentDateTime = Carbon::now();
            $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');
            $currentTime = Carbon::parse($currentDateTime)->format('H:i');
            $inviteDate = $appeal->invites[0]->invite_date;
            $inviteTime = Carbon::parse($appeal->invites[0]->invite_time)->format('H:i');
            if($currentDate > $inviteDate){
                $invite_validity = 1;
            } elseif($currentDate == $inviteDate){
                if($currentTime >= $inviteTime) {
                    $invite_validity = 1;
                }
            } else {
                $invite_validity = 0;
            }
        }
        $appeal->invite_validity = $invite_validity;
        $individual = $appeal ? Individual::find($appeal->individual_id) : null;

        if(!$appeal) {
            $responseMessage = 'No such Objection.';
        } elseif(!$user->hasRole('revenue_super_admin') && $individual->tax_office_id !== $user->tax_office_id) {
            $responseMessage = 'The selected Objection does not belong to a taxpayer under your tax office.';
        } elseif(auth()->user()->role->reference_id === 8 && $appeal->individual_id !== $individual->id) {
            $responseMessage = 'The selected Objection does not belong to you.';
        } else {
            $status = true;
            $responseMessage = 'Objection found.';
            $responseData = $appeal;
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get a Direct Assessment Objection'));

        return response()->json($res);
    }
    
    /**
     * 
     * @param Request $request
     * @return type
     */
    public function invite(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $currentDateTime = Carbon::now();
        $newDateTime = Carbon::now()->addMonths(3);
        // validate input
        $invite_data = $request->validate([
            'invite_date' => 'required|date_format:Y-m-d|after_or_equal:' . Carbon::parse($currentDateTime)->format('Y-m-d') . '|before_or_equal:' .  Carbon::parse($newDateTime)->format('Y-m-d'),
            'invite_time' => 'required|date_format:H:i',
            "da_appeals_id" => 'required:integer|exists:d_a_appeals,id',
            'comments' => 'nullable|string',
        ]);
        try {

            // get individual entity, used below
            $appeal = DAAppeal::find($request->da_appeals_id);
            $individual = Individual::find($appeal->individual_id);
            $assessment = DirectAssessment::find($appeal->direct_assessment_id);
            $invite = InviteAppeal::where('da_appeals_id', $request->da_appeals_id)->first();

            if($individual->tax_office_id !== auth()->user()->tax_office_id) {
                $responseMessage = 'Failed to invite as the selected Objection does not belong to a taxpayer under your tax office.';
            } elseif($invite) {
                $responseMessage = 'It seems an invite already exists.';
            } else {
                // save invite for appeal

                if ($request->invite_date && $request->invite_time) { 
                    $inviteAppeal = InviteAppeal::create($invite_data);
                    if($inviteAppeal){
                        DAAppeal::where(['id' => $request->da_appeals_id])->update(['status' => DAAppeal::INVITED_MEETING]);
                    }
                    $responseMessage = 'Invite data added successfully.';
                    $responseData = $inviteAppeal;
                    $status = true;
                }

                // send email for Invite Appeal
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $individual->email,
                    'invite_appeal', 
                    [
                        'name' => $individual->first_name,
                        'invite_date' => $inviteAppeal->invite_date,
                        'invite_time' => $inviteAppeal->invite_time,
                        'link_login' => config('const.appHomeUrl'),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send notification email.';
                    if(isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Email notification sent.';
                }
            }
            TimelineService::createTimeLineActivities("Direct Assessment Appeal Meeting Invite");
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for Direct Assessment'));

        return response()->json($res);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\WithHoldingTaxService;
use App\Http\Requests\WhtAddAssessmentRequest;
use App\Models\Corporate;
use App\Models\FileUploadAppeal;
use App\Models\Individual;
use App\Models\InviteAppeal;
use App\Models\WhtAssessmentRecord;
use App\Models\WHTPaymentType;
use App\Models\ReassessmentAppealComment;
use App\Models\Timeline;
use App\Models\WHTAssessment;
use App\Models\WhtAssessmentApeal;
use App\Models\WhtAssessmentApealComment;
use App\Models\WhtAssessmentUpdate;
use App\Rules\ExistInIndOrCmp;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use App\Services\TimelineService;
use App\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;
use Illuminate\Support\Facades\Validator;

class WHTAppealController extends Controller
{
    /**
     *
     * create or update wht assessment appeal
     */
    public function storeAssessmentAppeal(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $user = User::find(auth()->id());
        // merge the user's taxpayer ID if user is Individual taxpayer
        if (auth()->user()->role->reference_id === 8 && auth()->user()->individual) { // Assessment user
            $individual = Individual::find($user->individual_id);
            $request->merge([
                'collector_taxpayer_id' => $individual->taxpayer_id,
            ]);
        }

        if ($user->actingForCorporate()) {
            $corporate = Corporate::find($user->corporate_id);
            $request->merge([
                'collector_taxpayer_id' => $corporate->taxpayer_id,
            ]);
        }

        if (!$request->submitted) {
            $request->merge([
                'submitted' => false, // avoiding null issues for a boolean col
            ]);
        }

        $request->validate([
            'file_url' => 'nullable|array',
            'file_url.*' => 'url|max:255'
        ]);

        $rules = array(
            "wht_assessment_id" => 'required|integer|exists:wht_assessments,id',
            'collector_taxpayer_id' => ['required', 'string', new ExistInIndOrCmp], //Individuals/corporates.
            'message_title' => 'required|string|max:255',
            'message' => 'required|string',
            'submitted' => 'nullable|boolean',
        );
        $attributes = array(
            'message_title' => 'Reason for Objection',
            'message' => 'Objection Description',
        );

        $data = Validator::make($request->all(), $rules, array(), $attributes)->validate();

        //Get WHTAssessment
        $assessment = WHTAssessment::find($request->wht_assessment_id);

        // get taxpayer.
        $taxpayerCollector = AssessmentUtils::getTaxpayer($request->collector_taxpayer_id);



        // get the appeal, if exists
        if (auth()->user()->role->reference_id === 8) {

            $appeal = WhtAssessmentApeal::where([
                'wht_assessment_id' => $request->wht_assessment_id,
                'collector_id' => auth()->user()->individual_id,
            ])->first();
        } else {
            $appeal = WhtAssessmentApeal::where([
                'wht_assessment_id' => $request->wht_assessment_id,
                'collector_taxpayer_id' => $request->collector_taxpayer_id,
            ])->first();
        }

        if ($request->collector_taxpayer_id !== $assessment->collector_taxpayer_id) {
            $responseMessage = 'The selected assessment does not belong to the taxpayer.';
        } elseif ($taxpayerCollector->tax_office_id != auth()->user()->tax_office_id) { // paid?
            $responseMessage = 'The taxpayer does not belong to your tax office.';
        } elseif ($assessment && $assessment->payment_status == WHTAssessment::PAID) { // paid?
            $responseMessage = 'This assessment has already been paid for.';
        } elseif ($appeal && $appeal->submitted) {
            $responseMessage = 'Objection already submitted for the selected assessment.';
        } else {
            $data['collector_taxpayer_id'] = $taxpayerCollector->taxpayer_id;
            $data['collector_id'] = $taxpayerCollector->id;
            $data['user_id'] = auth()->id();
            $data['created_by_app_id'] = $user->application_id;

            $appeal = WhtAssessmentApeal::updateOrCreate(
                [
                    'wht_assessment_id' => $request->wht_assessment_id,
                    'collector_id' => $taxpayerCollector->id,
                ],
                $data
            );

            /**
             * File URLs saved corresponding to appeals
             */
            // save comment
            if ($request->comment) {
                WhtAssessmentApealComment::updateOrCreate(
                    ['wht_assessment_appeal_id' => $appeal->id],
                    [
                        'comment' => $request->comment,
                        'wht_assessment_appeal_id' => $appeal->id,
                        'collector_taxpayer_id' => $request->collector_taxpayer_id,
                        'collector_id' => $taxpayerCollector->id,
                        'user_id' => $user->id,
                    ]
                );
            }

            if ($request->has('file_url')) {
                $file_urls = $request->file_url;
                foreach ($file_urls as $file) {
                    $file_data['file_url'] = $file;
                    FileUploadAppeal::create(
                        [
                            'wht_assessment_appeals_id' => $appeal->id,
                            'file_url' => $file,
                        ]
                    );
                }
            }

            $assessment->status = 1; // appealed
            $assessment->save();
            TimelineService::createTimeLineActivities("Withholding Tax Appeal Submition");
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
     * Get appeals
     */
    public function assessmentAppealsList(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // merge the user's individual id if user is Individual taxpayer
        if ($user->hasRole('revenue_super_admin')) {
        } else {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if ($user->actingForCorporate()) {
            $request->merge(['collector_id' => $user->corporate_id]);
        }

        if ($user->actingForIndividual()) {
            $request->merge(['collector_id' => $user->individual_id]);
        }

        $request->validate([
            'per_page' => 'nullable|integer',
        ]);

        // for filtering the queries
        $colEqualsData = $request->validate([
            'status' => 'nullable|integer',
            'collector_taxpayer_id' => 'nullable|string',
            'created_by_app_id' => 'nullable|integer',
        ]);

        $collectorColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer',
        ]);

        $collectorColLike = $request->validate([
            'generated_from' => 'nullable|string',
        ]);


        $taxpayerColEqualsData = $request->validate([
            'email' => 'nullable|email',
        ]);

        $taxpayerColLikeData = $request->validate([
            'name' => 'nullable|string', //company_name, first_name, surname
        ]);

        try {
            $query = [];
            $individualQuerySurname = [];
            $individualQueryLastName = [];
            $corporateQuery = [];

            if ($user->actingForCorporate() || $user->actingForIndividual()) {
                $query = [
                    ['wht_assessment_appeals.collector_id', '=', $request->collector_id]
                ];
            }


            // set query filters
            foreach ($colEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['wht_assessment_appeals.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColEquals as $safeTableCol => $userInput) {

                if ($userInput === null) continue;
                //Revisit
                $query = array_merge($query, [
                    ['wht_assessments.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColLike as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['wht_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            foreach ($taxpayerColEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $individualQuerySurname = array_merge($individualQuerySurname, [
                    ['individuals.' . $safeTableCol, '=', $userInput]
                ]);

                $individualQueryLastName = array_merge($individualQueryLastName, [
                    ['individuals.' . $safeTableCol, '=', $userInput]
                ]);

                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($taxpayerColLikeData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $individualQuerySurname = array_merge($individualQuerySurname, [
                    ['individuals.surname', 'LIKE', '%' . $userInput . '%',]
                ]);
                $individualQueryLastName = array_merge($individualQueryLastName, [
                    ['individuals.first_name', 'LIKE', '%' . $userInput . '%',]
                ]);

                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.company_name', 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            // return response()->json($query);


            // Get the data
            $assessments = DB::table('wht_assessment_appeals')
                ->leftJoin('wht_assessments', 'wht_assessments.id', '=', 'wht_assessment_appeals.wht_assessment_id')
                // ->leftJoin('invoices', 'wht_assessments.id', '=', 'invoices.direct_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'wht_assessment_appeals.user_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'wht_assessments.collector_taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'wht_assessments.collector_taxpayer_id')
                // ->groupBy('wht_assessments.wht_assessment_id')//??
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'wht_assessment_appeals.*',
                    'wht_assessments.payment_status',
                    'users.application_id',

                    'corporates.company_name as corporate_collector_name',

                    'individuals.first_name',
                    'individuals.surname',
                    'wht_assessments.amount_to_pay'
                )
                ->orderBy('wht_assessment_appeals.created_at', 'desc');

            if ($request->per_page) {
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
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Wht Assessments Appeals'));

        return response()->json($res);
    }


    /**
     *
     * get the resource matching the id in the request
     *
     */
    public function assessmentAppealDetails(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';


        $user = User::find(auth()->id());
        if (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
            $request->merge(['tax_office_id' => $user->tax_office_id]);
        }


        // query filter
        $query = [];

        try {

            $query[] = ['wht_assessment_appeals.id', '=', $id];


            $whtAssessmentApeal = WhtAssessmentApeal::find($id);
            // return $whtAssessmentApeal;

            $assessmentAppeal = DB::table('wht_assessment_appeals')
                ->leftJoin('wht_assessments', 'wht_assessments.id', '=', 'wht_assessment_appeals.wht_assessment_id')
                // ->leftJoin('invoices', 'wht_assessments.id', '=', 'invoices.direct_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'wht_assessment_appeals.user_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'wht_assessments.collector_taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'wht_assessments.collector_taxpayer_id')
                ->groupBy('wht_assessments.wht_assessment_id')
                ->where($query)
                ->select(
                    'wht_assessment_appeals.*',
                    'wht_assessments.payment_status',
                    'users.application_id',
                    'corporates.company_name as corporate_collector_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'individuals.first_name',
                    'individuals.surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    'wht_assessments.amount_to_pay'
                )
                ->first();
            // return $assessmentAppeal;
            $fileUploadAppeals = null;
            $inviteAppeal = [];
            $appealComments = [];
            $invite_validity = 0;
        

            if ($whtAssessmentApeal) {
                $fileUploadAppeals = DB::table('file_upload_appeals')
                    ->where('wht_assessment_appeals_id', $whtAssessmentApeal->id)
                    ->select(
                        'id',
                        'file_url',
                    )
                    ->get();
                $invite  = InviteAppeal::where(['wht_assessment_appeal_id' => $whtAssessmentApeal->id])->first();

                $currentDateTime = Carbon::now();
                $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');
                $currentTime = Carbon::parse($currentDateTime)->format('H:i');
                $assessmentAppeal->files = $fileUploadAppeals;

                if ($assessmentAppeal->status == WhtAssessmentApeal::DEFAULT) {
                    $invite_validity = 0;
                } elseif ($assessmentAppeal->status == WhtAssessmentApeal::APPROVED || $assessmentAppeal->status == WhtAssessmentApeal::REJECTED) { //this objection has either been accepted or rejected
                    $invite_validity = 1;
                } elseif ($assessmentAppeal->status  == WhtAssessmentApeal::INVITED_MEETING && $invite) { //has been invited for a meeting but check to see if the meeting date is passed to enable the objection approval button
                    $inviteDate = $invite->invite_date;
                    $inviteTime = Carbon::parse($invite->invite_time)->format('H:i');
                    if ($currentDate >= $inviteDate) {
                        $invite_validity = 1;
                    }
                }

                $assessmentAppeal->invite_validity = $invite_validity;
                $Comments  = WhtAssessmentApealComment::where(['wht_assessment_appeal_id' => $whtAssessmentApeal->id])->first();
                if ($invite) {
                    $inviteAppeal[] = $invite;
                    // $assessmentAppeal->invites = $inviteAppeal;
                } else {
                    $inviteAppeal = [];
                }
                if ($Comments) {
                    $appealComments[] = $Comments;
                } else {
                    $appealComments = [];
                }
                $assessmentAppeal->invites = $inviteAppeal;
                $assessmentAppeal->comments = $appealComments;
                $responseData = $assessmentAppeal;
                $responseMessage = 'WHT Assessment Appeal found';
            } else {
                $responseMessage = 'WHT Assessment Appeal not found';
            }
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get WHT Assessment Appeal Details'));

        return response()->json($res);
    }


    /**
     *
     * create resource
     *
     */
    public function approve(Request $request)
    {
        $whtAssessmentAppeal = null;
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        $currentDateTime = Carbon::now();
        $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');
        $currentTime = Carbon::parse($currentDateTime)->format('H:i');

        // validate input
        $request->validate([
            'admin_message' => 'nullable|string',
            "id" => 'required|integer|exists:wht_assessment_appeals,id',
            "collector_taxpayer_id" => 'required|string',
            'approved' => 'required|boolean',
            // "input_new_tax_amount" => Rule::requiredIf($request->approved == true),
            // "assessment_array" => [Rule::requiredIf($request->input_new_tax_amount == true), 'array','min:1'],
            // "tax_amount_due" => [Rule::requiredIf($request->input_new_tax_amount == true), 'numeric']
            // "assessment_array.*.wht_payment_type_id"=>[ Rule::requiredIf($request->input_new_tax_amount == true),"integer"],
            // "assessment_array.*.tax_base_amount"=>['nullable',"numeric"],
            "assessment_array.*.tax_base_amount"=>['nullable',"numeric"],
            "wht_assessment_id"=> [Rule::requiredIf($request->input_new_tax_amount == true),'string']
        ]);
        if ($request->approved == true) {
            $verdict = 'Accepted';
        } else {
            $verdict = 'Rejected';
        }
        DB::beginTransaction();
        
        try {
            $whtAssessmentAppeal = WhtAssessmentApeal::find($request->id);
            if (!$whtAssessmentAppeal) {
                $responseMessage = "No record was found for your request";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Edit Reassessment Objection'));
                return response()->json($res);
            }
            $whtAssessment = WHTAssessment::where(['id' => $whtAssessmentAppeal->wht_assessment_id])->first();
            $inviteAppeal = InviteAppeal::where(['wht_assessment_appeal_id' => $whtAssessmentAppeal->id])->first();
            $whtTaxCollector = AssessmentUtils::getTaxpayer($whtAssessmentAppeal->collector_taxpayer_id);
            $formatedDate  = Carbon::createFromFormat('Y-m-d', $inviteAppeal->invite_date);
            $date = $formatedDate->format('d \of  F Y');
            
            if ($inviteAppeal && $currentDate < $inviteAppeal->invite_date) {
                $responseMessage = "This objection ivite date must get to $date date before  approval can be done ";
            } elseif (!$user->hasRole('revenue_manager')) {
                $responseMessage = "You are not authorize to perform this action";
            } elseif ($user->tax_office_id != $whtTaxCollector->tax_office_id) {
                $responseMessage = 'It seems you selected a corporated that is not under your tax office.';
            }
            // Reassessment not found?
            elseif (!$whtAssessment) {
                $responseMessage = 'Reassessment of interest not found for this corporate.';
            } elseif ($whtAssessment->payment_status == WHTAssessment::PAID) {
                $responseMessage = "This assessment has been paid for";
            } elseif ($whtAssessment->collector_taxpayer_id != $request->collector_taxpayer_id) {
                $responseMessage = 'The selected reassessment does not belong to the selected corporate.';
            }
            // if Objection approved, no further action
            elseif ($whtAssessmentAppeal->status == WhtAssessmentApeal::APPROVED) {
                $responseMessage = 'This Objection is already approved.';
            } elseif ($whtAssessmentAppeal->status == WhtAssessmentApeal::REJECTED) {
                $responseMessage = 'This Objection is already rejected.';
            } elseif ($whtAssessmentAppeal->status == WhtAssessmentApeal::DEFAULT) {
                $responseMessage = "There must be an invite for meeting before approval ";
            }
            // all checks passed...
            else {
                
                if ($request->approved == false) {
                    $whtAssessmentAppeal->status = WhtAssessmentApeal::REJECTED;
                } else {
                    $whtAssessmentAppeal->status = WhtAssessmentApeal::APPROVED;
                    $request->validate([
                        "input_new_tax_amount" => ['required','boolean'],
                    ]);
                    if(is_bool($request->input_new_tax_amount) && $request->input_new_tax_amount == true){
                        
                        $request->validate([
                            'assessment_array'=>['required','array','min:1'],
                            "assessment_array.*.wht_payment_type_id"=>['required',"integer"],
                            // "stamp_duty_assessment_id"=> ['required','string'],
                            "assessment_array.*.tax_base_amount"=>['nullable',"numeric"],
                         ]);
            
                     
                        
                         $update = $this->updateAssessmentIfObjectionApprovalRequiresNewInput($request);

                        if ($update['success'] == false) {
                            $responseMessage = $update['error'];
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));
                            return response()->json($res);
                        }

                        $newTaxAmount = $update['amount_to_pay'];

                        $whtAssessmentUpdate = $whtAssessment->toArray();
                        $whtAssessmentUpdate['wht_objection_amount'] = $whtAssessment->amount_to_pay;
                        $whtAssessmentUpdate['wht_reassessment_amount'] = $newTaxAmount;
                        $whtAssessmentUpdate['wht_objection_date'] = now()->format('Y-m-d');
                        self::createAssessmentUpdate($whtAssessmentUpdate);
                    }
                    $whtAssessmentAppeal->admin_message = $request->admin_message;
                    $responseData = $whtAssessmentAppeal;
                }

                $whtAssessmentAppeal->submitted = WhtAssessmentApeal::SUBMITTED;
                
                $whtAssessmentAppeal->save();
                $responseMessage = "WHT Assessment Appeal $verdict successfully.";
                $status = true;
                // save comment
                if ($request->filled('admin_message')) {
                    WhtAssessmentApealComment::create([
                        'comment' => $request->admin_message,
                        'wht_assessment_appeal_id' => $whtAssessmentAppeal->id,
                        'collector_taxpayer_id' => $request->collector_taxpayer_id,
                        'collector_id' => $whtTaxCollector->id,
                        'user_id' => $user->id,
                    ]);
                }

                DB::commit();
                $collector = self::collectorDetails($whtAssessmentAppeal->collector_taxpayer_id);
                // notify of assessment via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $collector['email'],
                    'appeal_verdict',
                    [
                        'name' => $collector['name'],
                        // 'name' => $whtTaxCollector->company_name,
                        'verdict' => $verdict,
                        'comment' => $request->admin_message,
                        'due_date' => Carbon::parse($whtAssessment->date_generated)->format('F Y'),
                        'link_login' => config('const.appHomeUrl'),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send notification email.';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Email notification sent.';
                }
            }
            TimelineService::createTimeLineActivities("Withholding Tax Appeal Approval");
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Edit Reassessment Objection'));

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

        $user = User::find(auth()->id());

        $currentDateTime = Carbon::now();
        $newDateTime = Carbon::now()->addMonths(3);

        $invite_data = $request->validate([
            'invite_date' => 'required|date_format:Y-m-d|after:' . Carbon::parse($currentDateTime)->format('Y-m-d') . '|before_or_equal:' .  Carbon::parse($newDateTime)->format('Y-m-d'),
            'invite_time' => 'required|date_format:H:i',
            "id" => 'required|integer|exists:wht_assessment_appeals,id',
            'comment' => 'nullable|string',
        ]);


        DB::beginTransaction();

        try {

            $whtAssessmentAppeal = WhtAssessmentApeal::find($request->id);
            $whtAssessment = WHTAssessment::where('id', '=', $whtAssessmentAppeal->wht_assessment_id)->first();

            $invite = InviteAppeal::where('wht_assessment_appeal_id', $request->id)->first();

            if (!$whtAssessmentAppeal || !$whtAssessment) {
                $responseMessage = "No Withholding tax assessment or assessment appeal found";
            } elseif ($user->tax_office_id != $whtAssessment->tax_office_id) {
                $responseMessage = 'It seems you selected a corporate that is not under your tax office.';
            } else if (!$user->hasRole('revenue_manager')) {
                $responseMessage = "Only Head of station or Revenue Manager has the authorization to this resource";
            }
            // Reassessment not found?
            elseif (!$whtAssessment) {
                $responseMessage = 'wht assessment of interest not found for this corporate.';
            }
            // invite already exist
            elseif ($invite) {
                $responseMessage = 'It seems an invite already exists.';
            }
            // all checks passed...
            else {
                // save invite for appeal
                if ($request->invite_date && $request->invite_time) {
                    $invite_data['wht_assessment_appeal_id'] = $request->id;
                    // return $invite_data;
                    $invite_data['comments'] = $request->comment;
                    $inviteAppeal = InviteAppeal::create($invite_data);
                    if ($inviteAppeal) {
                        WhtAssessmentApeal::where(['id' => $request->id])->update(['status' => WhtAssessmentApeal::INVITED_MEETING]);
                    }
                    $responseMessage = 'Invite data added successfully.';
                    $responseData = $inviteAppeal;
                    $status = true;
                }


                $collector = self::collectorDetails($whtAssessmentAppeal->collector_taxpayer_id);
                DB::commit();

                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $collector['email'],
                    'invite_appeal',
                    [
                        'name' => $collector['name'],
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
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Email notification sent.';
                }
            }
            TimelineService::createTimeLineActivities("Withholding Tax Appeal Meeting Invite");
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));

        return response()->json($res);
    }

    public static function createAssessmentUpdate(array $data)
    {
        return WhtAssessmentUpdate::create(
            [
                'collector_id' => $data['collector_id'],
                'collector_business_id' => $data['collector_business_id'],
                'wht_assessment_id' => $data['wht_assessment_id'],
                'wht_objection_amount' => $data['wht_objection_amount'],
                'wht_reassessment_amount' => $data['wht_reassessment_amount'],
                'wht_objection_date' => $data['wht_objection_date'],
                'tax_office_id' => $data['tax_office_id'],
                'created_by_app_id' => $data['created_by_app_id'],
            ]
        );
    }

    public static function collectorDetails($taxpayer_id)
    {
        $collector = ['name' => '', 'email' => ''];
        $individualCollector = null;
        $corporateCollector = null;

        if (substr($taxpayer_id, 0, 3) == "IND") {
            $individualCollector = Individual::where(['taxpayer_id' => $taxpayer_id])->first();
            $collector['name'] = $individualCollector->first_name . " " . $individualCollector->surname;
            $collector['email'] = $individualCollector->email;
        } else if (substr($taxpayer_id, 0, 3) == "CMP") {
            $corporateCollector = Corporate::where(['taxpayer_id' => $taxpayer_id])->first();
            $collector['name'] =  $corporateCollector->company_name;
            $collector['email'] = $corporateCollector->email;
        }

        return $collector;
    }


    public function updateAssessmentIfObjectionApprovalRequiresNewInput(Request $request)
    {

        $taxAmount = 0;
        $transactionAmount = 0;
        $hasError = false;
        $responseMessage = "";
        $assessmentRecordsData = [];
        $assessment = WHTAssessment::where(['wht_assessment_id' => $request->wht_assessment_id])->first();


        foreach ($request->assessment_array as $assessments) {
            $paymentType = WHTPaymentType::find($assessments['wht_payment_type_id']);
            $whtAssessmentRecords = WhtAssessmentRecord::where(['id' => $assessments['id']])->first();

            if (intval($assessments['tax_base_amount']) < 10) {
                $amountSent = $assessments['tax_base_amount'];
                $responseMessage = "tax base amount must be equal or greater than  ₦10 but you supplied ₦$amountSent.";
                $hasError = true;
            }

            $taxAmountDue =  $assessments['tax_base_amount'] * ($paymentType->rate / 100);
            $assessmentRecordsData['tax_due'] = $taxAmountDue;
            $assessmentRecordsData['tax_base_amount'] = $assessments['tax_base_amount'];

            $taxAmount += $taxAmountDue;

            $transactionAmount += $assessments['tax_base_amount'];
            $whtAssessmentRecords->update($assessmentRecordsData);
        }

        $amountPaid = 0;
        $totalTransactionAmount = $taxAmount;
        $balance = $totalTransactionAmount - $amountPaid;
        $data = [
            // 'transaction_amount' => $transactionAmount,
            'amount_to_pay' => $totalTransactionAmount,
            'balance' => $balance,
        ];
        $assessment->update($data);
        if ($hasError) {
            return ['error' => $responseMessage, 'success' => false, 'amount_to_pay' => 0];
        } else {
            return ['error' => $responseMessage, 'success' => true, 'amount_to_pay' => $totalTransactionAmount];
        }
    }
}

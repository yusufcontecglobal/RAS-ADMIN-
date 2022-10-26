<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Corporate;
use App\Models\Reassessment;
use App\Models\ReassessmentAppeal;
use App\Models\ReassessmentAppealComment;
use App\Models\Role;
use App\Models\Timeline;
use App\Models\FileUploadAppeal;
use App\Models\InviteAppeal;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\EloquentDummyModel;
use Throwable;

/**
 * 
 * Handles CRUD operations for Reassessment Objection related actions
 */
class ReassessmentAppealController extends Controller
{

    /**
     * get resource collection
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

        // for this user, filter query by their organization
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
            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'tax_year' => 'nullable|digits:4|integer|min:1900|max:' . (date('Y') + 1),
            'corporate_id' => 'nullable|integer|exists:corporates,id',

            'tax_office_id' => 'nullable|integer',
            'company_name' => 'nullable|string|max:255',
            'application_id' => 'nullable|integer|min:0',
        ]);

        $colEquals = $request->validate([
            'approved' => 'nullable|boolean',
            'business_id' => 'nullable|integer',
            'status' => 'nullable|integer|min:0',
        ]);

        $colLike = $request->validate([]);


        try {

            $corporate = null;
            if ($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if ((!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                // find the reassessments 

                $query = [];

                if($request->tax_office_id) {
                    $query[] = ['corporates.tax_office_id', '=', $request->tax_office_id];
                }
                
                if($request->company_name) {
                    $query[] = ['corporates.company_name', 'LIKE', '%' .$request->company_name. '%'];
                }
                
                if($request->application_id) {
                    $query[] = ['users.application_id', '=', $request->application_id];
                }

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['reassessment_appeals.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($colLike as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['reassessment_appeals.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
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

                // date filter
                $monthQuery = [];
                if ($request->date_start && $request->date_end) {
                    $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);
                    $dateStart = $dateStart->copy()->startOfDay();
                    $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end);
                    $dateEnd = $dateEnd->copy()->endOfDay();

                    $monthQuery = [
                        ['reassessment_appeals.created_at', '>=', $dateStart],
                        ['reassessment_appeals.created_at', '<=', $dateEnd],
                    ];
                }

                $reassessments = DB::table('reassessment_appeals')
                    ->leftJoin('reassessments', 'reassessments.id', '=', 'reassessment_appeals.reassessment_id')
                    ->leftJoin('users', 'users.id', '=', 'reassessment_appeals.user_id')
                    ->leftJoin('corporates', 'corporates.id', '=', 'reassessments.corporate_id')
                    ->leftJoin('businesses', 'businesses.id', '=', 'reassessment_appeals.business_id')

                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'corporates.tax_office_id')
                    ->leftJoin('annual_return_assessments', 'annual_return_assessments.id', '=', 'reassessments.annual_return_assessment_id')
                    ->whereIn('reassessment_appeals.corporate_id', $corporateIds)
                    ->where($monthQuery)
                    ->where($yearQuery)
                    ->where($query) // check for ambiguity
                    ->select(
                        'reassessment_appeals.id',
                        'reassessment_appeals.corporate_id',
                        'reassessment_appeals.status',
                        'reassessment_appeals.created_at',

                        'reassessment_appeals.forwarded_to',
                        'reassessment_appeals.reassessment_id',

                        'users.application_id',

                        'reassessments.amount',

                        'annual_return_assessments.id as annual_return_id',
                        DB::raw('YEAR(annual_return_assessments.due_date) as year'),

                        'corporates.company_name',
                        'corporates.taxpayer_id',
                        'corporates.tax_office_id',

                        'businesses.business_name',
                        'businesses.business_id',
                        'businesses.id AS business_primary_id',
                        'businesses.business_address',

                        'tax_offices.name',
                    )
                    ->groupBy('reassessment_appeals.id')
                    ->orderBy('reassessment_appeals.created_at', 'desc');

                if($request->per_page) {
                    $reassessments = $reassessments->paginate((int)$request->per_page);
                    $responseData = $reassessments;
                } else {
                    $reassessments = $reassessments->get();
                    $responseData = [];
                    $responseData['data'] = $reassessments;
                }
            
                if ($reassessments && $reassessments->count() > 0) {
                    $responseMessage = 'reassessments found';
                } else {
                    $responseMessage = 'No reassessment appeals found';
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
     * get resource collection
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

        // for this user, filter query by their organization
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

        $colEquals = $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
            'business_id' => 'nullable|integer',
            'status' => 'nullable|boolean',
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

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput]
                    ]);
                }

                // find the records matching the query
                if ($corporateIds) {
                    $reassessments = ReassessmentAppeal::where($query)
                        ->whereIn('corporate_id', $corporateIds)
                        ->with('business:id,business_id,business_name,business_address','comments');
                } else {
                    $reassessments = ReassessmentAppeal::where($query)
                        ->with('business:id,business_id,business_name,business_address','comments');
                }

                if($request->per_page) {
                    $reassessments = $reassessments->paginate((int)$request->per_page);
                    $responseData = $reassessments;
                } else {
                    $reassessments = $reassessments->get();
                    $responseData = [];
                    $responseData['data'] = $reassessments;
                }                

                if ($reassessments && $reassessments->count() > 0) {
                    $responseMessage = 'Reassessment appeals found.';
                } else {
                    $responseMessage = 'No reassessment appeals found.';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get all reassessment appeals'));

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

            if ((!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {
                // get the corporate of the authenticated user
                // and find the reassessment Objection of interest            
                $reassessmentAppeal = ReassessmentAppeal::where([
                    'id' => $id,
                    'corporate_id' => $request->corporate_id,
                ])->with('business:id,business_id,business_name,business_address', 'comments', 'files', 'invites')->first();

                $invite_validity = 0;
                if($reassessmentAppeal->invites && isset($reassessmentAppeal->invites[0]->invite_time)){
                    $currentDateTime = Carbon::now();
                    $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');
                    $currentTime = Carbon::parse($currentDateTime)->format('H:i');
                    $inviteDate = $reassessmentAppeal->invites[0]->invite_date;
                    $inviteTime = Carbon::parse($reassessmentAppeal->invites[0]->invite_time)->format('H:i');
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
                $reassessmentAppeal->invite_validity = $invite_validity;

                if (!$reassessmentAppeal) {
                    $responseMessage = 'No such reassessment Objection for your organization';
                } else {
                    $responseData = $reassessmentAppeal;
                    $responseMessage = 'Reassessment Objection found';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All ReassessmentAppeals'));

        return response()->json($res);
    }

    /**
     * 
     * create resource
     * 
     */
    public function forward(Request $request)
    {
        $this->authorize('create', ReassessmentAppeal::class);

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        $canCreate = ($user->hasRole('corporate_editor') || $user->hasRole('revenue_editor'));
        $canSubmit = ($user->hasRole('corporate_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_manager'));
        $wantsToSubmit = $request->submitted == 1 || $request->submitted === true;
        $hasManagerRole = ($user->hasRole('corporate_manager') || $user->hasRole('revenue_manager'));
        $hasEditorRole = ($user->hasRole('corporate_editor') || $user->hasRole('revenue_editor'));

        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        $rules = [
            "reassessment_id" => 'required|integer|exists:reassessments,id',
            "corporate_id" => 'required|integer|exists:corporates,id',
            "business_id" => 'required|integer|exists:businesses,id',

            'submitted' => 'nullable|boolean',
            'file_url' => 'nullable|array',
            'file_url.*' => 'url|max:255'
        ];

        if ($wantsToSubmit && $canSubmit) {
            $rules = array_merge($rules, [
                'message_title' => 'required|string|max:255',
                'message' => 'required|string',
                'comment' => 'nullable|string',
            ]);
        } else {
            $rules = array_merge($rules, [
                'comment' => 'required|string',
            ]);
        }

        // validate input
        $request->validate($rules);

        try {

            // get the appeal, if exists
            $reassessmentAppeal = ReassessmentAppeal::where([
                'reassessment_id' => $request->reassessment_id,
                'corporate_id' => $request->corporate_id,
                'business_id' => $request->business_id,
            ])->first();

            // get the reassessment and corporate
            $reassessment = Reassessment::find($request->reassessment_id);
            $corporate = Corporate::find($request->corporate_id);

            // if admin, corporate must belong to the tax office
            if ($user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'It seems you selected a corporated that is not under your tax office.';
            }
            // Reassessment not found?
            elseif (!$reassessment) {
                $responseMessage = 'No such reassessment for this corporate.';
            }
            // Reassessment not issued?
            elseif ($reassessment->issued != 1) {
                $responseMessage = 'Reassessment not issued for this annual return. Objection not allowed.';
            }
            //
            elseif ($reassessment->corporate_id != $request->corporate_id) {
                if ($user->actingForRevenue()) {
                    $responseMessage = 'The selected reassessment does not belong to the selected corporate.';
                } else {
                    $responseMessage = 'The selected reassessment does not belong to your organization.';
                }
            }
            // editor creates new appeal
            elseif(!$reassessmentAppeal && !$canCreate) {
                $responseMessage = 'New Objection should be created by the editor.';
            }
            // if Objection approved, no further action
            elseif ($reassessmentAppeal && $reassessmentAppeal->status == ReassessmentAppeal::APPROVED) {
                $responseMessage = 'This Objection is already approved.';
            }
            // if Objection rejected, no further action
            elseif ($reassessmentAppeal && $reassessmentAppeal->status == ReassessmentAppeal::REJECTED) {
                $responseMessage = 'This Objection is already rejected.';
            }
            // already submitted?
            elseif ($reassessmentAppeal && $reassessmentAppeal->submitted == ReassessmentAppeal::SUBMITTED) {
                $responseMessage = 'This Objection is already submitted.';
            }
            // check whom this was forwarded to
            elseif ($reassessmentAppeal && (
                    ($reassessmentAppeal->forwarded_to == Role::TO_EDITOR && $hasManagerRole) ||
                    ($reassessmentAppeal->forwarded_to == Role::TO_MANAGER && $hasEditorRole))) {
                $to = $hasManagerRole ? 'editor' : 'manager';
                $responseMessage = 'This Objection was forwarded to ' . $to;
            }
            // user role can submit appeal?
            elseif ($wantsToSubmit && !$canSubmit) {
                $responseMessage = 'You dont have the permission to submit appeals.';
            }
            // certain fields are reuired to submit an appeal
            elseif ($request->submitted && (!$request->message_title || !$request->message)) {
                $responseMessage = 'Both message title and body are required to submit an appeal.';
            }
            // all checks passed...
            else {
                
                $nextForwardedTo = $hasManagerRole ? Role::TO_EDITOR : Role::TO_MANAGER;

                $data = [
                    'message_title' => $request->message_title,
                    'message' =>  $request->message,
                    'reassessment_id' => $request->reassessment_id,
                    'forwarded_to' => $nextForwardedTo,
                    'user_id' => auth()->id(),
                    'corporate_id' => $request->corporate_id,
                    'business_id' => $request->business_id,
                ];

                if ($reassessmentAppeal) {
                    // update only if supplied
                    if($request->message_title) $reassessmentAppeal->message_title = $request->message_title;
                    if($request->message) $reassessmentAppeal->message = $request->message;
                    
                    /**
                     * File URLs saved corresponding to appeals
                     */

                    if ($request->has('file_url') && $reassessmentAppeal) {
                        FileUploadAppeal::where(['reassessment_appeals_id' =>$reassessmentAppeal->id])->update(['status' => 0]);
                        $file_urls = $request->file_url;
                        foreach ($file_urls as $file) {
                            $file_data['file_url'] = $file;
                            FileUploadAppeal::create(
                                [
                                    'reassessment_appeals_id' => $reassessmentAppeal->id,
                                    'file_url' => $file,
                                ]
                            );
                        }
                    }

                    $reassessmentAppeal->user_id = auth()->id();

                    if ($wantsToSubmit && $canSubmit) {
                        $reassessmentAppeal->submitted = true;
                        // $reassessment->status = Reassessment::STATUS_APPEALED; // appealed
                        $reassessment->payment_status = Reassessment::PAYMENT_STATUS_APPEALED; // appealed
                        $reassessment->save();
                    } else {
                        $reassessmentAppeal->forwarded_to = $nextForwardedTo;
                    }

                    // update
                    $reassessmentAppeal->save();

                } 
                else {
                    $reassessmentAppeal = ReassessmentAppeal::create($data);
                    /**
                     * File URLs saved corresponding to appeals
                     */

                    if ($request->has('file_url') && $reassessmentAppeal) {
                        $file_urls = $request->file_url;
                        foreach ($file_urls as $file) {
                            $file_data['file_url'] = $file;
                            FileUploadAppeal::create(
                                [
                                    'reassessment_appeals_id' => $reassessmentAppeal->id,
                                    'file_url' => $file,
                                ]
                            );
                        }
                    }

                    if ($wantsToSubmit && $canSubmit) {
                        $reassessmentAppeal->submitted = true;
                        $reassessmentAppeal->save();
                        // $reassessment->status = Reassessment::STATUS_APPEALED; // appealed
                        $reassessment->payment_status = Reassessment::PAYMENT_STATUS_APPEALED; // appealed
                        $reassessment->save();
                    }
                }

                // save comment
                if ($request->comment) {
                    ReassessmentAppealComment::create([
                        'comment' => $request->comment,
                        'appeal_id' => $reassessmentAppeal->id,
                        'corporate_id' => $request->corporate_id,
                        'user_id' => $user->id,
                    ]);
                }

                $reassessmentAppeal->fresh();
                $reassessmentAppeal->comments;

                $responseData = $reassessmentAppeal;
                $responseMessage = 'Reassessment Objection edited successfully';
                $status = true;

                Timeline::create([
                    'title' => $user->name . ' edited reassessment appeal',
                    'user_id' => $user->id,
                    'corporate_id' => $corporate->id,
                    'tax_office_id' => $user->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);
            }

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create ReassessmentAppeal'));

        return response()->json($res);
    }

    /**
     * 
     * create resource
     * 
     */
    public function approve(Request $request)
    {

        $this->authorize('create', ReassessmentAppeal::class);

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

        // validate input
        $request->validate([
            'status' => 'required|integer|between:1,2',
            'admin_message_title' => 'nullable|string|max:255',
            'admin_message' => 'required|string',
            "reassessment_appeal_id" => 'required|integer|exists:reassessment_appeals,id',
            "corporate_id" => 'required|integer|exists:corporates,id',
            // "business_id" => 'required|integer|exists:businesses,id',
        ]);

        DB::beginTransaction();

        try {

            $reassessmentAppeal = ReassessmentAppeal::find($request->reassessment_appeal_id);
            $reassessment = $reassessmentAppeal->reassessment;

            $corporate = Corporate::find($request->corporate_id);
            // $business = Business::find($request->business_id);

            // corporate must belong to the tax office
            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'It seems you selected a corporated that is not under your tax office.';
            }
            // Reassessment not found?
            elseif (!$reassessment) {
                $responseMessage = 'Reassessment of interest not found for this corporate.';
            }
            // Reassessment issued?
            elseif ($reassessment->issued != 1) {
                $responseMessage = 'Reassessment not issued yet. Objection not allowed.';
            } elseif ($reassessment->corporate_id != $request->corporate_id) {
                $responseMessage = 'The selected reassessment does not belong to the selected corporate.';
            } elseif ($reassessmentAppeal->submitted != 1) {
                $responseMessage = 'This Objection has not been submitted.';
            }
            // if Objection approved, no further action
            elseif ($reassessmentAppeal->status == ReassessmentAppeal::APPROVED) {
                $responseMessage = 'This Objection is already approved.';
            } elseif ($reassessmentAppeal->status == ReassessmentAppeal::REJECTED) {
                $responseMessage = 'This Objection is already rejected.';
            }
            // all checks passed...
            else {

                $reassessmentAppeal->status = $request->status;
                $reassessmentAppeal->admin_message = $request->admin_message;
                if ($request->admin_message_title) {
                    $reassessmentAppeal->admin_message_title = $request->admin_message_title;
                }
                $reassessmentAppeal->save();

                // update approval status for annual return
                $annualReturn = $reassessment->annualReturn;
                if ($annualReturn) {
                    $annualReturn->revenue_board_approval_status = $request->status;
                } 

                $reassessmentAppeal->comments;
                $responseData = $reassessmentAppeal;
                $responseMessage = 'Reassessment Objection edited successfully.';
                $status = true;

                // save comment
                if ($request->comment) {
                    ReassessmentAppealComment::create([
                        'comment' => $request->comment,
                        'appeal_id' => $reassessmentAppeal->id,
                        'corporate_id' => $request->corporate_id,
                        'user_id' => $user->id,
                    ]);
                }

                Timeline::create([
                    'title' => $user->name . ' edited reassessment appeal',
                    'user_id' => $user->id,
                    'corporate_id' => $corporate->id,
                    'tax_office_id' => $user->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);

                if($request->status == 1) {
                    $verdict = 'Accpted';
                } else {
                    $verdict = 'Rejected';
                }

                DB::commit();

                // notify of assessment via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $corporate->email,
                    'appeal_verdict', 
                    [
                        'name' => $corporate->company_name,
                        'verdict' => $verdict,
                        'comment' => $request->admin_message,
                        'due_date' => Carbon::parse($annualReturn->due_date)->format('F Y'),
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

        $this->authorize('create', ReassessmentAppeal::class);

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
        $currentDateTime = Carbon::now();
        $newDateTime = Carbon::now()->addMonths(3);
        // validate input
        $invite_data = $request->validate([
            'invite_date' => 'required|date_format:Y-m-d|after_or_equal:' . Carbon::parse($currentDateTime)->format('Y-m-d') . '|before_or_equal:' .  Carbon::parse($newDateTime)->format('Y-m-d'),
            'invite_time' => 'required|date_format:H:i',
            "reassessment_appeals_id" => 'required|integer|exists:reassessment_appeals,id',
            "corporate_id" => 'required|integer|exists:corporates,id',
            'comments' => 'nullable|string',
        ]);
        
        DB::beginTransaction();

        try {

            $reassessmentAppeal = ReassessmentAppeal::find($request->reassessment_appeals_id);
            $reassessment = $reassessmentAppeal->reassessment;
            $corporate = Corporate::find($request->corporate_id);
            $invite = InviteAppeal::where('reassessment_appeals_id', $request->reassessment_appeals_id)->first();

            // corporate must belong to the tax office
            if ((!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'It seems you selected a corporate that is not under your tax office.';
            }
            // Reassessment not found?
            elseif (!$reassessment) {
                $responseMessage = 'Reassessment of interest not found for this corporate.';
            }
            // invite already exist
            elseif ($invite) {
                $responseMessage = 'It seems an invite already exists.';
            }
            // all checks passed...
            else {
                // save invite for appeal
                if ($request->invite_date && $request->invite_time) { 
                    $inviteAppeal = InviteAppeal::create($invite_data);
                    if($inviteAppeal){
                        ReassessmentAppeal::where(['id' => $request->reassessment_appeals_id])->update(['status' => ReassessmentAppeal::INVITED_MEETING]);
                    }
                    $responseMessage = 'Invite data added successfully.';
                    $responseData = $inviteAppeal;
                    $status = true;
                }
                
                Timeline::create([
                    'title' => $user->name . ' Invited for reassessment appeal',
                    'user_id' => $user->id,
                    'corporate_id' => $corporate->id,
                    'tax_office_id' => $user->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);

                DB::commit();

                // notify of invite appeal via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $corporate->email,
                    'invite_appeal', 
                    [
                        'name' => $corporate->company_name,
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
        }
        catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));

        return response()->json($res);
    }
}

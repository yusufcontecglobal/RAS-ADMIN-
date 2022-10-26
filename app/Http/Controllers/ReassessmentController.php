<?php

namespace App\Http\Controllers;

use App\Models\AnnualReturn;
use App\Models\AnnualReturnScheduleComment;
use App\Models\Business;
use App\Models\Corporate;
use App\Models\Invoice;
use App\Models\ReassessItem;
use App\Models\Reassessment;
use App\Models\ReassessmentComment;
use App\Models\Role;
use App\Models\Timeline;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * 
 * Handles CRUD operations for Reassessment related actions
 */
class ReassessmentController extends Controller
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
        ]);

        // for query filter
        $colEquals = $request->validate([
            'business_id' => 'nullable|integer|min:0',
            'payment_status' => 'nullable|integer|min:0',
            'status' => 'nullable|integer|min:0',
        ]);

        // for query filter
        $colLike = $request->validate([]);


        try {
            $corporate = null;
            if ($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
                $corporateIds = [$request->corporate_id];
            }

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                // date for query filter
                $monthQuery = [];
                if ($request->date_start && $request->date_end) {
                    $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);
                    $dateStart = $dateStart->copy()->startOfDay();
                    $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end);
                    $dateEnd = $dateEnd->copy()->endOfDay();

                    $monthQuery = [
                        ['reassessments.created_at', '>=', $dateStart],
                        ['reassessments.created_at', '<=', $dateEnd],
                    ];
                }

                $query = [];

                if($request->tax_office_id) {
                    $query[] = ['corporates.tax_office_id', '=', $request->tax_office_id];
                }

                if($request->company_name) {
                    $query[] = ['corporates.company_name', 'LIKE', '%' .$request->company_name. '%'];
                }
                
                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['reassessments.' . $safeTableCol, '=', $userInput]
                    ]);
                }

                foreach ($colLike as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        ['reassessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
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
                // filters that are not the table cols
                $businessIdQuery = [];
                if($request->businesses_business_id) {
                    $businessIdQuery = array_merge($businessIdQuery, [
                        ['businesses.business_id', '=', $request->businesses_business_id]
                    ]);
                }
                // filters that are not the table cols
                $businessNameQuery = [];
                if($request->business_name) {
                    $businessNameQuery = array_merge($businessNameQuery, [
                        ['businesses.business_name', '=', $request->business_name]
                    ]);
                }
                // find the reassessments

                $reassessments = DB::table('reassessments')
                    ->leftJoin('corporates', 'corporates.id', '=', 'reassessments.corporate_id')
                    ->leftJoin('businesses', 'businesses.id', '=', 'reassessments.business_id')
                    ->leftJoin('tax_offices', 'tax_offices.id', '=', 'corporates.tax_office_id') 
                    ->leftJoin('annual_return_assessments', 'annual_return_assessments.id', '=', 'reassessments.annual_return_assessment_id')
                    ->leftJoin('invoices', 'invoices.reassessment_id', '=', 'reassessments.id')
                    ->whereIn('reassessments.corporate_id', $corporateIds)
                    ->where($monthQuery)
                    ->where($yearQuery)
                    ->where($businessIdQuery)
                    ->where($businessNameQuery)
                    ->where($query) // check for ambiguity
                    ->select(
                        'reassessments.id',
                        'reassessments.corporate_id',
                        'reassessments.amount',
                        'reassessments.penalty',
                        'reassessments.interest',
                        'reassessments.status',
                        'reassessments.created_at',
                        'reassessments.payment_status',
                        'reassessments.forwarded_to',
                        'reassessments.annual_return_assessment_id',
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
                        "invoices.invoice_number"
                    )
                    ->groupBy('reassessments.id')
                    ->orderBy('reassessments.created_at', 'desc');

                if($request->per_page) {
                    $reassessments = $reassessments->paginate((int)$request->per_page);
                    $responseData = $reassessments;
                } else {
                    $reassessments = $reassessments->get();
                    $responseData = [];
                    $responseData['data'] = $reassessments;
                }  

                if ($reassessments && $reassessments->count() > 0) {
                    $responseMessage = 'Reassessments found';
                } else {
                    $responseMessage = 'No reassessments found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'ReassessmentController@list'));

        return response()->json($res);
    }

    /**
     * get reassessment collection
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
            "business_id" => ['required',"integer","exists:asset_taxpayer,business_id"]
        ]);

        // for query filter
        $colEquals = $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
            'business_id' => 'nullable|integer|min:0',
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

                // for query filter
                $query = [];

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput]
                    ]);
                }
                // $query = array_merge($query,['reassessments.business_id' => $request->business_id]);//this will be looked into later
                // find the records matching the query
                if ($corporateIds) {
                    $reassessments = Reassessment::where($query)
                        ->whereIn('corporate_id', $corporateIds)
                        ->with([
                            'business:id,business_id,business_name,business_address',
                            'invoice', 
                            'reassessedItems', 
                            'reassessmentAppeals',
                            'corporate:id,taxpayer_id'
                        ]);
                    } else {
                        $reassessments = Reassessment::where($query)
                        ->with([
                            'business:id,business_id,business_name,business_address',
                            'invoice', 
                            'reassessedItems', 
                            'reassessmentAppeals',
                            'corporate:id,taxpayer_id'
                    ]);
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
                    $responseMessage = 'reassessments found';
                } else {
                    $responseMessage = 'No reassessments found';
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
     * 
     * get the reassessment matching the id in the request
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
                // and find the reassessment of interest            
                $reassessment = Reassessment::where([
                    'id' => $id,
                    'corporate_id' => $request->corporate_id,
                ])->with(
                    'business:id,business_id,business_name,business_address',
                    'reassessedItems', 'annualReturn:id,under_remittance',
                    'reassessmentAppeals')->first();
                if (!$reassessment) {
                    $responseMessage = 'No such reassessment for your organization';
                } else {
                    $responseData = $reassessment;
                    $responseData['invoice'] = Invoice::where('reassessment_id', $reassessment->id)->first();
                    $responseMessage = 'reassessment found';
                    $status = true;
                }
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
     * 
     * creates a resassesment
     * 
     */
    public function store(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // validate input
        $request->validate([
            // 'reassessed_items' => 'required|array',
            "annual_return_assessment_id" => 'required|integer|exists:annual_return_assessments,id',
            // 'reassessed_items' => 'required|array|min:1',
            'penalty' => 'nullable|integer|min:0|max:100',
            'interest' => 'nullable|integer|min:0|max:100',
            'comment' => 'nullable|string|max:1000',
        ]);

        // validate reassessed items
        $reassessedItems = [];
        $reassessedItemsErrors = [];

        $itemCount = 0;
        /* I commented out this part of the code todat being the 15 of december 2021 because the project requirement has changed
        */
        // foreach ($request->reassessed_items as $item) {
        //     $itemCount++; 

        //     $reassessedItem = Validator::make($item, [
        //         'item_description' => 'required|string',
        //         'amount' => 'required|numeric',
        //         'id' => 'nullable|integer|exists:reassess_items,id',
        //         'delete' => 'nullable|boolean'
        //     ]);

        //     if ($reassessedItem->fails()) {
        //         $reassessedItemsErrors[$itemCount] = $reassessedItem->errors()->all();
        //     } else {
        //         $reassessedItems[] = $item;
        //     }
        // }

        $user = User::find(auth()->id());

        DB::beginTransaction();

        try {
            // check if reassessment already exist for the assessment id
            $annualReturn = AnnualReturn::find($request->annual_return_assessment_id);
            $corporate = Corporate::where('id', $annualReturn->corporate_id)->first();
            $reassessment = Reassessment::where('annual_return_assessment_id', $annualReturn->id)->first();

            // corporate must belong to the tax office
            if ($user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'It seems the annual return does not belong to an organization under your tax office.';
            } elseif (count($reassessedItemsErrors) > 0) {
                $responseData['reassessed_items_errors'] = $reassessedItemsErrors;
                $responseMessage = 'Please check and correct errors in reassessed items.';
            }
            // Annual return approved and case closed?
            elseif ($annualReturn->revenue_board_approval_status == AnnualReturn::APPROVED) {
                $responseMessage = 'Annual return already approved. No further editing allowed.';
            }
            // Reassessment issued already?
            elseif ($reassessment && $reassessment->issued == Reassessment::ISSUED) {
                $responseMessage = 'Reassessment already issued for this annual return. No further editing allowed.';
            }
            // all checks passed...
            else {
                if ($reassessment) { // update
                } else { // create
                    // Penalty and Interest are expressed in percentage
                    $interestAmount=0;
                    $penaltyAmount=0;
                    $penalty = $request->penalty? $request->penalty:0;
                    $interest = $request->interest? $request->interest:0;
                    if($penalty > 0){
                        $penaltyAmount = ($penalty/100)*$annualReturn->under_remittance;
                    }
                    if($interest > 0){
                        $interestAmount = ($interest/100)*$annualReturn->under_remittance;
                    }
                    $reassessedAmount = $annualReturn->under_remittance + $penaltyAmount + $interestAmount;
                    $data = [
                        'corporate_id' => $annualReturn->corporate_id,
                        'business_id' => $annualReturn->business_id,
                        'message' => $request->message,
                        'annual_return_assessment_id' => $request->annual_return_assessment_id,
                        'user_id' => $user->id,
                        'penalty'=>$penaltyAmount,
                        'penalty_rate'=>$penalty,
                        'interest'=>$interestAmount,
                        'interest_rate'=>$interest,
                        'amount' => $reassessedAmount
                    ];

                    $reassessment = Reassessment::create($data);
                }

                // issue the reassessment
                $reassessment->issued = true;
                $reassessment->save();

                // annual return                    
                $annualReturn->revenue_board_approval_status = AnnualReturn::REASSESSED_OR_REJECTED;
                $annualReturn->save();

                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $corporate->email,
                    'reassessment',
                    [
                        'name' => $corporate->company_name,
                        'due_date' => Carbon::parse($annualReturn->due_date)->format('Y'),
                        'link_login' => config('const.appHomeUrl'),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                // save comment
                if ($request->comment) {
                    ReassessmentComment::create([
                        'comment' => $request->comment,
                        'reassessment_id' => $reassessment->id,
                        'corporate_id' => $annualReturn->corporate_id,
                        'user_id' => $user->id,
                    ]);
                }

                $reassessment->comments;
                $responseData = $reassessment;
                $responseMessage = 'Reassessment issued successfully.';
                $status = true;

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send notification email.';
                    if(isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Email notification sent.';
                } 

                // add this user action to timeline
                Timeline::create([
                    'title' => $user->name . ' issued reassessment',
                    'user_id' => $user->id,
                    'corporate_id' => $corporate->id,
                    'tax_office_id' => $user->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);

                DB::commit();
            }
        } catch (Throwable $e) {
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Reassessment'));

        return response()->json($res);
    }

    /**
     * 
     * Issue reassessment
     * 
     */
    public function issueReassessment(Request $request)
    {

        $responseData = null; 
        $error = null;
        $status = false;
        $responseMessage = '';

        // validate input
        $request->validate([
            'message' => 'required|string',
            "reassessment_id" => 'required|integer|exists:reassessments,id',
            "corporate_id" => 'required|integer|exists:corporates,id',
        ]);

        $user = User::find(auth()->id());

        DB::beginTransaction();

        try {
            // check if reassessment exist for the assessment id
            $reassessment = Reassessment::find($request->reassessment_id);
            $corporate = Corporate::find($request->corporate_id);

            $annualReturn = $reassessment->annualReturn;

            // corporate must belong to the tax office
            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'It seems you selected a corporated that is not under your tax office.';
            }
            // Reassessment issued and case closed?
            elseif ($reassessment && $reassessment->issued == Reassessment::ISSUED) {
                $responseMessage = 'Reassessment issued. No further editing allowed.';
            } elseif ($reassessment && (($reassessment->forwarded_to == Role::TO_EDITOR && $user->hasRole('revenue_manager')) || ($reassessment->forwarded_to == Role::TO_MANAGER && $user->hasRole('revenue_editor')))) {
                $to = $user->hasRole('revenue_manager') ? 'editor' : 'manager';
                $responseMessage = 'This reassessment was forwarded to ' . $to;
            } elseif ($reassessment && $reassessment->corporate_id != $request->corporate_id) {
                $responseMessage = 'The selected reassessment does not belong to the selected corporate.';
            } elseif ($user->hasRole('revenue_editor') && ($request->issued || $request->issued == false)) {
                $responseMessage = 'You do not have the permission to update assessment status.';
            }
            // if this will be a new record, it has to be created by the editor
            elseif (!$reassessment && !$user->hasRole('revenue_editor')) {
                $responseMessage = 'A new reassessment should be created by the editor.';
            }
            // if issued, no further action
            elseif ($reassessment && $reassessment->issued == Reassessment::ISSUED) {
                $responseMessage = 'This reassessment is already issued.';
            } else {

                $reassessment->message = $request->message;
                $reassessment->issued = true;
                $reassessment->save();
                $reassessment->comments;

                if ($annualReturn) {
                    $annualReturn->revenue_board_approval_status = AnnualReturn::REASSESSED_OR_REJECTED;
                    $annualReturn->save();

                    $sendEmail = EmailUtils::sendEmail(
                        config('mail.from.address'),
                        $corporate->email,
                        'reassessment',
                        [
                            'name' => $corporate->company_name,
                            'due_date' => Carbon::parse($annualReturn->due_date)->format('Y'),
                            'link_login' => config('const.appHomeUrl'),
                            'image_1' => 'images/email/logo.jpg',
                            'image_2' => 'images/email/banner.jpg',
                            'image_3' => 'images/email/visit-portal.png'
                        ]
                    );
                }

                $responseData = $reassessment;
                $responseMessage = 'Reassessment issued successfully.';
                $status = true;

                // save this action to timeline
                Timeline::create([
                    'title' => $user->name . ' issued reassessment',
                    'user_id' => $user->id,
                    'corporate_id' => $corporate->id,
                    'tax_office_id' => $user->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);

                DB::commit();
            }
        } catch (Throwable $e) {
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Approve Reassessment'));

        return response()->json($res);
    }
}

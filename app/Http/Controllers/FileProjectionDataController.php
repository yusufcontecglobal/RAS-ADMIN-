<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AssetTaxpayer;
use App\Models\Corporate;
use App\Models\FileProjectionData;
use App\Models\FileProjection;
use App\Models\Employee;
use App\Models\FileProjectionComment;
use App\Models\Role;
use App\Models\Timeline;
use App\User;
use Illuminate\Http\Request;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\Services\AssessmentUtils;
use App\Services\EmailUtils;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Throwable;

class FileProjectionDataController extends Controller
{
    /**
     * Forward projection between editor and manager
     *
     * @return \Illuminate\Http\Response
     */


    public function getApprovedProjections(Request $request)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        
        $request->validate([
            // 'projection_year' => 'required|digits:4|integer|min:1900|max:' . (date('Y')),
            // 'corporate_id' => 'required|integer|exists:corporates,id',
            'annual_projection_id' => 'required|string|exists:file_projection_data,annual_projection_id',
            'business_id' =>'required|exists:businesses,id|exists:file_projection_data,business_id',
            ''
        ]);

        try {

            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                $request->merge([
                    'corporate_id' => auth()->user()->corporate_id
                ]);
            }

            $response = DB::table('file_projection_data')
                ->leftJoin('employees', 'file_projection_data.employee_id', '=', 'employees.id')
                ->leftJoin('corporates', 'file_projection_data.corporate_id', 'corporates.id')
                ->leftJoin('businesses', 'file_projection_data.business_id', 'businesses.id')
                ->leftJoin('applications', 'file_projection_data.created_by_app_id', 'applications.id')
                ->leftJoin('file_projections', 'file_projections.projection_id', 'file_projection_data.projection_id')
                ->select(
                        "file_projection_data.projection_id",
                        "file_projection_data.annual_projection_id",
                        "employees.first_name",
                        "employees.last_name",
                        "employees.email",
                        "employees.bvn",
                        "employees.tin",
                        "employees.taxpayer_id",
                        "employees.designation",
                        "corporates.company_name as company_name",
                        "businesses.business_id",
                        "businesses.business_name",
                        "businesses.id as business_primary_id",
                        "file_projection_data.corporate_id",
                        "file_projection_data.employee_id",
                        "file_projection_data.created_by_app_id as app_id",
                        "file_projection_data.projection_year",
                        "file_projection_data.month",
                        "file_projection_data.gross_income",
                        "file_projections.gross_income",
                        "file_projections.basic",
                        "file_projections.rent",
                        "file_projections.transport",
                        "file_projections.other_income",
                        "file_projection_data.nontaxable_income",
                        "file_projection_data.taxable_income",
                        "file_projection_data.tax_due",
                        //  DB::raw('sum(file_projections.rent + file_projections.basic + file_projections.transport + file_projections.other_income) as total_income'),
                        "applications.name as file_from",
                        "file_projection_data.created_at as date_approved")
                ->where('file_projection_data.business_id', '=', $request->business_id)
                ->where('file_projection_data.annual_projection_id', '=', $request->annual_projection_id);
           
            if ($response->count() < 1) {
                $response = "failure";
                $responseMessage = "No record found";
            } else {
                if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                    $response->where('file_projection_data.corporate_id', $user->corporate_id);
                } else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                    $response->where('corporates.tax_office_id', $user->tax_office_id);
                } else {
                    $response;
                }

                if ($request->has('employee_id') && $request->employee_id != '') {
                    $response->where('file_projection_data.employee_id', '=', $request->employee_id);
                }
                if ($request->has('bvn') && $request->bvn != '') {
                    $response->where('employees.bvn', '=', $request->bvn);
                }
                if ($request->has('email') && $request->email != '') {
                    $response->where('employees.email', 'LIKE', '%' . $request->email . '%');
                }
                if ($request->has('app_id') && $request->app_id != '') {
                    $response->where('file_projection_data.created_by_app_id', '=', $request->app_id);
                }
                if ($request->has('corporate_id') && $request->corporate_id != '') {
                    $response->where('file_projection_data.corporate_id', '=', $request->corporate_id);
                }
                if ($request->has('company_name') && $request->company_name != '') {
                    $response->where('corporates.company_name', 'LIKE', '%' . $request->company_name . '%');
                }

                if ($request->has('month') && $request->month != '') {
                    $response->where('file_projection_data.month', '=', $request->month);
                }
                if (($request->has('date_from') && $request->date_from != '') || ($request->has('date_to') && $request->date_to != '')) {
                    $response->whereBetween('file_projection_data.created_at', [$request->date_from, Carbon::createFromFormat('Y-m-d', $request->date_to)->endOfDay()]);
                }

                if ($request->per_page) {
                    $response = $response->latest('file_projection_data.created_at')->paginate((int)$request->per_page);
                } else {
                    $response = $response->latest('file_projection_data.created_at')->get();
                }

                if ($response->count() > 0) {
                    $status = true;
                    $responseMessage = "Records fetched successfully";
                    
                } else {
                    $response = null;
                    $responseMessage = "No record found";
                }
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Approved File Projections'));

        return response()->json($res);
    }

    public function getApprovedProjectionsRecord(Request $request)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';
      
        try {

            $user = User::find(auth()->id());

            $response = DB::table('file_projection_data')
                ->leftJoin('corporates', 'file_projection_data.corporate_id', 'corporates.id')
                ->leftJoin('businesses', 'file_projection_data.business_id', 'businesses.id')
                ->leftJoin('employees', 'file_projection_data.employee_id', 'employees.id')
                ->leftJoin('applications', 'file_projection_data.created_by_app_id', 'applications.id')
                ->select(
                        "file_projection_data.annual_projection_id",
                        "corporates.company_name as company_name",
                        "corporates.id as corporate_primary_id",
                        "businesses.business_name as business_name",
                        "businesses.business_id",
                        "businesses.id as business_primary_id",
                        "file_projection_data.corporate_id",
                        "file_projection_data.created_by_app_id as app_id",
                        "file_projection_data.projection_year",
                        "file_projection_data.projection_id",
                        "file_projection_data.employee_id",
                        "file_projection_data.month",
                        "file_projection_data.gross_income",
                        "file_projection_data.nontaxable_income",
                        "file_projection_data.taxable_income",
                        "file_projection_data.tax_due",
                        "applications.name as file_from",
                        DB::raw('count(distinct file_projection_data.employee_id) as employee_count'),
                        DB::raw('sum(distinct file_projection_data.tax_due) as annual_tax_due'),
                        "file_projection_data.created_at as date_approved")
                ->groupBy('file_projection_data.annual_projection_id');
                // ->groupBy('file_projection_data.projection_year');

            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                $response->where('file_projection_data.corporate_id', $user->corporate_id);
            } else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                $response->where('corporates.tax_office_id', $user->tax_office_id);
            } else {
                $response;
            }

            if ($request->has('app_id') && $request->app_id != '') {
                $response->where('file_projection_data.created_by_app_id', '=', $request->app_id);
            }
            if ($request->has('corporate_id') && $request->corporate_id != '') {
                $response->where('file_projection_data.corporate_id', '=', $request->corporate_id);
            }
            if ($request->has('company_name') && $request->company_name != '') {
                $response->where('corporates.company_name', 'LIKE', '%' . $request->company_name . '%');
            }
            if ($request->has('business_name') && $request->business_name != '') {
                $response->where('businesses.business_name', 'LIKE', '%' . $request->business_name . '%');
            }
            if (($request->has('date_from') && $request->date_from != '') || ($request->has('date_to') && $request->date_to != '')) {
                $response->whereBetween('file_projection_data.created_at', [$request->date_from, Carbon::createFromFormat('Y-m-d', $request->date_to)->endOfDay()]);
            }
            if ($request->per_page) {
                $response = $response->latest('file_projection_data.created_at')->paginate((int)$request->per_page);
            } else {
                $response = $response->latest('file_projection_data.created_at')->get();
            }

            if ($response->count() > 0) {
                $status = true;
                $responseMessage = "Records fetched successfully";
            } else {
                $response = null;
                $responseMessage = "No record found";
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Approved Projections on Yearly Basis'));

        return response()->json($res);
    }

    public function getSingleApprovedProjection(Request $request, $id)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $user = User::find(auth()->id());

            $response = DB::table('file_projection_data')
                ->leftJoin('employees', 'file_projection_data.employee_id', '=', 'employees.id')
                ->leftJoin('corporates', 'file_projection_data.corporate_id', '=', 'corporates.id')
                ->leftJoin('businesses', 'file_projection_data.business_id', '=', 'businesses.id')
                ->selectRaw("file_projection_data.projection_id,
                        employees.first_name,
                        employees.last_name,
                        employees.email,
                        employees.bvn,
                        employees.tin,
                        employees.taxpayer_id,
                        employees.designation,
                        file_projection_data.corporate_id,
                        corporates.company_name,
                        corporates.id as corporate_primary_id,
                        file_projection_data.employee_id,
                        file_projection_data.projection_year,
                        file_projection_data.month,
                        file_projection_data.nontaxable_income,
                        file_projection_data.taxable_income,
                        file_projection_data.tax_due,
                        businesses.business_name,
                        businesses.business_id,
                        businesses.id as business_primary_id,
                        file_projection_data.created_at as date_approved"
                    );

            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                $response = $response->where(['projection_id' => $id, 'file_projection_data.corporate_id' => $user->corporate_id])->first();
            } else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                $response = $response->where(['projection_id' => $id, 'corporates.tax_office_id' => $user->tax_office_id])->first();
            } else {
                $response = $response->where(['projection_id' => $id])->first();
            }
            if ($response) {
                $status = true;
                $responseMessage = "ok";
            } else {
                $responseMessage = "No record found";
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Single Approved File Projections'));

        return response()->json($res);
    }

    public function getApprovedProjectionsByCorporates(Request $request)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $user = User::find(auth()->id());

            $response = DB::table('file_projection_data')
                ->leftJoin('corporates', 'file_projection_data.corporate_id', '=', 'corporates.id')
                ->leftJoin('businesses', 'businesses.corporate_id', '=', 'corporates.id')
                ->leftJoin('file_projections', 'file_projections.corporate_id', '=', 'corporates.id')
                ->selectRaw("file_projections.annual_projection_id,
                        corporates.company_name as company_name,
                        file_projections.taxpayer_id,
                        file_projection_data.corporate_id as corporate_id,
                        file_projection_data.projection_year as projection_year,
                        file_projections.created_by_app_id as app_id,
                        file_projections.forwarded_to,
                        file_projections.created_at as date_filed,
                        businesses.business_name,
                        businesses.business_id,
                        businesses.id as business_primary_id,
                        sum(file_projection_data.tax_due) as expected_annual_tax");

            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                $response->where(['file_projection_data.corporate_id' => $user->corporate_id, 'file_projections.file_projection_status' => '1']);
            } else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                $response->where(['corporates.tax_office_id' => $user->tax_office_id, 'file_projections.file_projection_status' => '1'])
                    ->groupBy('file_projections.annual_projection_id');
            } else {
                $response->where(['file_projections.file_projection_status' => '1'])
                    ->groupBy('file_projections.annual_projection_id');
            }

            if ($request->has('projection_year') && $request->projection_year != '') {
                $response->where('file_projection_data.projection_year', '=', $request->projection_year);
            }
            if ($request->has('company_name') && $request->company_name != '') {
                $response->where('corporates.company_name', 'LIKE', '%' . $request->company_name . '%');
            }
            if ($request->has('corporate_id') && $request->corporate_id != '') {
                $response->where('file_projection_data.corporate_id', '=', $request->corporate_id);
            }
            if ($request->has('app_id') && $request->app_id != '') {
                $response->where('file_projections.created_by_app_id', '=', $request->app_id);
            }
            if ($request->has('annual_projection_id') && $request->annual_projection_id != '') {
                $response->where('file_projections.annual_projection_id', '=', $request->annual_projection_id);
            }
            if (($request->has('date_from') && $request->date_from != '') || ($request->has('date_to') && $request->date_to != '')) {
                $response->whereBetween('file_projection_data.created_at', [$request->date_from, Carbon::createFromFormat('Y-m-d', $request->date_to)->endOfDay()]);
            }

            if ($request->per_page) {
                $response = $response->latest('file_projection_data.created_at')->paginate((int)$request->per_page);
            } else {
                $response = $response->latest('file_projection_data.created_at')->get();
            }

            if ($response->count() > 0) {
                $status = true;
                $responseMessage = "Records fetched successfully";
            } else {
                $response = null;
                $responseMessage = "No record found";
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All File Projections'));

        return response()->json($res);
    }


    public function forward(Request $request)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';
        $responseData=null;

        $user = User::find(auth()->id());

        if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor')) {
        
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|exists:employees,corporate_id',
            'business_id' => 'required|exists:employees,business_id',
            'annual_projection_id' => 'required|exists:file_projections,annual_projection_id',
            'comment' => 'nullable|string|max:10000',
            'projection_year' => 'required|digits:4|integer|min:1900|max:' . (date('Y')),
        ]);

        try {
            $fileProjection =
                FileProjection::where([
                    'annual_projection_id' => $request->annual_projection_id,
                    'corporate_id' => $request->corporate_id,
                    'projection_year' => $request->projection_year,
                    'file_projection_status' => '0',
                    'business_id' =>$request->business_id
                ])->get();
        
        
            $forwardTo = $user->hasRole('corporate_manager') || $user->hasRole('revenue_manager') ? Role::TO_EDITOR : Role::TO_MANAGER; // role 1 = manager. 2 = editor
           
            $applicationId = $user->hasRole('corporate_editor') || $user->hasRole('corporate_manager') ? Application::SELF_SERVICE : Application::TAX_ADMIN;

            $corporate = Corporate::find($request->corporate_id);
            
           //check if this corporate is deactivated
           if($corporate && $corporate->active_status == AssetTaxpayer::TAXPAYER_INACTIVE){
            $responseMessage = "This corporate is not active";
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData ? $responseData : $response);
            return $res;
        }

            for ($i = 0; $i < count($fileProjection); $i++) {

                // user from corporate PAYE app cannot access if projection was filed by user from Admin portal and vise-versa
                // Is there any reason for this? Until reason is ascertained, I will remove this check for now
                // if ($fileProjection[$i]->created_by_app_id != $applicationId) {
                //     $responseMessage = "Annual file projection not created from your domain";
                // }
                // 
                if (($user->hasRole('revenue_editor') || $user->hasRole('revenue_manager')) && ($user->tax_office_id != $corporate->tax_office_id)) {
                    $responseMessage = 'It seems this corporate is not under your tax office';
                }
                // Logged in user must have revenue manager, revenue editor role to access this or at least belong to the same corporate
                else if ($request->corporate_id != $corporate->id && (!$user->hasRole('revenue_manager') || !$user->hasRole('revenue_editor'))) {
                    $responseMessage = "Corporate Id does not match";
                }
                // manager or editor cannot forward to themselves respectively
                else if ($fileProjection[$i]->forwarded_to == $forwardTo) {
                    $responseMessage = "You cannot forward to yourself";
                }
                // If attempting to forward to the personnel who has already been forwarded to
                else if (($request->corporate_id == $corporate->id || $user->hasRole('revenue_editor') || $user->hasRole('revenue_manager')) && $fileProjection[$i]->forwarded_to == $forwardTo) {
                    $responseMessage = "Already forwarded";
                } else {


                    if (($corporate->id == $request->corporate_id && $user->hasRole('corporate_editor')) || $user->hasRole('revenue_editor')) {

                        $status = true;
                        $fileProjection[$i]->forwarded_to = '2';
                        $fileProjection[$i]->date_forwarded = now();
                        $fileProjection[$i]->save();
                        $fileProjection[$i]->fresh();

                        $response = FileProjectionComment::where('annual_projection_id', $fileProjection[$i]->annual_projection_id)->latest()->first();

                        $rolesDisplayName = Role::default_display_name();
                        $role_display_name = "manager";
                        if($user->hasRole('revenue_editor') && $fileProjection[$i]->forwarded_to == 2){
                            $role_display_name = $rolesDisplayName['revenue_manager'];
                        } elseif($user->hasRole('corporate_editor') && $fileProjection[$i]->forwarded_to == 2){
                            $role_display_name = $rolesDisplayName['corporate_manager'];
                        }
                        $responseMessage = "Annual projection forwarded to the " . $role_display_name . " successfully";
                    } else if (($corporate->id == $request->corporate_id && $user->hasRole('corporate_manager')) || $user->hasRole('revenue_manager')) {

                        $status = true;

                        $fileProjection[$i]->forwarded_to = '1';
                        $fileProjection[$i]->date_forwarded = now();
                        $fileProjection[$i]->save();
                        $fileProjection[$i]->fresh();

                        $response = FileProjectionComment::where('annual_projection_id', $fileProjection[$i]->annual_projection_id)->latest()->first();

                        $rolesDisplayName = Role::default_display_name();
                        $role_display_name = "editor";
                        if($user->hasRole('revenue_manager') && $fileProjection[$i]->forwarded_to == 1){
                            $role_display_name = $rolesDisplayName['revenue_editor'];
                        } elseif($user->hasRole('corporate_manager') && $fileProjection[$i]->forwarded_to == 1){
                            $role_display_name = $rolesDisplayName['corporate_editor'];
                        }
                        $responseMessage = "Annual projection forwarded to the " . $role_display_name . " successfully";
                    } else {
                        $responseMessage = "You do not have permission to perform this operation";
                    }
                }

                if ($i == 0) {

                    if ($request->comment) {

                        FileProjectionComment::create([
                            'comment' => $request->comment,
                            'corporate_id' => $request->corporate_id,
                            'user_id' => $user->id,
                            'projection_year' => $fileProjection[$i]->projection_year,
                            'annual_projection_id' => $fileProjection[$i]->annual_projection_id,
                            'created_by_app_id' => $fileProjection[$i]->created_by_app_id
                        ]);

                        Timeline::create([
                            'title' => $user->name . ' forwarded annual projection',
                            'user_id' => $user->id,
                            'corporate_id' => $corporate->id,
                            'tax_office_id' => $user->tax_office_id,

                            'role_id' => auth()->user()->role_id,
                            'application_id' => auth()->user()->application_id,
                        ]);
                    }

                    if ($user->hasRole('corporate_editor')) {
                        
                        $query = [
                            'users.corporate_id' => $fileProjection[$i]->corporate_id,
                            'roles.name' => 'corporate_editor'
                        ];
                    } elseif ($user->hasRole('corporate_manager')) {
                        $query = [
                            'users.corporate_id' => $fileProjection[$i]->corporate_id,
                            'roles.name' => 'corporate_manager'
                        ];
                    } elseif ($user->hasRole('revenue_editor')) {
                        $query = [
                            'users.tax_office_id' => $user->tax_office_id,
                            'roles.name' => 'revenue_manager'
                        ];
                    } else {
                        $query = [
                            'users.tax_office_id' => $user->tax_office_id,
                            'roles.name' => 'revenue_editor'
                        ];
                    }


                    $managerEmail = DB::table('users')
                        ->leftJoin('roles', 'users.role_id', 'roles.id')
                        ->select('users.id', 'users.name', 'users.email', 'roles.name')
                        ->where($query)->first()->email;
         
                    $sendEmail = EmailUtils::sendEmail(
                        config('mail.from.address'),
                        $managerEmail,
                        'forward-projection',
                        [
                            'name' => $user->name,
                            'year' => $fileProjection[$i]->projection_year,
                            'company_name' => $corporate->company_name,
                            'link_notification_options' =>  url(config('const.appHomeUrl')),
                            'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                            'image_1' => 'images/email/logo.jpg',
                            'image_2' => 'images/email/banner.jpg'
                        ]
                    );
                   
                    if (!$sendEmail || !$sendEmail['status']) {
                        $responseMessage .= " but Email not sent";
                        if (isset($sendEmail['message'])) {
                            $error = $sendEmail['message'];
                        }
                    }
                } else {
                    continue;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Forward Projection'));

        return response()->json($res);
    }

    // Approve projection by manager
    public function approve(Request $request)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'corporate_id' => 'required|integer',
            'business_id' => 'required|integer|exists:file_projections',
            'projection_year' => 'required|digits:4|integer|min:1900|max:' . (date('Y')),
        ]);

        $user = User::find(auth()->id());
        $corporate = Corporate::find($request->corporate_id);


        try {

            $fileProjections = FileProjection::where([
                'corporate_id' => $request->corporate_id, 'projection_year' => $request->projection_year, 'file_projection_status' => '0',
                 'business_id'=>$request->business_id
            ])->get();

            $applicationId = $user->hasRole('corporate_manager') ? Application::SELF_SERVICE : Application::TAX_ADMIN;

            // user from corporate PAYE app cannot access if projection was filed by user from Admin portal and vise-versa 
          
            if (($user->hasRole('revenue_editor') || $user->hasRole('revenue_manager')) && ($user->tax_office_id != $corporate->tax_office_id)) {
                $responseMessage = 'It seems this corporate is not under your tax office';
            }
            // 
            else if (($corporate->id == $request->corporate_id && $user->hasRole('corporate_manager')) || $user->hasRole('revenue_manager')) {

                // dd($fileProjections->count());
                if ($fileProjections->count() < 1) {
                    $response = "failure";
                    $responseMessage = "No record found";
                } else {
                    foreach ($fileProjections as $count => $fileProjection) {
                        // user from corporate PAYE app cannot access if projection was filed by user from Admin portal and vise-versa 
                        if ($fileProjection->created_by_app_id != $applicationId) {
                            $responseMessage = "Annual file projection not created from your domain";
                        }
                        // If not forwarded to the manager yet
                        else if ($fileProjection->forwarded_to != '2') {
                            $responseMessage = "Projection must be forwarded to the manager before it can be approved";
                        }
                        // If file projection has already been approved
                        else if ($fileProjection->file_projection_status == '1') {
                            $responseMessage = "Projection already filed";
                        } else {

                            $employeeRecord = Employee::where('id', $fileProjection->employee_id)->first();

                            $employeeData = new Employee();


                            $employeeData->gross_income = $employeeRecord->gross_income;
                            $employeeData->cra = $employeeRecord->cra;
                            $employeeData->pension = $employeeRecord->pension;
                            $employeeData->nhis = $employeeRecord->nhis;
                            $employeeData->nhf = $employeeRecord->nhf;
                            $employeeData->total_income = $employeeRecord->total_income;
                            // }

                            $assessmentUtils = new AssessmentUtils($employeeData);

                            if (!$assessmentUtils) {
                                $responseMessage = "Please check your details";
                            } else {

                                FileProjectionData::updateOrCreate([
                                    'projection_id' => $fileProjection->projection_id,
                                    'corporate_id' => $fileProjection->corporate_id,
                                    'business_id' => $fileProjection->business_id,
                                    'employee_id' => $fileProjection->employee_id,
                                    'projection_year' => $fileProjection->projection_year,
                                    'month' => $fileProjection->month,
                                    'created_by_app_id' => $fileProjection->created_by_app_id,
                                    'nontaxable_income' => $assessmentUtils->getNonTaxableIncome(),
                                    'taxable_income' => $assessmentUtils->getTaxableIncome(),
                                    'tax_due' => $assessmentUtils->getMontlyTaxDue(),
                                    'annual_projection_id' => $fileProjection->annual_projection_id,
                                    'gross_income'       => $employeeRecord->gross_income
                                ]);

                                $fileProjection->update(['file_projection_status' => '1']);
                            }

                            if ($count == 0) {

                                FileProjectionComment::where(['corporate_id' => $request->corporate_id, 'projection_year' => $request->projection_year, 'file_projection_status' => '0'])->update(['file_projection_status' => '1']);

                                Timeline::create([
                                    'title' => $user->name . ' filed annual projection',
                                    'user_id' => $user->id,
                                    'corporate_id' => $corporate->id,
                                    'tax_office_id' => $user->tax_office_id,

                                    'role_id' => auth()->user()->role_id,
                                    'application_id' => auth()->user()->application_id
                                ]);

                                $status = true;
                                $response = "success";
                                $responseMessage = "Annual projection filed";

                                $sendEmail = EmailUtils::sendEmail(
                                    config('mail.from.address'),
                                    $corporate->email,
                                    'approval-notification',
                                    [
                                        'name' => $corporate->company_name,
                                        'link_notification_options' =>  url(config('const.appHomeUrl')),
                                        'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                                        'image_1' => 'images/email/logo.jpg',
                                        'image_2' => 'images/email/banner.jpg',
                                        'year'    => $request->projection_year
                                    ]
                                );

                                if (!$sendEmail || !$sendEmail['status']) {
                                    $responseMessage .= " but Email not sent";
                                    if (isset($sendEmail['message'])) {
                                        $error = $sendEmail['message'];
                                    }
                                }
                            }
                        }
                    }
                }
            } else {
                $status = false;
                $responseMessage = "You do not have permission to perform this operation";
            }
            // }
            // }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'File projection'));

        return response()->json($res);
    }
}

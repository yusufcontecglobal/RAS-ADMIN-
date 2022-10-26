<?php

namespace App\Http\Controllers;

use App\User;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class AuditTrailController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {

        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $user = User::find(auth()->id());

            $response = DB::table('audits')
                ->join('users', 'audits.user_id', 'users.id')
                ->select(
                    'audits.id',
                    'audits.user_type',
                    'users.name',
                    'audits.event',
                    'audits.auditable_type',
                    'audits.auditable_id',
                    'audits.old_values',
                    'audits.new_values',
                    'audits.url',
                    'audits.ip_address',
                    'audits.user_agent',
                    'audits.tags',
                    'audits.created_at',
                    'audits.updated_at',
                    'users.corporate_id'
                );

            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                $response->where('users.corporate_id', $user->corporate_id);
            } else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                $response->where('users.tax_office_id', $user->tax_office_id);
            } else {
                $response;
            }

            if ($request->has('user_type')) {
                $response->where('user_type', 'LIKE', $request->user_type);
            }
            if ($request->has('name')) {
                $response->where('users.name', 'LIKE', $request->name);
            }
            if ($request->has('ip_address')) {
                $response->where('ip_address', '=', $request->ip_address);
            }
            if ($request->has('event')) {
                $response->where('event', 'LIKE', $request->event);
            }
            if ($request->has('user_agent')) {
                $response->where('user_agent', 'LIKE', $request->user_agent);
            }

            $status = true;

            if ($request->per_page) {
                $response = $response->latest()->paginate((int)$request->per_page);
            } else {
                $response = $response->latest()->get();
            }

            // $response = $response->latest()->paginate($request->has('per_page') ? (int)$request->per_page : $response->count());
            $responseMessage =  "ok";
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Audit Trail Records'));

        return response()->json($res);
    }

    public function getRecentActivityLogCorporateWise(Request $request)
    {

        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $user = User::find(auth()->id());

            $response = DB::table('audits')
                ->join('users', 'audits.user_id', 'users.id')
                ->select(
                    'audits.id',
                    'audits.user_type',
                    'users.name',
                    'audits.event',
                    'audits.auditable_type',
                    'audits.auditable_id',
                    'audits.old_values',
                    'audits.new_values',
                    'audits.url',
                    'audits.ip_address',
                    'audits.user_agent',
                    'audits.tags',
                    'audits.created_at',
                    'audits.updated_at',
                    'users.corporate_id'
                );

            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                $response->where('users.corporate_id', $user->corporate_id)->limit(10);
            } else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                $response->where('users.tax_office_id', $user->tax_office_id)->limit(10);
            } else {
                $response->limit(10);
            }

            $status = true;
            $response = $response->latest()->get();
            $responseMessage =  "ok";
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Top 10 Audit Trail Records'));

        return response()->json($res);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Corporate;
use App\Models\Timeline;
use App\User;
use App\Models\Role;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class TimelineController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $request->validate([
            'per_page' => 'nullable|integer',
        ]);

        try {

            // For query filter
            if($user->actingForRevenue()) {
                if($user->hasRole('revenue_super_admin')) {
                    $query = [
                        ['timelines.application_id', '=', $user->application_id],
                    ];
                } else {
                    $query = [
                        ['timelines.application_id', '=', $user->application_id],
                        ['timelines.tax_office_id', '=', $user->tax_office_id],
                    ];
                }
            } else {
                $query = [
                    ['timelines.corporate_id', '=', $user->corporate_id],
                ];
            }

            // for query filter - users see timeslines of users with lower roles
            $roleIds = [];
            if($user->hasRole('revenue_super_admin')) { 
                $roleIds = [Role::USER_ROLES['revenue_manager']];
            } elseif($user->hasRole('revenue_manager')) {
                $roleIds = [Role::USER_ROLES['revenue_editor'], Role::USER_ROLES['revenue_viewer']];
            } elseif($user->hasRole('corporate_manager')) {
                $roleIds = [Role::USER_ROLES['corporate_editor'], Role::USER_ROLES['corporate_viewer']];
            }

            $timelines = DB::table('timelines')
                ->leftJoin('users', 'timelines.user_id', 'users.id')
                ->leftJoin('roles', 'timelines.role_id', 'roles.id')
                ->where($query)
                ->whereIn('timelines.role_id', $roleIds)
                ->select('timelines.id', 
                        'timelines.title', 
                        'timelines.body', 
                        'timelines.path', 
                        'timelines.item_date', 
                        'timelines.user_id', 
                        'users.name', 
                        'timelines.role_id as role_id', 
                        'roles.name as role_name', 
                        'roles.display_name as display_name', 
                        'timelines.corporate_id', 
                        'timelines.tax_office_id', 
                        'timelines.created_at', 
                        'timelines.updated_at')
                ->orderBy('timelines.created_at', 'desc');

            if ($request->per_page) {
                $timelines = $timelines->paginate((int)$request->per_page);
                $responseData = $timelines;
            } else {
                $timelines = $timelines->get();
                $responseData = [];
                $responseData['data'] = $timelines;
            }

            if ($timelines && $timelines->count() > 0) {
                $responseMessage = 'timelines found';
            } else {
                $responseMessage = 'No timelines found';
            }

            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Timelines'));

        return response()->json($res);
    }

    /**
     * 
     * get the resource matching the id in the request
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

                // and find the timeline of interest            
                $timeline = Timeline::where([
                    'id' => $id,
                    'corporate_id' => $request->corporate_id,
                ])->first();

                if (!$timeline) {
                    $responseMessage = 'No such timeline for your organization';
                } else {
                    $responseData = $timeline;
                    $responseMessage = 'timeline found';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Timelines'));

        return response()->json($res);
    }
}

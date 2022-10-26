<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Role;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Throwable;

/**
 * Handles CRUD operations for user Role related actions
 * 
 */
class RoleController extends Controller
{
    
    /**
     * get all roles
     */
    public function index(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            
            $responseData = Role::where([
                ['status', '=', 1],
                ['reference_id', '>', 0],
            ])->get();
            
            $responseMessage = 'Query ok';
            $status = true;

        }  catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Roles'));

        return response()->json($res);
    }

    /**
     * get roles based on application id
     */
    public function applicationRoles(Request $request, $id) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $app = Application::find($id);
            if($app) {

                $roles = Role::where([
                    ['status', '=', 1],
                    ['reference_id', '>', 0],
                    ['application_id', '=', $app->id],
                ])->get();

                $responseData = $roles;
                $responseMessage = 'Query ok';
                $status = true;

            } else {
                $responseMessage = 'There is no application with that id.';
            }

        }  catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Roles'));

        return response()->json($res);
    }
    
}

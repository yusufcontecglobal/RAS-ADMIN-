<?php

namespace App\Http\Controllers;

use App\Models\ScheduledTask;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\Services\ScheduledTaskUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class ScheduledTaskController extends Controller
{
    /**
     * get collection of scheduled tasks
     */
    public function index(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $colEquals = $request->validate([
           
        ]);

        $colLike = $request->validate([
           
        ]);

        try {

            $query = [];

            foreach($colEquals as $safeTableCol => $userInput) {

                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    [$safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($colLike as $safeTableCol => $userInput) {

                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    [$safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

            $tasks = ScheduledTask::where($query)->latest();

            if($request->per_page) {
                $tasks = $tasks->paginate((int)$request->per_page);
                $responseData = $tasks;
            } else {
                $tasks = $tasks->get();
                $responseData = [];
                $responseData['data'] = $tasks;
            }
                
            if ($tasks && $tasks->count() > 0) {
                $responseMessage = 'Query ok';
            } else {
                $responseMessage = 'No tasks record found for this query.';
            }

            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Scheduled Tasks'));

        return response()->json($res);
    }

    /**
     * 
     * get the resource matching the id in the request
     * 
     * */
    public function show(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $task = ScheduledTask::where('id', $id)->first();

            if($task) {
                $responseData = $task;
                $responseMessage = 'OK.';
                $status = true;
            } else {
                $responseMessage = 'No such task.';
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Scheduled Task'));

        return response()->json($res);
    }

    /**
     * Execute task
     */
    public function execute(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            "signatures"    => "required|array",
            "signatures.*"  => "required|string|distinct|exists:scheduled_tasks,signature",
        ]);
    
        try {

            $tasks = ScheduledTask::whereIn('signature', $request->signatures)->latest();

            if($request->per_page) {
                $tasks = $tasks->paginate((int)$request->per_page);
                $responseData = $tasks;
            } else {
                $tasks = $tasks->get();
                $responseData = [];
                $responseData['data'] = $tasks;
            }
            

            if ($tasks && $tasks->count() > 0) {
                $responseData = [];

                foreach($tasks as $task) {
                    Artisan::call($task->signature);
                    $responseData[] = trim(Artisan::output());
                }

                $status = true;
            } else {
                $responseMessage = 'No tasks record found for this query.';
            }
        
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Execute Task'));

        return response()->json($res);
    }

}

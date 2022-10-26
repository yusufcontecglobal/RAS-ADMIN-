<?php

namespace App\Http\Controllers;

use App\Models\Todo;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class TodoController extends Controller
{
    /**
     * 
     * create a todo
     */
    public function store(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->merge([
            'user_id' => auth()->id(),
        ]);
        $currentDateTime = Carbon::now();
        $newDateTime = Carbon::now()->addMonths(3);

        $validatedData = $request->validate([
            'user_id' => 'required|integer|exists:users,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'due_date' => 'required|date_format:Y-m-d|after_or_equal:' . Carbon::parse($currentDateTime)->format('Y-m-d') . '|before_or_equal:' .  Carbon::parse($newDateTime)->format('Y-m-d'),
            'priority' => 'nullable|integer|min:0|max:3'
        ]);

        try {
            $responseData = Todo::create($validatedData);
            $status = true;
            $responseMessage = 'To-Do created';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Todo'));

        return response()->json($res);
    }

    /**
     * 
     * get all todos belonging to user
     */
    public function index(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'date_start' => 'nullable|date_format:Y-m-d',
        ]);

        $colEquals = $request->validate([
            'priority' => 'nullable|integer|min:0|max:3',
            'done' => 'nullable|integer|min:0|max:1'
        ]);

        $colLike = $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:10000',
        ]);

        try {
            $query = [
                ['user_id', '=', auth()->id()],
            ];

            foreach($colEquals as $safeTableCol => $userInput) {

                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    [$safeTableCol, '=', $userInput],
                ]);
            }

            foreach($colLike as $safeTableCol => $userInput) {

                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    [$safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

            // date filter
            $monthQuery = [];
            if ($request->due_date) {

                $dateStartTemp = Carbon::createFromFormat('Y-m-d', $request->due_date);
                $dateStart = $dateStartTemp->copy()->startOfDay();
                $dateEndTemp = Carbon::createFromFormat('Y-m-d', $request->due_date);
                $dateEnd = $dateEndTemp->copy()->endOfDay();

                $monthQuery = [
                    ['due_date', '>=', $dateStart],
                    ['due_date', '<=', $dateEnd],
                ];
            }

            $todos = Todo::where($query)->where($monthQuery)->orderBy('due_date', 'asc');

            if($request->per_page) {
                $todos = $todos->paginate((int)$request->per_page);
                $responseData = $todos;
            } else {
                $todos = $todos->get();
                $responseData = [];
                $responseData['data'] = $todos;
            }
            
            if($todos && $todos->count() > 0) {
                $responseMessage = 'Todos found.';
            } else {
                $responseMessage = 'No todos matching query';
            }

            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Todos'));

        return response()->json($res);
    }

    /**
     * 
     * get the todo matching the id in the request
     */
    public function show(Request $request, $id) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $responseData = Todo::where('user_id', $id)->first();

            if($responseData) {
                $responseMessage = 'To-Do found.';
            } else {
                $responseMessage = 'No To-Do matching query';
            }

            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get a Todo'));

        return response()->json($res);
    }

    /**
     * 
     * update a single todo belonging to user
     */
    public function update(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $currentDateTime = Carbon::now();
        $newDateTime = Carbon::now()->addMonths(3);

        $validatedData = $request->validate([
            'id' => 'required|integer|exists:todos,id',
            'done' => 'nullable|boolean',            
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:10000',
            'due_date' => 'nullable|date_format:Y-m-d|after_or_equal:' . Carbon::parse($currentDateTime)->format('Y-m-d') . '|before_or_equal:' .  Carbon::parse($newDateTime)->format('Y-m-d'),
            'priority' => 'nullable|integer|min:0|max:3'
        ]);

        try {

            // find the todo thatv belong to the authemticated user, matching the id
            $todo = Todo::where([
                'id' => $request->id,
                'user_id' => auth()->id()
            ])->first();

            $priorityBefore = $todo->priority;
            $doneBefore = $todo->done;

            if($todo) {
                $todo->update($validatedData);
                $todo = $todo->fresh();
                $responseData = $todo;

                $responseMessage = 'To-Do updated.';

                if($request->has('done') && $request->done != $doneBefore) {
                    $responseMessage .= ' Status changed.';
                } 
                
                if($request->has('priority') && $request->priority != $priorityBefore) {
                    $responseMessage .= ' Priority updated.';
                }
            } else {
                $responseMessage = 'No such To-Do for this user.';
            }

            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update a Todo'));

        return response()->json($res);
    }

    /**
     * 
     * delete todos belonging to user
     */
    public function delete(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $ids = $request->validate([
            "ids"    => "required|array|max:1000",
            "ids.*"  => "required|integer|distinct|exists:todos,id",
        ]);

        DB::beginTransaction();

        try {

            $allQueryOk = true;
            $count = 0;
            $invalidids = '';
            
            for($i = 0; $i < count($ids['ids']); $i++) {
                
                $id = $ids['ids'][$i];
                
                // delete the todo that belongs to the auth user
                $todo = Todo::where([
                    'user_id' => auth()->id(),
                    'id' => $id
                ])->first();   
                
                if($todo) {
                    $todo->delete();
                    $count++;
                } else {
                    $allQueryOk = false;
                    $invalidids .= ($id . ', ');
                }

                if($allQueryOk) {
                    
                    DB::commit();

                    $status = true;
                    $responseMessage = $count . ' Todos deleted.';
                } else {
                    $responseMessage = 'Todos with ids ' . trim($invalidids, ', ') . ' do not belong to this user.';
                }
            }

        } catch (Throwable $e) {

            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Delete Todos'));

        return response()->json($res);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Throwable;

class AnnouncementController extends Controller
{

    /**
     * create announcement
     */
    public function store(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $validatedData = $request->validate([
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:2000',
            'start_date' => 'required|date_format:Y-m-d',
            'stop_date' => 'required|date_format:Y-m-d',
        ]);

        $validatedData['user_id'] = auth()->id();

        try {
            $responseData = Announcement::create($validatedData);
            $responseMessage = 'Announcement saved.';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create an Announcement'));

        return response()->json($res);
    }

    /**
     * update announcement
     */
    public function update(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $validatedData = $request->validate([
            'id' => 'required|integer|exists:announcements,id',
            'title' => 'required|string|max:255',
            'body' => 'required|string|max:2000',
            'start_date' => 'required|date_format:Y-m-d',
            'stop_date' => 'required|date_format:Y-m-d',
        ]);

        $validatedData['user_id'] = auth()->id();

        $announcement = Announcement::find($request->id);
        $announcement->update($validatedData);

        try {
            $responseData = $announcement;
            $responseMessage = 'Announcement updated.';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Announcement'));

        return response()->json($res);
    }

    /**
     * get announcements
     */
    public function index(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $query = [
            
        ];

        // get only active rows if user is not admin user, else, get all
        if(!$user || !$user->actingForRevenue()) {
            $query = [
                'active' => 1,
            ];
        }

        try {
            $responseData = Announcement::where($query)->orderBy('created_at', 'desc')->get();
            $responseMessage = 'Query ok';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Announcements'));

        return response()->json($res);
    }

    /**
     * get single announcement
     */
    public function show(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $query = [
            'id' => $id,
        ];
        // if user is not admin, show only if active
        if(!$user || !$user->actingForRevenue()) {
            $query = [
                'id' => $id,
                'active' => 1,
            ];
        }

        try {
            $announcement = Announcement::where($query)->first();

            if($announcement) {
                $responseMessage = 'Announcement found.';
                $status = true;
                $responseData = $announcement;
            } else {
                $responseMessage = 'No Announcement found';
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get single Announcement'));

        return response()->json($res);
    }
}

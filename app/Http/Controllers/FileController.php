<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Exception;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class FileController extends Controller
{

    public function fileUpload(Request $request)
    {
        $error = null;
        $status = false;
        $responseMessage = '';
        $response =null;
        try {
            $validated = Validator::make($request->all(),
                [
                    "file" => 'required|image|mimes:png,jpg,jpeg|max:2000'
                ],
                ['file.max'=>"For the profile image, Please select  from 2000KB below"]
            );
            if($validated->fails()){
                $responseMessage = implode($validated->errors()->all());
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
                write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'Image Upload'));
        
                return response()->json($res);
            }
            if ($request->file('file')) {

                $file = $request->file('file');
                // get file name
                $filenameWithExt = $request->file('file')->getClientOriginalName();
                $name = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                $fileName = str_replace(" ", "_", $name);
                $name = $fileName . '_' . time();
                $url = Storage::putFileAs('images', $file, $name . '.' . $file->extension());

                $status   = true;

                $response = ["url" => env('FILE_URL') . '/' . $url];
                $responseMessage  = "File uploaded successfully";
            }
        } catch (Throwable $e) {
            $status   = false;
            $response = "failure";
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'Image Upload'));

        return response()->json($res);
    }
}

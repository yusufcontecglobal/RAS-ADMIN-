<?php

namespace App\Http\Controllers;

use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Exception;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Throwable;

class MultipleFileController extends Controller {

    public function fileUpload(Request $request) {
        $error = null;
        $status = false;
        $responseMessage = '';
        $response = null;
       $validator = Validator::make(
            $request->all(),
            [
                'file' => 'nullable|array',
                'file.*' => 'image|mimes:png,jpg,jpeg|max:2000',
            ],
            [
                'file.*.max' => "File size can not be greater than 2000 Kilobytes",
            ]
        );
        try {
            if($validator->fails()){
                $responseMessage = implode("",$validator->errors()->all());
                
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
                write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'Image Upload'));

                return response()->json($res);
            }
            // $request->validate([
            //     'file' => 'nullable|array',
            //     'file.*' => 'image|mimes:png,jpg,jpeg|max:2000',
            // ]);
            if ($request->hasFile('file')) {

                $files = $request->file('file');
                // get file name
                $response = array();                
                foreach ($files as $file) {
                    $filenameWithExt = $file->getClientOriginalName();
                    $name = pathinfo($filenameWithExt, PATHINFO_FILENAME);
                    $fileName = str_replace(" ", "_", $name);
                    $name = $fileName . '_' . time();
                    $url = Storage::putFileAs('images', $file, $name . '.' . $file->extension());
                   
                    $response['url'][] =  env('FILE_URL') . '/' . $url ;
                }
                $responseMessage = "File uploaded successfully";
                $status = true;
            }else{
                $status = false;
                $responseMessage = "No file uploaded";
            }
        } catch (Throwable $e) {
            $status = false;
            $response = "failure";
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'Image Upload'));

        return response()->json($res);
    }

}

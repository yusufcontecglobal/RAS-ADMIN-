<?php

namespace App\Http\Controllers;

use App\Models\Ward;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function getWards() {
        $res = AppHttpUtils::responseStructure('OK', true, Ward::all());
        write_log(LogUtils::getLogData(request(), $res, 'LocationController#getWards'));

        return response()->json($res);
    }
}

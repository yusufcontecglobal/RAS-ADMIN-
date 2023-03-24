<?php

namespace App\Services;

use Illuminate\Http\Request;

final class DummyService {

    /**
     * 
     * get dummy Request object
     * 
     * @return \Illuminate\Http\Request()
     */
    public static function getDummyRequest(array $data = []): Request {
        $request = new Request();
        $request->replace($data);
        
        return $request;
    }
}
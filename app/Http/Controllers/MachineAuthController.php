<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class MachineAuthController extends Controller
{
    public function makeClient(Request $request) {

        Artisan::call('passport:client --client --name=merchant --no-interaction');
    
        return Artisan::output();
    }
}

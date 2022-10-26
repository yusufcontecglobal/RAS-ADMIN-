<?php

namespace App\Services;

use App\Models\Corporate;
use App\Models\Timeline;
use App\User;

class TimelineService {

    public static function saveEmployeeCreated(Corporate $corporate) {

        $user = auth()->user();

        Timeline::create([
            'title' => $user->name . ' created an employee',
            'user_id' => auth()->id(),
            'corporate_id' => $corporate->id,
            'tax_office_id' => $user->tax_office_id,

            'role_id' => $user->role_id,
            'application_id' => $user->application_id,
        ]);

    }

    public static function createTimeLineActivities(string $actionPerformed)
    {
        $user = User::find(auth()->id());

        if($user->actingForIndividual()){
            $corporate_id = $user->individual_id;
        }else{
            $corporate_id = $user->corporate_id;
        }

        Timeline::create([
            'title' => $user->name . " ". $actionPerformed,
            'user_id' => auth()->id(),
            'corporate_id' => $corporate_id,
            'tax_office_id' => $user->tax_office_id,
            'role_id' => $user->role_id,
            'application_id' => $user->application_id,
        ]);
    }
}

<?php
namespace App\Services;
use App\Models\Timeline;

class Generalhelpers {
    // all the general http helpers methods will be defiend here

    public static function createTimeLine($createdCount,$corporate_id,$updatedCount,$user){
        Timeline::create([
            'title' => $createdCount . ' Employee created; ' . $updatedCount . ' updated by ' . auth()->user()->name,
            'user_id' => auth()->id(),
            'corporate_id' => $corporate_id,
            'tax_office_id' => $user->tax_office_id,

            'role_id' => auth()->user()->role_id,
            'application_id' => auth()->user()->application_id,
        ]);
    }

}
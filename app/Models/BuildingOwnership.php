<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuildingOwnership extends Model
{
    protected $fillable =['name'];
    protected $table = 'building_ownerships';
    public static function buildingOwnership(){
        return [
            "Company Owned",
            "Government Owned",
            "Individual Owned",
           " Religious Body",
            "Unknown Owner",

        ];
    }
}

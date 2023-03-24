<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuildingPurpose extends Model
{
    protected $fillable =['name'];
    protected $table = 'building_purposes';
    public static function buildingPurposes(){
        return
        [
            "Commercial",
            "Commercial Residential",
            "Event Centre",
            "Government",
            "Hospital",
            "Hotel",
            "Religious",
            "Residential",
            "School",

        ];
    }

}

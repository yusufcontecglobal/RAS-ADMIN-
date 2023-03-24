<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuildingOccupancy extends Model
{
    protected $fillable =['name'];
    protected $table = 'building_occupancies';
    public static function buildingOccupancyType(){
     return [
        "Single",
        "Double",
        "Multiple",
        "Not Occupied",
     ];
    }
}

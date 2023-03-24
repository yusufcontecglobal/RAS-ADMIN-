<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuildingType extends Model
{
    protected $fillable =['name'];
    protected $table = 'building_types';
    public static function buildinTypes(){
        return [
                "Block of Flats",
                "Block of Shops",
                "Bungalow",
                "Duplex",
                "High Rise Building",
                "Single Office Building",
                "Unknown",
        ];
    }
}

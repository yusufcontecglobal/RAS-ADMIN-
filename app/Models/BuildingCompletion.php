<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuildingCompletion extends Model
{
    protected $fillable =['name'];
    protected $table = 'building_completions';
    public static function buildingCompletion()
    {
        return [
            "Fully Developed",
            "Part Developed - Functional",
            "Part Developed - Non Functional",

        ];
    }
}

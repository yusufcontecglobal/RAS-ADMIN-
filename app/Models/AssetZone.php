<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssetZone extends Model
{
    use HasFactory;
    protected $fillable =['zone_code','zone_name','town_classification'];
}

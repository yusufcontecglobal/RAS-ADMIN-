<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserAgent extends Model
{
    protected $fillable = [
        'device_type',
        'device_name',
        'platform',
        'browser',
        'is_robot',
        'user_id',
    ];

}

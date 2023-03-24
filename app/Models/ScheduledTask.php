<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScheduledTask extends Model
{
    protected $fillable = [
        'signature',
        'description',
        'status',
        'retry_count',
        'last_retried_at',
    ];

    protected $dates = ['last_retried_at',];
}

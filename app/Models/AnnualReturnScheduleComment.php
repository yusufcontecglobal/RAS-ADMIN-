<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnnualReturnScheduleComment extends Model
{
    protected $fillable = ['comment', 'user_id', 'schedule_id', 'corporate_id'];
}

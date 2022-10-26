<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class MonthlyScheduleComment extends Model
{
    protected $fillable = ['comment', 'user_id', 'schedule_id', 'corporate_id', 'business_id'];

    public function user() {
        return $this->belongsTo(User::class);
    }
}

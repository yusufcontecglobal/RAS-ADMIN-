<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DAScheduleComment extends Model
{
    protected $fillable = [
        'user_id',
        'comment',
        'd_a_schedule_id',
        'role_id',
    ];

    public function role() {
        return $this->belongsTo(Role::class);
    }

    public function schedule() {
        return $this->belongsTo(DASchedule::class);
    }
}

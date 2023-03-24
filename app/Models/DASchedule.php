<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DASchedule extends Model
{
   
    protected $fillable = [
        'due_date',
        'forwarded_to',
        'date_forwarded',
        'assessment_type',
        'individual_id',
        'tax_office_id',
        'created_by_user_id',
    ];

    protected $casts = [
        'due_date' => 'date:Y-m-d',
    ];

    protected $dates = [
        'due_date', 
        'date_forwarded',
    ];

    public function comments() {
        return $this->hasMany(DAScheduleComment::class);
    }

    public function individual() {
        return $this->belongsTo(Individual::class);
    }

}

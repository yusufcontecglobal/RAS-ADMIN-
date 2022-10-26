<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Assessment extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table = 'monthly_assessments'; 

    protected $fillable = [
        'corporate_id',
        'user_id', 
        'due_date',
        'status',
        'monthly_tax_due',
        'assessment_id',
        'payment_status',
        'monthly_schedule_id',
        'business_id'
    ];
    
    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'date_forwarded' => 'date:Y-m-d',
        'due_date' => 'date:Y-m-d',
    ];

    protected $dates = ['date_forwarded', 'due_date', 'reminder_sent_at'];

    /**
     * setter method for due date
     */
    public function setDueDateAttribute($dueDate) {
        $this->attributes['due_date'] = Carbon::parse($dueDate)->endOfMonth()->format('Y-m-d');
    }

    // user that did the forwading
    public function user() {
        return $this->belongsTo(User::class);
    }

    /**
     * relation ship with Corporate
     */
    public function corporate() {
        return $this->belongsTo(Corporate::class);
    }
    
    public function assessmentRecords() {
        return $this->hasMany(AssessmentRecord::class);
    }

    /**
     * relation ship with Invoice
     */
    public function invoice() {
        return $this->hasOne(Invoice::class);
    }

    public function business() {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function schedule() {
        return $this->belongsTo(Schedule::class, 'monthly_schedule_id');
    }
}

<?php

namespace App\Models;

use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Schedule extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public const ASSESSMENT_GENERATED = 1;
    
    protected $table = 'monthly_schedules';
 
    protected $fillable = [
        'forwarded_to', 'date_forwarded', 
        'due_date', 'status', 'user_id', 'corporate_id', 'created_by_app_id',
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

    protected $dates = ['date_forwarded', 'due_date'];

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

    public function scheduleRecords() {
        return $this->hasMany(ScheduleRecord::class);
    }
    
    public function business() {
        return $this->belongsTo(Business::class);
    }
    public function monthlyScheduleComments() {
        return $this->hasMany(MonthlyScheduleComment::class);
    }

}

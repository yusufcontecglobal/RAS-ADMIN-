<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class ScheduleRecord extends Model implements Auditable, IScheduleRecord
{
    use \OwenIt\Auditing\Auditable;
 
    protected $table = 'monthly_schedule_records';

    protected $fillable = [
        'employee_id',
        'schedule_id',
        'gross_income',
        'pension',
        'cra',
        'nhis',
        'nhf', 
        'total_income',
        'life_assurance',
    ];

    public function achedule()
    {
        return $this->belongsTo(Schedule::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function record()
    {
        return $this;
    }
}

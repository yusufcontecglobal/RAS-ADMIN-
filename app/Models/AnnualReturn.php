<?php

namespace App\Models;

use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AnnualReturn extends Model
implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $table = 'annual_return_assessments';

    public const APPROVED = 1;
    public const REASSESSED_OR_REJECTED = 2;

    protected $fillable = [
        'corporate_id',
        'business_id',
        'user_id', 
        'due_date', 
        'revenue_board_approval_status',
        'status',
        'annual_tax_due',
        'annual_return_id', // shown on the invoice, not some relationsips thing,
        'schedule_id',
        'under_remittance',
        'under_remittance'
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

    /**
     * setter method for due date
     */
    public function setDueDateAttribute($dueDate) {
        $this->attributes['due_date'] = Carbon::parse($dueDate)->endOfMonth()->format('Y-m-d');
    }

    protected $dates = ['date_forwarded', 'due_date'];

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

     /**
     * relation ship with Business
     */
    public function business() {
        return $this->belongsTo(Business::class);
    }
    
    /**
     * relationship with AnnualReturnRecord
     */
    public function annualReturnRecords() {
        return $this->hasMany(AnnualReturnRecord::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Reassessment extends Model implements Auditable 
{
    use \OwenIt\Auditing\Auditable;

    public const ISSUED = 1;
    public const STATUS_PAID = 1;
    public const STATUS_APPEALED = 1;
    public const PAYMENT_STATUS_APPEALED = 2; // ? appeal status and and payment status are 2 diff things
    
    protected $fillable = [
        'corporate_id',
        'business_id',
        'message', 
        'amount', 
        'active', 
        'payment_status', 
        'status', 
        'issued', 
        'forwarded_to',  
        'annual_return_assessment_id', 
        'user_id',
        'penalty',
        'interest' ,
        'interest_rate',
        'penalty_rate',
    ];

    public function comments() {
        return $this->belongsTo(ReassessmentComment::class);
    }

    public function corporate() {
        return $this->belongsTo(Corporate::class);
    }

    public function business() {
        return $this->belongsTo(Business::class);
    }

    public function reassessmentAppeals() {
        return $this->hasMany(ReassessmentAppeal::class);
    }

    public function reassessedItems() {
        return $this->hasMany(ReassessItem::class);
    }

    public function annualReturn() {
        return $this->belongsTo(AnnualReturn::class, 'annual_return_assessment_id');
    }

    public function invoice() {
        return $this->hasOne(Invoice::class);
    }
    
}

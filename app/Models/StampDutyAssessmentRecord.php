<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StampDutyAssessmentRecord extends Model
{
    use HasFactory;
    protected $table = 'stamp_duty_assessment_records';
    protected $fillable = 
    [
        'stamp_duty_instrument_type_id',
        'stamp_duty_assessment_id',
        'extra_copies',
        'tax_due',
        'tax_base_amount',
        "balance",
        "item_payment_status",
        "amount_paid"
    ];
}

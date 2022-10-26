<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StampDutyAssessment extends Model
{
    use HasFactory;

    // payment_status
    public const PAID = 1;
    public const NOT_PAID = 2;

    protected $table = 'stamp_duty_assessments';
    public const INDIVIDUALTAXPAYER = 'INDIVIDUAL';
    public const CORPORATETAXPAYER = 'CORPORATE';
    public const ADMINPORTAL = 'Admin portal';
    public const SELFPORTAL = 'Self portal';
    protected $fillable = [
        'stamp_duty_instrument_type_id',
        'created_by_app_id',
        'generated_from',
        'tax_base_amount',
        'extra_copies',
        'transaction_amount',
        'amount_paid',
        'balance',
        'stamp_duty_assessment_id',
        'payment_status',
        'status',
        'taxpayer_type_id',
        'taxpayer_primary_id',
        'taxpayer_id',
        'date_generated',
        'transaction_details',
        'created_by_app_id',
        'instrument_count',
        'tax_office_id',
        'taxpayer_name',
        'amount_to_pay_as_tax'

    ];

    public function invoice() {
        return $this->hasOne(Invoice::class,'stamp_duty_assessment_id');
    }
}

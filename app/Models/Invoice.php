<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Invoice extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public const PAID = 1;
    public const NOT_PAID = 0;

    protected $dates = ['due_date', 'paid_at'];

    protected $fillable = [
        'assessment_id',
        'reassessment_id',
        'direct_assessment_id',

        'corporate_id',
        'individual_id',

        'payment_status', // 0: not paid, 1: paid, ???: others...
        'user_id', // user that generated this invoice

        "amount_due",
        'amount_paid',
        "invoice_number",
        "description",
        'invoice_preview_url',
        'payment_url',
        "payer_id",
        "customer_id",

        "customer_primary_contact_id",
        "recipient",
        "email",
        "phone_number",
        "tin",
        "mda_name",
        "revenue_head_name",
        "external_ref_number",
        "request_reference",
        "is_duplicate_request_reference",

        'due_date',
        'paid_at',

        'merchant_commission',
        'callback_url',
        'wht_assessment_id',
        'business_premise_assessment_id',
        'land_use_charge_assessment_id',
        'capital_gain_assessment_id',
        'stamp_duty_assessment_id',
        'mda_assessment_id'
    ];

    public function assessment()
    {
        return $this->belongsTo(Assessment::class, 'assessment_id');
    }

    public function reassessment()
    {
        return $this->belongsTo(Reassessment::class);
    }

    public function directAssessment()
    {
        return $this->belongsTo(DirectAssessment::class);
    }

    public function whtAssessment()
    {
        return $this->belongsTo(WHTAssessment::class, 'wht_assessment_id');
    }

    public function stampdutyAssessment()
    {
        return $this->belongsTo(StampDutyAssessment::class, 'stamp_duty_assessment_id');
    }

    public function capitalGainAssessment()
    {
        return $this->belongsTo(CapitalGainAssessment::class, 'capital_gain_assessment_id');
    }

    public function landuseChargeAssessment()
    {
        return $this->belongsTo(LandUseChargeAssessment::class, 'land_use_charge_assessment_id');
    }

    public function businessPremiseAssessment()
    {
        return $this->belongsTo(BusinessPremissAssessment::class, 'business_premise_assessment_id');
    }

    public function mdaAssessment()
    {
        return $this->belongsTo(MDAAssessment::class, 'mda_assessment_id');
    }

    public function corporate()
    {
        return $this->belongsTo(Corporate::class);
    }

    public function individual()
    {
        return $this->belongsTo(Individual::class);
    }

    public function transaction()
    {
        return $this->hasMany(Transaction::class);
    }
}

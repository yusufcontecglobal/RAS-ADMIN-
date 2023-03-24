<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CapitalGainAssessment extends Model
{
    use HasFactory;
    public const PAID = 1;
    public const NOT_PAID = 2;
    public const DIVISOR =100;
    public const INDIVIDUALTAXPAYER = 'INDIVIDUAL';
    public const CORPORATETAXPAYER = 'CORPORATE';
    public const ADMINPORTAL = 'Admin portal';
    public const SELFPORTAL = 'Self portal';
    protected $fillable=[
        'created_by_app_id',
        'generated_from',
        'transaction_amount',
        'amount_to_pay_as_tax',
        'amount_paid',
        'balance',
        'capital_gain_assessment_id',
        'payment_status',
        'status',
        'taxpayer_type_id',
        'taxpayer_primary_id',
        'taxpayer_id',
        'date_generated',
        "tax_office_id"
    ];
}

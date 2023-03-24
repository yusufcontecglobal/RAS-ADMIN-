<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhtAssessmentRecord extends Model
{
    use HasFactory;
    protected $fillable = 
    [
        'collector_id',
        'contributor_id',
        'collector_business_id',
        'contributor_business_id',
        'wht_assessment_id',
        'amount_to_pay',
        'amount_paid',
        'balance',
        'wht_unique_identifier',
        "collector_taxpayer_id",
        "contributor_taxpayer_id",
        "payment_date",
        "payment_type",
        "computation_type",
        "transaction_amount",
        "item_payment_status",
    ];
}

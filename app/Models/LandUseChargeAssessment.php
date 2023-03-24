<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandUseChargeAssessment extends Model
{
    use HasFactory;
    protected $fillable =[
           'tax_office_id',
            'created_by_app_id',
            'taxpayer_id',
            'land_id',
            'land_use_charge_assessment_id',
            'generated_from',
            'amount_to_pay_as_tax',
            'balance',
            'transaction_amount',
            'payment_status',
            'status',
            'date_generated',
            'assessment_year',
            "amount_paid"
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandUseChargeAssessmentUpdate extends Model
{
    use HasFactory;
    protected $fillable =[

    "tax_office_id",
    "created_by_app_id",
    "land_id",
    "taxpayer_id",
    "land_use_charge_assessment_id",
    "generated_from",
    "amount_to_pay_as_tax",
    "balance",
    "transaction_amount",
    "payment_status",
    "status",
    "date_generated",
    "created_at",
    "updated_at",
    "assessment_year",
    "amount_paid",
    "land_use_charge_objection_amount",
    "land_use_charge_assessment_amount",
    "land_use_charge_assessment_objection_date"
    ];
}

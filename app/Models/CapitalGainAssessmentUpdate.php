<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CapitalGainAssessmentUpdate extends Model
{
    use HasFactory;
    protected $fillable = 
    [
        'taxpayer_id',
        'capital_gain_assessment_id',
        'capital_gain_objection_amount',
        'capital_gain_assessment_amount',
        'capital_gain_objection_date',
        'tax_office_id',
        'created_by_app_id',
    ];
}

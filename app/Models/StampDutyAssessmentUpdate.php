<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StampDutyAssessmentUpdate extends Model
{
    use HasFactory;
    protected $fillable = 
    [
        'taxpayer_id',
        'stamp_duty_assessment_id',
        'stamp_duty_objection_amount',
        'stamp_duty_assessment_amount',
        'stamp_duty_objection_date',
        'tax_office_id',
        'created_by_app_id',
    ];
}

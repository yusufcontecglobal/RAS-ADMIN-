<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DirectAssessmentUpdate extends Model
{
    protected $fillable = [
        'direct_assessment_id',
        'tax_office_id',
        'self_assessed_income',
        'self_assessed_tax',
        'revised_assessment_income',
        'revised_assessment_tax',
        'reassessment_date',
        'reassessment_reason',
        'invoice_id',
        'individual_id',
        'amount_paid',

        'is_boj' // to tell when this is BOJ
    ];

    protected $dates = [
        'reassessment_date'
    ];

    protected $casts = [
        'reassessment_date' => 'date:Y-m-d',
    ];
}

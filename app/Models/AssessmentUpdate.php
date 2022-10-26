<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssessmentUpdate extends Model
{
    protected $fillable = [
        'tax_office_id',
        'self_assessed_income',
        'self_assessed_tax',
        'revised_assessment_income',
        'revised_assessment_tax',
        'amount_paid',
        'reassessment_date',
        'reassessment_reason',
        'annual_return_assessment_id',
        'reassessment_id',
        'invoice_id',
        'corporate_id',

        'is_boj',
    ];
}

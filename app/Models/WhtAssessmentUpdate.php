<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhtAssessmentUpdate extends Model
{
    use HasFactory;
    protected $fillable =[
            'collector_id',
            'contributor_id',
            'collector_business_id',
            'contributor_business_id',
            'invoice_id',
            'wht_assessment_id',
            'wht_objection_file',
            'wht_objection_description',
            'wht_objection_reason',
            'wht_objection_amount',
            'wht_reassessment_amount',
            'wht_objection_date',
            'tax_office_id',
            'created_by_app_id',
    ];
}



<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessPremissAssessmentRecord extends Model
{
    use HasFactory;
    protected $fillable =[
        'business_premise_assessment_id',
        'transaction_amount',
        'tax_base_amount',
        'business_premise_assessment_type_id',
        'year',
        'taxpayer_id',
        'transaction_type',
        'business_id',
        'tax_office_id'
    ];
}

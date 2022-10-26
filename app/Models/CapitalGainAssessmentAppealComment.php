<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CapitalGainAssessmentAppealComment extends Model
{
    use HasFactory;
    protected $fillable =['comment', 'user_id', 'capital_gain_assessment_appeals_id', 'taxpayer_id'];
}

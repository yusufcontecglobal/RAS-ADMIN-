<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandUseChargeAssessmentAppealComment extends Model
{
    use HasFactory;
    protected $fillable = ['comment', 'user_id', 'land_use_charge_assessment_id', 'taxpayer_id'];
}

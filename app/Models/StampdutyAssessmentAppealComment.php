<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StampdutyAssessmentAppealComment extends Model
{
    use HasFactory;
    protected $table = 'stampduty_assessment_appeal_comments';
    protected $fillable = ['comment', 'user_id', 'stamp_duty_assessment_appeals_id', 'taxpayer_id'];
}

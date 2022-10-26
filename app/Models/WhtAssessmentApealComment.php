<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhtAssessmentApealComment extends Model
{
    use HasFactory;
    protected $table = 'wht_assessment_apeal_comments';
    protected $fillable = ['comment', 'user_id', 'wht_assessment_appeal_id', 'collector_id','collector_taxpayer_id'];
}

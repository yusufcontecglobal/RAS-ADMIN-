<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReassessmentAppealComment extends Model
{
    protected $fillable = ['comment', 'user_id', 'appeal_id', 'corporate_id'];
}

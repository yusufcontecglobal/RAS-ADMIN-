<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReassessmentComment extends Model
{
    protected $fillable = ['comment', 'user_id', 'reassessment_id', 'corporate_id'];
}

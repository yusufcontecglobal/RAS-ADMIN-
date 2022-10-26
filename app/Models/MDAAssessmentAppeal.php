<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MDAAssessmentAppeal extends Model
{
    use HasFactory;
    protected $guarded = ['id'];

    public const INVITED_MEETING=3;
    public const APPROVED = 1;
    public const REJECTED = 2;
    public const DEFAULT = 0;

    public const SUBMITTED = 1;
}

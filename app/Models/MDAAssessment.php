<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MDAAssessment extends Model
{
    use HasFactory;
    use HasFactory;
    protected $table ="m_d_a_assessments";
    protected $guarded=['id'];
    public const PAID =1;
}

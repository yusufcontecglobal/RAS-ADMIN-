<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LandUseChargeAssessmentAppeal extends Model
{
    use HasFactory;
    protected $fillable =[
        'land_use_charge_assessment_id',
        'submitted',
        'message_title',
        'message',
        'admin_message',
        'status',
        'taxpayer_id',
        'user_id',
        'created_by_app_id',
        'tax_office_id'
    ];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StampdutyAssessmentAppeal extends Model
{
    use HasFactory;
    public const APPROVED = 1;
    public const REJECTED = 2;
    public const INVITED_MEETING = 3;
    public const DEFAULT = 0;

    public const SUBMITTED = 1;
    protected $table = 'stampduty_assessment_appeals';
    protected $fillable =
    [
        'stamp_duty_assessment_id',
        'taxpayer_primary_id',
        'submitted',
        'message_title',
        'message',
        'admin_message',
        'status',
        'taxpayer_id',
        'user_id',
        'created_by_app_id',
    ];

    public function files()
    {
        return $this->hasMany(FileUploadAppeal::class, 'stampduty_assessment_appeals_id');
    }

    public function invites()
    {
        return $this->hasMany(InviteAppeal::class, 'stampduty_assessment_appeals_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhtAssessmentApeal extends Model
{
    use HasFactory;
    public const APPROVED = 1;
    public const REJECTED = 2;
    public const INVITED_MEETING = 3;
    public const DEFAULT =0;

    public const SUBMITTED = 1;
    protected $table = 'wht_assessment_appeals';
    protected $fillable =
    [
        'collector_taxpayer_id',
        'submitted',
        'message_title',
        'message',
        'admin_message',
        'status',
        'wht_assessment_id',
        'collector_id',
        'user_id',
        'created_by_app_id',
    ];

    public function files() {
        return $this->hasMany(FileUploadAppeal::class, 'wht_assessment_appeals_id');
    }

    public function invites() {
        return $this->hasMany(InviteAppeal::class, 'wht_assessment_appeal_id');
    }
}

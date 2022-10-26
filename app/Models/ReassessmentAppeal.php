<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class ReassessmentAppeal extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable; 

    public const APPROVED = 1;
    public const REJECTED = 2;
    public const INVITED_MEETING = 3;

    public const SUBMITTED = 1;
    
    protected $fillable = [
        'message_title', 
        'message', 
        'submitted', 
        'status', 
        'forwarded_to',  
        'corporate_id', 
        'business_id',
        'reassessment_id', 
        'user_id', 
        'admin_message_title', 
        'admin_message', 
        'file_url',
    ];

    public function reassessment() {
        return $this->belongsTo(Reassessment::class, 'reassessment_id');
    }

    public function business() {
        return $this->belongsTo(Business::class);
    }

    public function comments() {
        return $this->hasMany(ReassessmentAppealComment::class, 'appeal_id');
    }

    public function files() {
        return $this->hasMany(FileUploadAppeal::class, 'reassessment_appeals_id');
    }

    public function invites() {
        return $this->hasMany(InviteAppeal::class, 'reassessment_appeals_id');
    }

}

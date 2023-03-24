<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DAAppeal extends Model
{

    public const APPROVED = 1;
    public const REJECTED = 2;
    public const INVITED_MEETING = 3;

    public const NOT_EDIT = 0;
    public const EDIT = 1;
    

    public $fillable = [
        'direct_assessment_id',
        'individual_id',
        
        'taxpayer_id',
        'submitted',
        'file_url',
        'message_title',
        'message',

        'user_id',
    ];
    
    public function files() {
        return $this->hasMany(FileUploadAppeal::class, 'da_appeals_id');
    }

    public function invites() {
        return $this->hasMany(InviteAppeal::class, 'da_appeals_id');
    }

}

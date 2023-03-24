<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class InviteAppeal extends Model implements Auditable 
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = ['da_appeals_id', 'reassessment_appeals_id', 'invite_date', 'invite_time', 'comments','wht_assessment_appeal_id','stampduty_assessment_appeals_id','capital_gain_assessment_appeals_id','land_use_charge_assessment_appeals_id','mda_assessment_appeals_id'];
    
    protected $casts = [
        'invite_time' => 'date:H:i'
    ];

}

<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class FileUploadAppeal extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = ['reassessment_appeals_id', 'da_appeals_id', 'file_url','wht_assessment_appeals_id','stampduty_assessment_appeals_id','capital_gain_assessment_appeals_id','land_use_charge_assessment_appeals_id','mda_assessment_appeals_id'];

}

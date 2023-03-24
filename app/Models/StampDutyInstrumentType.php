<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StampDutyInstrumentType extends Model
{
    use HasFactory;
    protected $table = "stamp_duty_instrument_types";
    protected $fillable =['rate','rate_type','extra_copy_rate','instrument_type'];
}

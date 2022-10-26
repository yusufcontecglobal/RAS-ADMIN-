<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Otp extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    // only these fields are accepted as input from client
    protected $fillable = ['email', 'otp', 'expired_at', 'used'];
}

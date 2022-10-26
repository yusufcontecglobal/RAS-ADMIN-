<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class RegisteredUserOtp extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public const USED = 1;
    
    //
    protected $fillable = ['email', 'otp', 'expired_at', 'used'];

    protected $dates = ['expired_at'];

     /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'expired_at' => 'datetime',
    ];

}

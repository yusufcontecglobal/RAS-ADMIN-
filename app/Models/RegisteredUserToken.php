<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegisteredUserToken extends Model
{
    //
    protected $fillable = ['email', 'otp', 'expired_at', 'used'];
}

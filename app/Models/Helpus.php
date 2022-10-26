<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Helpus extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $table = 'helpus'; 

    protected $fillable = ['name', 'email', 'phone', 'query_type', 'query'];

}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class DDeduction extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $guarded = ["id"];
    

    public function individual()
    {
        return $this->belongsTo(Individual::class);
    }
}

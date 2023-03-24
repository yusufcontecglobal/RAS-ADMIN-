<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class EconomicActivity extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = ['name', 'status'];

    public static function defaults() {
        return [
            'Economic Activity A',
            'Economic Activity B',
            'Economic Activity C',
            'Others',
        ];
    }
}

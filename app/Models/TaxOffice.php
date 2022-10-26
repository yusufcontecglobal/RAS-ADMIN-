<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class TaxOffice extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = ['name'];

    public static function defaults() {
        return ['Obi Zonal Office, Obi LGA Secretariat',
            'Lafia Zonal Office - Revenue office, Kasuwa Tomatoes, Lafia',
            'Akwanga Zonal Office - Akwanga LGA Secretariat',
            'Nasarawa Eggon Zonal Office. Akwanga LGA Secretariat',
            'Keffi Zonal Office, Revenue Office, Keffi',
            'Nasarawa Zonal Office, Ministry of Works, Nasarawa',
            'Karu Zonal Office, Mohammed Buhari International Market, Karu'
        ];
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class State extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = ['name', 'lga_code'];

    public const LGAS = [
        [
            'name' => 'Akwanga',
            'lga_code' => 'AKWANGA',
        ],
        [
            'name' => 'Awe',
            'lga_code' => 'AWE',
        ],
        [
            'name' => 'Doma',
            'lga_code' => 'DOMA',
        ],
        [
            'name' => 'Karu',
            'lga_code' => 'KARU',
        ],
        [
            'name' => 'Keana',
            'lga_code' => 'KEANA',
        ],
        [
            'name' => 'Keffi',
            'lga_code' => 'KEFFI',
        ],
        [
            'name' => 'Kokona',
            'lga_code' => 'KOKONA',
        ],
        [
            'name' => 'Lafia',
            'lga_code' => 'LAFIA',
        ],
        [
            'name' => 'Nasarawa',
            'lga_code' => 'NASARAWA',
        ],
        [
            'name' => 'Nasarawa Eggon',
            'lga_code' => 'NASARAWA-EGGON',
        ],
        [
            'name' => 'Obi',
            'lga_code' => 'OBI',
        ],
        [
            'name' => 'Toto',
            'lga_code' => 'TOTO',
        ],
        [
            'name' => 'Wamba',
            'lga_code' => 'WAMBA',
        ],
    ];
    
    public static function defaultStates()
    {
        return array(
            'Akwanga', 'Awe', 'Doma', 'Karu', 
            'Keana', 'Keffi', 'Kokona', 'Lafia', 
            'Nasarawa', 'Nasarawa Eggon', 'Obi', 
            'Toto', 'Wamba'
        );
    }
}

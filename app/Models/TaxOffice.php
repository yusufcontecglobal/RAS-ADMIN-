<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class TaxOffice extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = ['name'];

    public static function defaults() {
        return [ 
        "Chanchaga"
        , "kpakungu"
        ,"Tunga"
        , "Bosso"
        , "Kuta"
        , "Suleja" 
        , "Bakin-iku"
        , "Gauraka"
        , "Kwanba"
        , "Sabon-Wuse"
        , "Madalla" 
        , "Lapai"
        , "Bida North"
        , "Bida -South"
        , "Mokwa"
        , "New- Bussa"
        , "Babanna" 
        , "Kontagora North"
        , "Kontagora South"
        , "Rijau"
        , "Kagara"
        , "Abuja Private"
        , "Abuja Public"
        
        ];
    }
}

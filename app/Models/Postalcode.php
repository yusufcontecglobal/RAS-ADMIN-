<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class Postalcode extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
//    protected $fillable = ['state_id', 'city', 'postalcode', 'faq_category_id'];
    protected $guarded = [];

    public static function cityNames() {

        return array(
            'Agyaga', 'Akwanga', 'Ancio Babba', 'Andaha', 'Angwan Zaria', 
            'Anjida', 'Boher', 'Gudi', 'Gwanje',  'Nighaan', 
            'Nunku', 'Awe', 'Azaara', 'Tunga', 'Agwashi', 
            'Alagyy', 'Doka', 'Doma', 'Gidanrai', 'Gitata', 
            'Karshi', 'Karu', 'Uke', 'Aloshi', 'Giza', 
            'Kadarko', 'Keana', 'Keffi', 'Kokona', 'Assakio', 
            'Barikin Abdullahi', 'Lafia', 'Loko', 'Nasarawa', 'Udege', 
            'Alongani', 'Mada Station', 'Umme', 'Obi', 'Zhemegli', 
            'Gada', 'Toto', 'Umaisha', 'Mama', 'Wamba',
        );
    }
    
    public static function codes() {
        return array(
            '960107', '960101', '960110', '960102', '960108', 
            '960111', '960109', '960105', '960104', '960103', 
            '960106', '951103', '951104', '951105', '950107', 
            '950105', '950104', '950103', '950106', '961106', 
            '961104', '961105', '961103', '951107', '951108', 
            '951109', '951106', '961101', '961102', '950102', 
            '950108', '950101', '962103', '962101', '962102', 
            '960168', '960169', '960167', '951102', '951101', 
            '962104', '962106', '962105', '960135', '960134',
        );
    }

    public const STATES = [
        'Akwanga','Akwanga','Akwanga','Akwanga','Akwanga',
        'Akwanga','Akwanga','Akwanga','Akwanga','Akwanga',
        'Akwanga','Awe','Awe','Awe','Doma',
        'Doma','Doma','Doma','Doma','Karu',
        'Karu','Karu','Karu','Keana','Keana',
        'Keana','Keana','Keffi','Kokona','Lafia',
        'Lafia','Lafia','Nasarawa','Nasarawa','Nasarawa',
        'Nasarawa Eggon','Nasarawa Eggon','Nasarawa Eggon','Obi','Obi',
        'Toto','Toto','Toto','Wamba','Wamba'
    ];
    
}
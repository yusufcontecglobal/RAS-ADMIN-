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
            "Kintako",
            "Kintifi",
            "Shagunu",
            "Bida",
            "Babana",
            "Wawa",
            "Bosso",
            "Minna",
            "Jima/Doko",
            "Kutigi/Edati",
            "Edozhigi",
            "Lemu",
            "Gawu",
            "Badeggi",
            "Katcha",
            "Kontagora (rural)",
            "Birnin Maza",
            "Ebbo",
            "Gulu",
            "Auna",
            "Ibelu",
            "Koton Kobo",
            "Kumbashi",
            "Mashegu",
            "Zugurma",
            "Kede",
            "Mokwa",
            "Muyi",
            "Kafin Koro",
            "paiko",
            "Guna",
            "Kusheri",
            "Kwon Goma",
            "Rijau",
            "Galkogo",
            "Kuta",
            "Suleja",
            "Tapa",
            "Wushishi",
        );
    }
    
    public static function codes() {
        return array(
            "911105",
            "911104",
            "923107",
            "912101",
            "913106",
            "912105",
            "920102",
            "920101",
            "913102",
            "913101",
            "912102",
            "912103",
            "910102",
            "912104",
            "912105",
            "923101",
            "911101",
            "911103",
            "911102",
            "923106",
            "923105",
            "922106",
            "922105",
            "923102",
            "923103",
            "913103",
            "913104",
            "921103",
            "920104",
            "920103",
            "922102",
            "922103",
            "922104",
            "923104",
            "921102",
            "921101",
            "910101",
            "910103",
            "922107",
        );
    }

    public const STATES = [
        "Agaie",
        "Agwara",
        "Bida",
        "Borgu",
        "Bosso",
        "Chanchaga",
        "Edatti",
        "Gbako",
        "Gurara",
        "Katcha",
        "Kontagora",
        "Lapai",
        "Lavun",
        "Magama",
        "Mariga",
        "Mashegu",
        "Mokwa",
        "Munya",
        "Paiko",
        "Rafi",
        "Rijau",
        "Shiroro",
        "Suleja",
        "Tafa",
        "Wushishi",
        
    ];
    
}
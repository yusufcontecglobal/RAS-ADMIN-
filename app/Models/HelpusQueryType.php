<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class HelpusQueryType extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $table = 'helpus_querytype'; 

    protected $fillable = ['categories'];
    
    public static function QueryTypes() {

        return [
            "Comments",
            "Feedback",
            "Suggestions"
        ];
    }
}

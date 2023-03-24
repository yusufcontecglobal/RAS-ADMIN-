<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessMobility extends Model
{
    protected $table ='business_mobilities';
    protected $fillable = ['name', 'business_type_id'];
    public const FIXED = 'Fixed';
    public const MOBILE = 'Mobile';
    public const ONLINE = 'Online';

    public const ALL = [
        BusinessMobility::FIXED,
        BusinessMobility::MOBILE,
        BusinessMobility::ONLINE,
    ];
   public function businesses(){
       return $this->hasMany(Business::class,'business_mobolity');
   }
}

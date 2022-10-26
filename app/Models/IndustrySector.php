<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class IndustrySector extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = ['name','business_mobility_id'];
   
    public function subSectors(){
        return $this->hasMany(IndustrySubsector::class,'industry_sector_id','id');
    }

    public function businesses() {
        return $this->hasMany(Business::class);
    }
}

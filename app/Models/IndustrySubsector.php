<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndustrySubsector extends Model
{
    protected $fillable =['name','industry_sector_id','business_type','business_mobility'];
    public function sector(){
        return $this->belongsTo(IndustrySector::class, 'industry_sector_id');
    }

    public function businesses() {
        return $this->hasMany(Business::class);
    }
    
}
	

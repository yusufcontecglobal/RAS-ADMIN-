<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $fillable = [
        'business_size',
        'business_operation',
        'business_name',
        'contact_name',

        'phone_number',
        'business_address',
        'business_status',
        'business_type',
        'business_mobility',
        
        'ward_id',
        'location_id',
        'industry_sector_id',
        'industry_subsector_id',
        'asset_type_id',
        'tax_office_id',
        'town_id',
        'lga_id',
        'business_premise'
    ];
 
    public function employees(){
        return $this->hasMany(Employee::class);
    }

    public function taxpayerRole() {
        return $this->belongsTo(TaxpayerRole::class);
    }

    public function town() {
        return $this->belongsTo(Town::class);
    }
    public function lga() {
        return $this->belongsTo(LGA::class);
    }
    public function ward() {
        return $this->belongsTo(Ward::class);
    }

    public function industrySector() {
        return $this->belongsTo(IndustrySector::class);
    }

    public function industrySubsector() {
        return $this->belongsTo(IndustrySubsector::class);
    }
    public function monthlySchedules() {
        return $this->hasMany(Schedule::class,"business_id");
    }
    public function businessType(){
        return $this->belongsTo(BusinessType::class,'business_type');
    }

    public function businessMobility(){
        return $this->belongsTo(BusinessMobility::class,'business_mobility');
    }
}


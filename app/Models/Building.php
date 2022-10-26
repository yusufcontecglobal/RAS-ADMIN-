<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Building extends Model
{ 
    use SoftDeletes;
    protected $fillable = [
        "building_name",
        "house_number",
        "street_name",
        "off_street_name",
        "ward_id",
        "building_ownership_id",
        "building_purpose_id",
        "building_completion_id",
        "building_occupancy_id",
        "building_type_id",
        "latitude",
        "longitude",
        "asset_type_id",
        "taxpayer_role_id",
        "corporate_id",
        "building_status",
        "created_by_app_id",
        "building_id",
        'tax_office_id',
        'town_id',
        'lga_id'
    ];
    public function buildingType(){
        return $this->belongsTo(BuildingType::class);
    }
    public function buildingCompletion(){
        return $this->belongsTo(BuildingCompletion::class);
    }

    public function buildingPurpose(){
        return $this->belongsTo(BuildingPurpose::class);
    }
    public function buildingOwnership(){
        return $this->belongsTo(BuildingOwnership::class);
    }
    public function buildingOccupancy(){
        return $this->belongsTo(BuildingOccupancy::class);
    }
    public function taxPayerRole(){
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

}

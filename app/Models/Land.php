<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Land extends Model
{
    protected $fillable = [

        'land_name',
        'house_number',
        'street_name',
        'off_street_name',

        'town_id',
        'lga_id',
        'ward_id',

        'land_ownership_id',
        'land_purpose_id',
        'land_length',
        'co_ref_number',
        'latitude',
        'longitude',
        'tax_office_id',
        'zone_code_id',
        'land_occupancy_type_id',
        'land_allocation_type_id',
        "land_measurement"
    ];

    public function town() {
        return $this->belongsTo(Town::class);
    }
    public function lga() {
        return $this->belongsTo(LGA::class);
    }

    public function ward() {
        return $this->belongsTo(Ward::class);
    }

    public function landOwnership() {
        return $this->belongsTo(LandOwnership::class);
    }

    public function landPurpose() {
        return $this->belongsTo(LandPurpose::class);
    }

}

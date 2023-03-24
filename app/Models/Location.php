<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Location extends Model
{
    protected $fillable =['lga', 'town','district','zip_code'];

    public function businesses() {
        return $this->hasMany(Business::class);
    }
    public function buildings(){
        return $this->hasMany(Building::class);
    }
}

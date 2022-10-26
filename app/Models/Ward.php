<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ward extends Model
{
    protected $fillable = ['name','town_id'];

    public function businesses() {
        return $this->hasMany(Business::class);
    }
    public function buildings(){
        return $this->hasMany(Building::class);
    }
    public function lands(){
        return $this->hasMany(Land::class);
    }
}

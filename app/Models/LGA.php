<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LGA extends Model
{
    use HasFactory;
    protected $table ='lgas';
    protected $fillable =['name'];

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

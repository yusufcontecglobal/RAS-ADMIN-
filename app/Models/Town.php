<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Town extends Model
{
    use HasFactory;
    protected $table ='towns';
    protected $fillable =['name','lga_id'];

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

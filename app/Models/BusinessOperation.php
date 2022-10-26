<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessOperation extends Model
{
    use HasFactory;
    protected $table = "business_operations";
    protected $fillable=['business_operation_name'];
}

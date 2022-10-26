<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CapitalGainTaxCalculation extends Model
{
    use HasFactory;
    protected $fillable =['tax_percentage','name'];
}

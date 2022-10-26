<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WHTPaymentType extends Model
{
    use HasFactory;
    protected $table ='wht_payment_types';
    protected $fillable = ['name', 'rate','wht_id'];
}

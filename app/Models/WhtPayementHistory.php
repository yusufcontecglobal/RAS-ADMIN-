<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhtPayementHistory extends Model
{
    use HasFactory;
    protected $fillable =
    [
        'collector_id',
        'contributor_id',
        'collector_business_id',
        'contributor_business_id',
        'wht_payment_date',
        'wht_payment_channel',
        'wht_amount',
        'invoice_id',
        'wht_assessment_id',
    ];
}

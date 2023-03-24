<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class TaxCertificate extends Model
{
    protected $fillable = [

        'taxpayer_id',

        'taxpayer_name',
        'taxpayer_address',

        'taxable_income',
        'amount_paid',

        'tin',
        'tcc_number',
        'tax_office_name',

        'taxpayer_type',
        'tax_date',

        'issued',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'tax_date' => 'date:Y-m-d',
    ];

    protected $dates = ['tax_date'];
}

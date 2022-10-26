<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhtUpload extends Model
{
    use HasFactory;
    protected $table = 'wht_uploads';
    protected $fillable = [
        'collector_id',
        'contributor_id',
        'collector_business_id',
        'contributor_business_id',
        'wht_payment_type_id',
        'payment_date',
        'computation_type',
        'wht_amount_due',
        'transaction_amount',
        'wht_status',
        'wht_upload_id',
        "tax_office_id",
        'wht_unique_identifier',
    ];

    public const PaymentStatus = [
        'pending' => "pending",
        'paid' => "paid",
    ];

    public static function taxpayerType(){
        return['CORPORATE','INDIVIDUAL'];
    }

    public const INDIVIDUALTAXPAYER = 'INDIVIDUAL';
    public CONST CORPORATETAXPAYER = 'CORPORATE';
}

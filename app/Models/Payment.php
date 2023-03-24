<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{ 
    
    protected $dates = ['payment_date', 'transaction_date'];

    protected $fillable = [
        'invoice_id',
        'corporate_id',
        'individual_id',
        'payment_ref', 
        'payment_date',
        'bank_code',
        'bank_name',
        'bank_branch',
        'amount_paid',
        'transaction_date',
        'transaction_ref',
        'channel',
        'payment_provider',
        'response_code',
        'response_message',
        'request_reference',
        'is_reversal',
    ];

    public function invoice() {
        return $this->belongsTo(Invoice::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $dates = [
        'transaction_time', 
        'tax_date'
    ];

    protected $fillable = [
        'invoice_id', 'corporate_id', 'individual_id', 'amount', 'description', 
        'transaction_ref', 'transaction_type', 'transaction_time', 
        'revenue_stream', 'channel', 'tax_date'
    ];

    public function invoice() {
        return $this->belongsTo(Invoice::class);
    }
}
 
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OldInvoice extends Model
{
    protected $dates = ['due_date', 'paid_at'];

    protected $fillable = [
        'assessment_id',
        'reassessment_id',
        'direct_assessment_id',

        'corporate_id',
        'individual_id',
        
        'payment_status',
        'user_id',

        "amount_due", 
        'amount_paid',
        "invoice_number",
        "description",
        'invoice_preview_url', 
        'payment_url',
        "payer_id",
        "customer_id",
        
        "customer_primary_contact_id",
        "recipient",
        "email",
        "phone_number",
        "tin",
        "mda_name",
        "revenue_head_name",
        "external_ref_number",
        "request_reference",
        "is_duplicate_request_reference",

        'due_date',
        'paid_at',

        'merchant_commission',
        'callback_url',

    ];
}







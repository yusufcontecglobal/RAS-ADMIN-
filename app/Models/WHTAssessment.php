<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WHTAssessment extends Model
{
    use HasFactory;

    // payment_status
    public const PAID = 1;
    public const NOT_PAID = 2;

    protected $table = 'wht_assessments';
    protected $fillable =
    [
        'collector_id',
        'contributor_id',
        'collector_business_id',
        'contributor_business_id',
        'date_generated',
        'generated_from',
        'wht_assessment_id',
        'amount_to_pay',
        'amount_paid',
        'balance',
        'status',
        'invoice_id',
        'wht_upload_id',
        'tax_office_id',
        'wht_assessment_unique_id',
        'collector_taxpayer_id',
        'created_by_app_id',
    ];

    public const GeneratedFrom = [
        'admin' => "Admin Portal",
        'self-service' => "Self-service Portal",
        'individual-service' => "individaul-service Portal",
    ];

    public function invites()
    {
        return $this->hasMany(InviteAppeal::class, 'wht_assessment_appeal_id');
    }
}

<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class DirectAssessment extends Model
{
    // status

    public const APPEALED = 1;
    public const APPEAL_APPROVED = 2;
    public const APPEAL_REJECTED = 3;

    public const APPROVED = 1;
    public const REJECTED = 2;
    public const REASSESSED = 3;

    // payment_status
    public const PAID = 1;
    public const NOT_PAID = 2;

    protected $fillable = [
        'd_a_schedule_id',
        'taxpayer_id',

        'due_date',
        'assessment_id',
        'status',
        'editable',

        'gross_income',
        'non_taxable_income',
        'taxable_income',
        'amount_due',

        'assessment_type',

        'approval_status',
        'individual_id',
        'created_by',
        'created_by_app_id',
    ];

    public const TYPE_NORMAL = 'Normal';
    public const TYPE_BEST_OF_JUDGEMENT = 'Best of Judgement';
    public const TYPES = [
        DirectAssessment::TYPE_NORMAL,
        DirectAssessment::TYPE_BEST_OF_JUDGEMENT,
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'due_date' => 'date:Y-m-d',
    ];

    protected $dates = ['due_date', 'reminder_sent_at'];

    public function individual() {
        return $this->belongsTo(Individual::class);
    }

    public function dARecords() {
        return $this->hasOne(DARecord::class);
    }

    public function invoice() {
        return $this->hasOne(Invoice::class);
    }

    public function directAssessmentUpdates() {
        return $this->hasMany(DirectAssessmentUpdate::class);
    }
}

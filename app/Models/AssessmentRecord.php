<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AssessmentRecord extends Model
implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $table = 'monthly_assessment_records';
 
    protected $fillable = [ 
        'employee_id',
        'assessment_id', 
        
        'nontaxable_income',
        'taxable_income',
        'monthly_tax_due',

        'gross_income',
        'total_income',
        'life_assurance',

        'pension',
        'cra',
        'nhis', 
        'nhf',
    ];

    /**
     * 
     * relationship with Assessment
     */
    public function assessment() {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * 
     * relationship with Employee
     */
    public function employee() {
        return $this->belongsTo(Employee::class)->withTrashed();
    }
}

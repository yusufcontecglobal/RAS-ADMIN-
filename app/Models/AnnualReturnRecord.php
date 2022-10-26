<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AnnualReturnRecord extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    
    protected $table = 'annual_return_assessment_records';

    protected $fillable = [
        'employee_id',
        'taxpayer_id', 
        'annual_return_id', // relationship with AnnualReturn
        
        'monthly_income',
        'annual_gross_income', 
        'annual_tax_paid', 
        'months',
        'business_id',
        'expected_annual_tax',
        'expected_monthly_tax',
        'total_annual_income',
        'total_monthly_income',
        'annual_total_relief',
        'monthly_total_relief',
        'under_remittance'
    ];
    
    public function annualReturn() {
        return $this->belongsTo(AnnualReturn::class);
    }

    /**
     * 
     * relationship with Employee
     */
    public function employee() {
        return $this->belongsTo(Employee::class)->withTrashed();
    }
}

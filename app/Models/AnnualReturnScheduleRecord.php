<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AnnualReturnScheduleRecord extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    
    protected $fillable = [ 
        'employee_id',
        'taxpayer_id',  
        'annual_return_schedule_id',

        // 'monthly_income', 
        'annual_gross_income', 
        'annual_tax_paid', 
        'months',

        'first_name',
        'surname',
        'middle_name',
        'designation',
        'nationality',

        // 'date_promoted',
        'tin',
        "pension",
        "cra",
        "life_assurance",
        "nhf",	
        "nhis",
        "basic",
        "rent",
        "transport",
        "other_income",
        'total_income',
        'business_id',
        'expected_annual_tax',
        'expected_monthly_tax',
        'monthly_total_relief',
        'annual_total_relief',
        'year'
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'date_promoted' => 'date:Y-m-d',
    ];

    public function annualReturnRecord() {
        return $this->belongsTo(AnnualReturnRecord::class);
    }
}

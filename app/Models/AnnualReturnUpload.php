<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class AnnualReturnUpload extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    
    protected $fillable = [ 
        'business_id',
        'corporate_id',
        'taxpayer_id', 
        'annual_return_schedule_id',
        'annual_gross_income', 
        'annual_tax_paid', 
        'months',
        'first_name',
        'surname',
        'middle_name',
        'designation',
        'nationality',
        'tin',
        "pension",
        "cra",
        "life_assurance",
        "nhf",	
        "nhis",
        'basic',
        'other_income',
        'rent',
        'transport',
        'total_income'
    ];


    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'date_promoted' => 'date:Y-m-d',
    ];

}

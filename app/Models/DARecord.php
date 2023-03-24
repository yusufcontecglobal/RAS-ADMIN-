<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DARecord extends Model
{
    protected $fillable = [

        'taxpayer_id',
        'direct_assessment_id',

        // income
        // ----------------------
        'trade_business_income',
        'other_income',
        'terminal_bonus',
        'profit_sharing',

        'employment',
        'director_fees',
        'contract',
        'commission',

        'consultancy_fee',
        'benefit_of_kind',
        'allowance',

        //
        // 'dividend',
        'rent',
        'interest',
        'balancing_charge',
        'royalty',

        // deductions
        // ----------------------
        'gratuities',
        'other_deductions',
        'bonus',

        //
        'losses',
        'capital_allowance',
        'balancing_allowance',

        // reliefs
        // ----------------------
        'cra',
        'nhis',
        'life_assurance',
        // 'personal_allowance',
        
        // 'pra',
        'nhf',
        'nps',
        // 'ordinary_share',

        'total_income',
        'gross_income',
    ];
}

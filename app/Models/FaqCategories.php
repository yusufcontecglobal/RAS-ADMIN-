<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class FaqCategories extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = ['category'];

    public static function defaults()
    {
        return [
            'General Questions',
            'Pay-As-You-Earn (PAYE)',
            'Direct Assessment',
            'ETCC',
            'Withholding Tax',
            'Capital Gains Tax (CGT)',
            'Stamp Duties (SD)',
            'QWERTY'
        ];
    }
}

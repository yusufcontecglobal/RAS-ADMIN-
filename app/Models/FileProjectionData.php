<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class FileProjectionData extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    // protected $fillable = ['projection_id', 'corporate_id', 'employee_id', 'projection_year', 'month', 'nontaxable_income', 'taxable_income', 'annual_tax_due'];

    protected $guarded = ['id'];
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class RegistrationProcess extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = [
        'taxpayer_type_id', 'cac_number','tin', 'phone'
    ];

    public function taxpayerType()
    {
        return $this->belongsTo(TaxpayerType::class);
    }
}

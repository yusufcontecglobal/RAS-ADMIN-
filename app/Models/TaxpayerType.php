<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class TaxpayerType extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = ['name', 'status'];
    public const CORPORATE = 'Corporate';
    public const INDIVIDUAL = 'Individual';
    public const IND = 'IND';
    public const CMP = 'CMP';

    public static function defaults() {
        return [
            'Corporate', 'Individual',
        ];
    }
}

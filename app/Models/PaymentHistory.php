<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class PaymentHistory extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $fillable = ['payment_type', 'payment_description', 'amount', 'user_id', 'reference_id', 'status', 'employee_id', 'corporate_id'];
}

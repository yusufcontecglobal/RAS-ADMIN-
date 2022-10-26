<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MDAFrequency extends Model
{
    use HasFactory;
    protected $guarded =['id'];
    public const YEARLY = "Yearly";
    public const ONEOFPAYMENT = "One Off";
    public const MONTHLY ="Monthly";
}

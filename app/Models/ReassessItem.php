<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReassessItem extends Model
{
    protected $fillable = ['item_description', 'amount', 'reassessment_id'];
}

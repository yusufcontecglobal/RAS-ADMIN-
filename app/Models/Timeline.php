<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Timeline extends Model
{
    protected $fillable = [
        'corporate_id',
        'tax_office_id',
        'title',
        'body',
        'path',
        'item_date',
        'user_id',
        'role_id',
        'application_id',
        'business_id'
    ];
}

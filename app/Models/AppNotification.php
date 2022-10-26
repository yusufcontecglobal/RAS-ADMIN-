<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    protected $fillable = [
        'corporate_id',
        'title',
        'body',
        'path',
        'item_date',
    ];
}

<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    protected $fillable = [
        'title',
        'body',
        'start_date',
        'stop_date',
    ];

    protected $dates = [
        'start_date',
        'stop_date',
    ];

    /**
     * get the user that created the announcement
     */
    public function user() {
        return $this->belongsTo(User::class);
    }
}

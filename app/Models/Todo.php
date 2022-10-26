<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class Todo extends Model
{
    protected $fillable = ['user_id', 'title', 'description', 'due_date', 'priority', 'done'];

    protected $dates = ['due_date'];

    public function user() {
        return $this->belongsTo(User::class);
    }
}

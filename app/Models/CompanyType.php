<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyType extends Model
{
    protected $fillable = ['name', 'status'];

    public static function defaults() {
        return [
            'Owned by private individuals or companies',
            'Owned and managed by Government',
        ];
    }
}

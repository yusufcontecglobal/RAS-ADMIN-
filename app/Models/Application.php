<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Application extends Model
{

    public const SELF_SERVICE = 1;
    public const TAX_ADMIN = 2;

    public const UNIQUE_NAME_CORPORATE = 'CORPORATE';
    public const UNIQUE_NAME_ADMIN = 'ADMIN';
    public const UNIQUE_NAME_INDIVIDUAL = 'INDIVIDUAL';

    protected $fillable = ['name', 'status'];
    public static function defaults() {
        return [
            'Corporate PAYE', 'Admin Portal', 'Individual Assessment'
        ];
    }

    public static function corporateApp() {
        return 'Corporate PAYE';
    }

    public static function revenueBoardApp() {
        return 'Admin Portal';
    }

    public static function individualApp() {
        return 'Individual Assessment';
    }

    public function roles() {
        return $this->hasMany(Role::class);
    }
}

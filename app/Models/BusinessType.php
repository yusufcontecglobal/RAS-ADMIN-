<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessType extends Model
{
    protected $table = 'business_types';
    protected $fillable =['name'];
    public const FORMAL = 'Formal';
    public const INFORMAL = 'Informal';
    public const REMOTE = 'Remote';

    public const ALL = [
        BusinessType::FORMAL,
        BusinessType::INFORMAL,
        BusinessType::REMOTE,
    ];


}

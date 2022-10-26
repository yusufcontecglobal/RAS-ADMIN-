<?php

namespace App\Models;

class BusinessStatus
{
    public const ACTIVE = 'Active';
    public const INACTIVE = 'Inactive';

    public const ALL = [
        BusinessStatus::ACTIVE,
        BusinessStatus::INACTIVE,
    ];
}

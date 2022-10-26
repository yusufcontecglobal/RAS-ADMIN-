<?php

namespace App\Models;

class BusinessSize
{
    public const SMALL = 'Small';
    public const MEDIUM = 'Medium';
    public const LARGE = 'Large';

    public const ALL = [
        BusinessSize::SMALL,
        BusinessSize::MEDIUM,
        BusinessSize::LARGE,
    ];
}

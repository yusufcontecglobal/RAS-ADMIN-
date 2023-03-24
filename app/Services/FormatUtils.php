<?php

namespace App\Services;

final class FormatUtils {

    public static function numDecimal(float $value, int $dp = 2) {
        return number_format((float)$value, $dp, '.', '');
    }
}


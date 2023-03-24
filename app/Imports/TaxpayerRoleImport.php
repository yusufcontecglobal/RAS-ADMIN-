<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;

class TaxpayerRoleImport implements WithStartRow
{
    public function startRow(): int
    {
        // skip first row (the column titles row)
        return 2;
    }
}

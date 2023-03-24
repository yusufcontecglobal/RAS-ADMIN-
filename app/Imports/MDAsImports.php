<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;

class MDAsImports implements WithStartRow
{
    public function startRow(): int
    {
        return 2;
    }
}

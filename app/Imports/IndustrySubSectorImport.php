<?php

namespace App\Imports;

use App\Models\IndustrySubsector;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithStartRow;

class IndustrySubSectorImport implements WithStartRow
{
   
    public function startRow(): int
    {
        // skip first row (the column titles row)
        return 2;
    }
}

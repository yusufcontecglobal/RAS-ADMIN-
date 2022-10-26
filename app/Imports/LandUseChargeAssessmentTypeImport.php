<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithStartRow;

class LandUseChargeAssessmentTypeImport implements WithStartRow
{
    /**
    * @param Collection $collection
    */
    public function startRow() : int
    {
        return 2;
    }
}

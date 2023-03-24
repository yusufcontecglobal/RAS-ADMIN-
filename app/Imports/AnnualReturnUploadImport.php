<?php

namespace App\Imports;
use Illuminate\Support\Collection;
use App\Models\AnnualReturnUpload;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithStartRow;

class AnnualReturnUploadImport implements ToModel, WithStartRow
{
    use Importable;

    private $corporateId;

    public function __construct($corporateId)
    {
        $this->corporateId = $corporateId;
    }

    /**
     * 
     * create resources
     * 
     */
    public function model(array $row)  {

        $data = [
            'corporate_id'            => $this->corporateId,
            'taxpayer_id'             => trim($row[1]),

            // 'last_name'               => trim($row[2]),
            // 'first_name'              => trim($row[3]),
            // 'middle_name'             => trim($row[4]),
            // 'designation'             => trim($row[5]),
            // 'nationality'             => trim($row[6]),

            'monthly_income'          => trim($row[7]),
            'annual_gross_income'     => trim($row[8]),
            'annual_tax_paid'         => trim($row[9]),
            'months'                  => trim($row[10]),
        ];

        return new AnnualReturnUpload($data);
    }

    /**
     * @return int
     */
    public function startRow(): int
    {
        // skip first row (the column titles row)
        return 2;
    }
}

<?php

namespace App\Imports;

use App\Models\Application;
use Illuminate\Support\Collection;
use App\Models\Corporate;
use App\Models\Role;
use App\Models\TaxpayerType;
use App\Rules\PhoneNumber;
use App\User;
use App\Services\TokenGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Throwable;

class CorporateImport implements ToModel, WithStartRow
{
    use Importable;

    private $user;
    public $validationErrors;
    public $hasValidationErrors = false;
    public $updatedCount = 0;
    public $createdCount = 0;

    public function __construct()
    {
        $this->user = User::find(auth()->id());
    }

    public function model(array $row)
    {

        $data = [
            'cac_number'                => trim($row[0]),
            'tin'                       => trim($row[1]),
            'email'                     => trim($row[2]),
            'phone'                     => trim($row[3]),
            'contact_address'           => trim($row[4]),
            'company_name'              => trim($row[5]),

            'phone_2'                   => trim($row[6]),
            'email_2'                   => trim($row[7]),
            'tax_office_id'             => $this->user->tax_office_id,

            // 'industry_sector_id'        => trim($row[8]),
            'industry_sector_name'        => trim($row[8]),

            'created_by_app_id'         => $this->user->application_id,

            // optionals
            'taxpayer_id'               => isset($row[9]) ? trim($row[9]) : null,
            'status'                    => isset($row[10]) ? trim($row[10]) : null,

        ];

        return new Corporate($data);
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

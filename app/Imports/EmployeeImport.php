<?php

namespace App\Imports;
use Illuminate\Support\Collection;
use App\Models\Employee;
use App\Rules\PhoneNumber;
use App\Services\TokenGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Throwable;

class EmployeeImport implements ToModel, WithStartRow
{
    use Importable;

    private $corporateId;
    public $validationErrors;
    public $hasValidationErrors = false;
    public $updatedCount = 0;
    public $createdCount = 0;

    public function __construct($corporateId)
    {
        $this->corporateId = $corporateId;

    }

    public function model(array $row)
    {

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

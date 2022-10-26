<?php

namespace App\Imports;

use App\Models\Corporate;
use Maatwebsite\Excel\Concerns\ToModel;
use Illuminate\Support\Collection;
use App\Models\FileProjection;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Concerns\WithStartRow;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use App\Models\Employee;
use App\User;
use App\Rules\PhoneNumber;
use App\Services\AssessmentUtils;
use Throwable;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ProjectionsImport implements ToModel, WithStartRow
{
    /**
     * @param array $row
     *
     * @return \Illuminate\Database\Eloquent\Model|null
     */
    use Importable, SkipsErrors;

    private $corporate;

    public function __construct(Corporate $corporate)
    {
        $this->corporate = $corporate;
    }

    public function model(array $rows)
    {

        // $user = User::find(auth()->id());


        // foreach ($rows as $row) {

        //     // skip empty row
        //     // if (!isset($row[0])) continue;

        //     $employee = null;
        //     $employeeQuery = [];
        //     $data = [
        //         'bvn' => $row[9],
        //         'tin' => $row[10],
        //         'nin' => $row[11],
        //     ];
        //     if($data['bvn']) {
        //         $employeeQuery[] = ['bvn', '=', $data['bvn']];
        //     } elseif($data['tin']) {
        //         $employeeQuery[] = ['tin', '=', $data['tin']];
        //     } elseif($data['nin']) {
        //         $employeeQuery[] = ['nin', '=', $data['nin']];
        //     }
        //     $employee = Employee::where($employeeQuery)
        //                         ->withTrashed()
        //                         ->first();

        //     // $employee = Employee::where('id', $employee->id)->first();

        //     $employeeData = new Employee();


        //     $employeeData->gross_income = $employee->gross_income;
        //     $employeeData->cra = $employee->cra;
        //     $employeeData->pension = $employee->pension;
        //     $employeeData->nhis = $employee->nhis;
        //     $employeeData->nhf = $employee->nhf;
        //     // }

        //     $assessmentUtils = new AssessmentUtils($employeeData);

        //     // Check if employee exist
        //     if ($employee->deleted_at) {
        //         break;
        //     } else {
        //         $annualProjectionId = "PRJ"  . $row[9] . $employee->corporate_id;

        //         // if corporate id of the logged in user is the same as employee corporate id
        //         if (($user->hasRole('corporate_editor') && $user->corporate_id === $employee->corporate_id) ||
        //             ($user->hasRole('revenue_editor') && ($user->tax_office_id === $this->corporate->tax_office_id))
        //         ) {

        //             $fileProjection = FileProjection::where([
        //                 'employee_id'        => $employee->id,
        //                 'corporate_id'       => $employee->corporate_id,
        //                 'month'              => $row[8],
        //                 'projection_year'              => $row[9],
        //                 'file_projection_status'    => '0'
        //             ])->first();

        //             if ($fileProjection) {
        //                 $fileProjection->update([
        //                     'employee_id'        => $employee->id,
        //                     'corporate_id'       => $employee->corporate_id,
        //                     'taxpayer_id'        => $employee->taxpayer_id,
        //                     'month'              => $row[8],
        //                     'projection_year'              => $row[9],
        //                     'date_forwarded'     => now(),
        //                     'nontaxable_income'  => $assessmentUtils->getNonTaxableIncome(),
        //                     'taxable_income'     => $assessmentUtils->getTaxableIncome(),
        //                     'tax_due'            => $assessmentUtils->getMontlyTaxDue()
        //                 ]);
        //             } else {

        //                 FileProjection::create(
        //                     [
        //                         'employee_id'           => $employee->id,
        //                         'corporate_id'          => $employee->corporate_id,
        //                         'created_by_app_id'     => $user->application_id,
        //                         'taxpayer_id'           => $employee->taxpayer_id,
        //                         'month'                 => $row[8],
        //                         'projection_year'              => $row[9],
        //                         'projection_id'         => TokenGenerator::generateProjectionId(),
        //                         'user_id'               => $user->id,
        //                         'annual_projection_id'  => $annualProjectionId,
        //                         'forwarded_to'          => '0',
        //                         'date_forwarded'        => now(),
        //                         'nontaxable_income'     => $assessmentUtils->getNonTaxableIncome(),
        //                         'taxable_income'        => $assessmentUtils->getTaxableIncome(),
        //                         'tax_due'               => $assessmentUtils->getMontlyTaxDue()
        //                     ]
        //                 );
        //             }
        //         } else {
        //             return false;
        //         }
        //     }
        // }
    }

    public function startRow(): int
    {
        // skip first row, the titles row
        return 2;
    }



    // public function rules(): array
    // {
    //     return [
    //         '4' => ['required', new PhoneNumber],
    //         '8' => 'required|numeric|between:1,12',
    //         // '9' => 'required|digits:4|integer|min:1900|max:' . (date('Y')),
    //         // '9' => ['numeric', 'exists:employees,bvn'],
    //         // '10' => ['numeric', 'exists:employees,tin'],
    //         // '11' => ['numeric', 'exists:employees,nin'],

    //         '9' => 'nullable|required_without_all:tin,nin|numeric|digits:11|exists:employees,bvn',
    //         '10' => 'nullable|required_without_all:nin,bvn|numeric|digits:10|exists:employees,tin',
    //         '11' => 'nullable|required_without_all:tin,bvn|numeric|digits:11|exists:employees,nin',
    //     ];
    // }
}

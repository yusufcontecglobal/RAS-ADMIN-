<?php

namespace App\Services;

use App\Http\Requests\EmployeeImportRequest;
use App\Models\Application;
use App\Models\AssetTaxpayer;
use App\Models\Business;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\Individual;
use App\Models\Postalcode;
use App\Models\Role;
use App\Models\TaxpayerRole;
use App\Models\TaxpayerType;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Throwable;

class EmployeeService {

    private Request $request;

    public function __construct(Request $request) {
        $this->request = $request;
    }

    public static function createAccountForEmployee(Employee $employee) {

        if (!$employee)
            return;
        $user = User::find(auth()->id());
        /*         * ***
         * Create Individuals after employee is added
         */
        $application = Application::where('unique_name', Application::UNIQUE_NAME_INDIVIDUAL)->first();

        $query = [];
        $individual = Individual::where($query);
        if ($employee->bvn) {
            $individual->orWhere([['bvn', '=', $employee->bvn]]);
        } elseif ($employee->phone) {
            $individual->orWhere([['phone', '=', $employee->phone]]);
        } elseif ($employee->nin) {
            $individual->orWhere([['nin', '=', $employee->nin]]);
        } elseif ($employee->tin) {
            $individual->orWhere([['tin', '=', $employee->tin]]);
        } elseif ($employee->email) {
            $individual->orWhere([['email', '=', $employee->email]]);
        }

        try {

            $individual = $individual->first();
            if ($individual) {
                // set employee taxpayer id to match the individual taxpayer ID
                $employee->taxpayer_id = $individual->taxpayer_id;
                $employee->save();
            } else {
                $individualData = [
                    'application_id' => $application->id,
                    'title' => $employee->title,
                    'first_name' => $employee->first_name,
                    'surname' => $employee->last_name,
                    'email' => $employee->email,
                    'tin' => $employee->tin,
                    'phone' => $employee->phone,
                    'nationality' => $employee->nationality,
                    'tax_office_id' => $employee->corporate->tax_office_id,
                    'home_address' => $employee->home_address,
                    'bvn' => $employee->bvn,
                    'taxpayer_id' => $employee->taxpayer_id,
                    'zip_code' => $employee->zip_code,
                    'lga_code' => $employee->lga_code,
                    'state_code' => $employee->state_code,
                    'nin' => $employee->nin,
                    'created_by_app_id' => $user->application_id,
                ];

                $individual = Individual::create($individualData);
            }

            $user = User::where('email', $employee->email)->first();
            if (!$user) {
                $role = Role::where('name', 'individual_user')->first();

                $userData = [
                    'application_id' => $application->id,
                    'name' => $employee->last_name . ' ' . $employee->first_name,
                    'email' => $employee->email,
                    'phone' => $employee->phone,
                    'tax_office_id' => $employee->corporate->tax_office_id,
                    'home_address' => $employee->home_address,
                    'taxpayer_id' => $employee->taxpayer_id,
                    'taxpayer_type_id' => TaxpayerType::where('name', 'Individual')->first()->id,
                    'password'=> bcrypt(TokenGenerator::randStr(6)),
                    'activation_token' => bin2hex(random_bytes(60))
                ];

                $user = new User($userData);
                $user->role_id = $role->id;
                $user->individual_id = $individual->id;

                $user->save();

                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $user->email,
                    'account_confirmation',
                    [
                        'name' => $user->name,
                        'link_login' => url('api/auth/signup/activate/' . $user->activation_token),
                        'link_notification_options' =>  url(config('const.appHomeUrl')),
                        'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/login.png'
                        ]
                    );
                }

        } catch (Throwable $e) {

        }
    }

    /**
     * link a newly created employee to the business
     */
    public static function linkNewEmployeeIndividualAccountToBusiness(Employee $employee, TaxpayerRole $taxpayerRole = null): ?AssetTaxpayer {
        $individual = Individual::where('taxpayer_id', $employee->taxpayer_id)->first();
        if(!$individual) {
            return null;
        }

        if(!$taxpayerRole) {
            $taxpayerRole = TaxpayerRole::where('assigned_id', TaxpayerRole::FULL_TIME_EMPLOYEE_ASSIGNED_ID)->first();
        }
        if(!$taxpayerRole) {
            return null;
        }

        $user = User::find(auth()->id());

        // only create new linking if no such linking exists
        $assetTaxpayer = AssetTaxpayer::where([
            'individual_id' => $individual->id,
            'business_id' => $employee->business_id,
            'taxpayer_role_id' => $taxpayerRole->id,
        ])->first();

        if(!$assetTaxpayer) {
            $assetTaxpayer = new AssetTaxpayer([
                'individual_id' => $individual->id,
                'business_id' => $employee->business_id,
                'taxpayer_role_id' => $taxpayerRole->id,
            ]);

            $assetTaxpayer->tax_office_id = $user->tax_office_id;
            $assetTaxpayer->application_id = $user->application_id;
            $assetTaxpayer->save();
        }

        return $assetTaxpayer;
    }

    /**
     *
     * check if the certain conditions to create Employee are passed.
     */
    public static function computedTaxValues($totalIncome, $pension, $nhis, $nhf, $lifeAssurance, Employee $employee = null) {

        if ($employee) {
            $totalIncome = $totalIncome != null ? $totalIncome : $employee->total_income;
            $pension = $pension != null ? $pension : $employee->pension;
            $nhis = $nhis != null ? $nhis : $employee->nhis;
            $nhf = $nhf != null ? $nhf : $employee->nhf;
            $lifeAssurance = $lifeAssurance != null ? $lifeAssurance : $employee->life_assurance;
        }

        $grossIncome = AssessmentUtils::grossIncome(
                        $totalIncome,
                        $pension,
                        $nhis,
                        $nhf,
                        $lifeAssurance);

        $cra = AssessmentUtils::cra($grossIncome);

        $nonTaxableIncome = AssessmentUtils::nonTaxableIncome(
                        $cra,
                        $pension,
                        $nhis,
                        $nhf,
                        $lifeAssurance);

        $taxableIncome = AssessmentUtils::taxableIncome($totalIncome, $nonTaxableIncome);

        $errorMsg = null;

        if ($grossIncome < 0) {
            $errorMsg = "Total Income (₦$totalIncome) must not be less than the sum of Pension, NHIS, NHF and Life Assurance (₦$pension, ₦$nhis, ₦$nhf, ₦$lifeAssurance).";
        } elseif ($taxableIncome < 0) {
            $errorMsg = "Computed Taxable Income is less than zero: Gross Income(₦$totalIncome) is less than Non-taxable Income(₦$nonTaxableIncome)";
        }

        return [
            'status' => $errorMsg == null,
            'message' => $errorMsg,
            'data' => $errorMsg ? null : [
        'gross_income' => $grossIncome,
        'cra' => $cra,
        'non_taxable_income' => $nonTaxableIncome,
        'taxable_income' => $taxableIncome,
            ]
        ];
    }

    public function getEmployees() {

        $request = $this->request;

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = 'No employees retrieved.';

        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        }
        // Find Corporate id
        $assetTaxpayer = AssetTaxpayer::where([
            'business_id' => $request->business_id,
        ])
        ->whereNotNull('corporate_id')
        ->first();

        if ($user->actingForRevenue()) {
            $request->merge([
                'corporate_id' => $assetTaxpayer->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
            'business_id' => 'required|integer|exists:businesses,id',
            'tax_office_id' => 'required|integer|exists:tax_offices,id',
            'per_page' => 'nullable|integer',
        ]);

        $colEquals = $request->validated();
        $corporate = Corporate::find($request->corporate_id);

        try {

            if (!$user->actingForCorporate() && !$user->actingForRevenue()) {
                $responseMessage = "You don't have the right permissions to query employee list.";
            } elseif ($user->actingForRevenue() && !$user->hasRole('revenue_super_admin') && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = "The selected corporate does not belong to your tax office.";
            } else {

                $query = [
                    ['corporate_id', '=', $request->corporate_id],
                    ['business_id', '=', $request->business_id],
                ];

                foreach ($colEquals as $safeTableCol => $userInput) {

                    if ($userInput === null)
                        continue;

                    $query = array_merge($query, [
                        [$safeTableCol, 'LIKE', '%' . $userInput . '%'],
                    ]);
                }

                $employees = Employee::where($query);

                if ($request->per_page) {
                    $employees = $employees->paginate((int) $request->per_page);
                    $responseData = $employees;
                } else {
                    $employees = $employees->get();
                    $responseData = [];
                    $responseData['data'] = $employees;
                }

                if ($employees && $employees->count() > 0) {
                    $responseMessage = 'Employees found.';
                } else {
                    $responseMessage = 'No employees found.';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Employees'));

        return response()->json($res);
    }

    /**
     *
     * get the employee matching the id in the request
     */
    public function getSingleEmployee($id) {

        $request = $this->request;

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $corporate = Corporate::find($request->corporate_id);

        try {
            if (!$user->actingForCorporate() && !$user->actingForRevenue()) {
                $responseMessage = "You don't have the right permissions to query employee list.";
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = "The selected corporate does not belong to your tax office.";
            } else {
                // get the corporate of the authenticated user
                // and find the employee of interest
                if ($corporate && $corporate->employees) {
                    $responseData = DB::table('employees')
                                    ->leftJoin('postalcodes', 'postalcodes.id', '=', 'employees.zip_code')
                                    ->select('employees.*', 'postalcodes.postalcode')
                                    ->where('employees.id', '=', $id)->first();
                }

                if (!$responseData) {
                    $responseMessage = 'No such employee in your organization.';
                } else {
                    $responseMessage = 'Employee found.';
                    $status = true;
                }
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Single Employees'));

        return response()->json($res);
    }

    public static function employeesImportData($row, $corporate_id, $business_id) {
        $data = [
            'corporate_id' => $corporate_id,
            'business_id' => $business_id,
            'title' => isset($row[1]) ? trim($row[1]) : null,
            'first_name' => isset($row[2]) ? trim($row[2]) : null,
            'last_name' => isset($row[3]) ? trim($row[3]) : null,
            'other_name' => isset($row[4]) ? trim($row[4]) : null,
            'phone' => isset($row[5]) ? trim($row[5]) : null,
            'email' => isset($row[6]) ? trim($row[6]) : null,
            'taxpayer_id' => isset($row[7]) ? trim($row[7]) : null,
            'tin' => isset($row[8]) ? trim($row[8]) : null,
            'nin' => isset($row[9]) ? trim($row[9]) : null,
            'bvn' => isset($row[10]) ? trim($row[10]) : null,
            'nationality' => isset($row[11]) ? trim($row[11]) : null,
            'home_address' => isset($row[12]) ? trim($row[12]) : null,
            'zip_code' => isset($row[13]) ? trim($row[13]) : null,
            'lga_code' => isset($row[14]) ? trim($row[14]) : null,
            'designation' => isset($row[15]) ? trim($row[15]) : null,
            'start_month' => isset($row[16]) ? trim($row[16]) : null,
            'basic' => isset($row[17]) ? trim($row[17]) : null,
            'rent' => isset($row[18]) ? trim($row[18]) : null,
            'transport' => isset($row[19]) ? trim($row[19]) : null,
            'other_income' => isset($row[20]) ? trim($row[20]) : null,
            // 'total_income' => isset($row[21]) ? trim($row[21]) : null,
            'pension' => isset($row[21]) ? trim($row[21]) : null,
            'nhf' => isset($row[22]) ? trim($row[22]) : null,
            'nhis' => isset($row[23]) ? trim($row[23]) : null,
            'life_assurance' => isset($row[24]) ? trim($row[24]) : null,
        ];

        // print_r($data);

        $data['total_income'] = $data['basic'] + $data['rent'] + $data['transport'] + $data['other_income'];

        $monthNumeral = Employee::defaultMonths();
        if ($data['start_month'] && $data['start_month'] != '' && !empty($data['start_month'])) {
            $start_month = $monthNumeral[strtolower($data['start_month'])] ?? null;
            $data['start_month'] = $start_month;
        }
        if ($data['zip_code'] && $data['zip_code'] != '' && !empty($data['zip_code'])) {
            $postalcode = Postalcode::where('city', $data['zip_code'])->first();
            $zip_code = $postalcode->city ?? null;
            $data['zip_code'] = $zip_code;
        }

        // the fieds used to search employees MUST not be nullable in the database
        $employee = null;
        $employeeQuery = self::employeeQueries($data);
        $employee = Employee::where($employeeQuery)->withTrashed()->first();

        $computedTaxValues = EmployeeService::computedTaxValues(
                        $data['total_income'],
                        $data['pension'],
                        $data['nhis'],
                        $data['nhf'],
                        $data['life_assurance'],
                        $employee);
        return [
            'computedTaxValues' => $computedTaxValues,
            'data' => $data,
            'employee' => $employee,
        ];
    }

    public static function employeeQueries($data) {
        $employeeQuery = [];
            $employeeQuery[] = ['business_id', '=', $data['business_id']];
            $employeeQuery[] = ['corporate_id', '=', $data['corporate_id']];
        if ($data['taxpayer_id']) {
            $employeeQuery[] = ['taxpayer_id', '=', $data['taxpayer_id']];
        } elseif ($data['bvn']) {
            $employeeQuery[] = ['bvn', '=', $data['bvn']];
        } elseif ($data['tin']) {
            $employeeQuery[] = ['tin', '=', $data['tin']];
        } elseif ($data['nin']) {
            $employeeQuery[] = ['nin', '=', $data['nin']];
        } elseif ($data['email']) {
            $employeeQuery[] = ['email', '=', $data['email']];
        }
        return $employeeQuery;
    }

    public static function userCanCreateOrImportOrUpdateEmployee($user, $corporate, $request, $method = null) {
        $responseMessage = '';

        $taxpayerRole = TaxpayerRole::where('assigned_id', TaxpayerRole::CORPORATE_BUSINESS_HEADQUARTERS_ASSIGNED_ID)->first();

        $assetTaxpayer = AssetTaxpayer::where([
             'business_id'=>$request->business_id,
             'taxpayer_role_id'=> $taxpayerRole->id,
             'corporate_id'=>$request->corporate_id
            ])->where('corporate_id', '>', 0 )->first();

        if (!$assetTaxpayer) {
            $responseMessage = "This Business does not belong to any Taxpayer or to the selected corporate";
        } elseif ($user->actingForRevenue() && $user->hasRole('revenue_editor') && !AssetService::userAndCorporateBelongToSameTaxOffice($request->corporate_id)
        ) {
            $responseMessage = "You don't belong to this tax office";
        } elseif ($user->actingForCorporate() && !$assetTaxpayer) {
            $responseMessage = "You can't create an employee for this business";
        } elseif ($user->actingForCorporate() && $assetTaxpayer->corporate_id != $user->corporate_id) {
            $responseMessage = "You can't create an employee for this business";
        } elseif ($corporate->tax_office_id != $user->tax_office_id) {
            $responseMessage = 'You cannot create/edit an employee for a company that does not belong to your tax office.';
        } elseif ($method == 'store') {
            if ($user->actingForCorporate() && $user->corporate_id != $corporate->id) {
                $responseMessage = 'You cannot create employee for a different organisation';
            }
        } elseif ($method == 'import' || $method == 'update') {
            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } elseif ($user->actingForCorporate() && $user->corporate_id != $corporate->id) {
                $responseMessage = 'You cannot update employee for a different organisation';
            }
        }

        return $responseMessage;
    }

    public static function employeeImportProcess(array $rowsData, $corporate, $request) {
        $hasValidationErrors = false;
        $validationErrors = [];
        $rowCount = 0;
        $updatedCount = 0;
        $createdCount = 0;
        $employeeRules = [];
        // $employeeRules = EmployeeImportRequest::EmployeesImportRules()['create_rules'];

        foreach ($rowsData[0] as $row) {
            $rowCount++;
            // skip empty row
            if (!isset($row[0])) {
                continue;
            }

            $extractedData = EmployeeService::employeesImportData($row, $corporate->id, $request->business_id);
            $data = $extractedData['data'];

            $employee = $extractedData['employee'];
            $computedTaxValues = $extractedData['computedTaxValues'];

            if (!$computedTaxValues['status']) {
                $hasValidationErrors = true;
                $validationErrors['row_' . $rowCount] = [
                    $computedTaxValues['message']
                ];
            }

            // merge computed values to employee data
            $data['gross_income'] = $computedTaxValues['data']['gross_income'];
            $data['cra'] = $computedTaxValues['data']['cra'];

            // if employee exists
            if ($employee) {
                if ($employee->trashed()) {
                    $employee->restore();
                }

                if (!$data['home_address']) {
                    $data['home_address'] = $corporate->contact_address;
                }
                if (!$data['lga_code']) {
                    $data['lga_code'] = $corporate->lga_code;
                }

                if (!$data['taxpayer_id'] || trim($data['taxpayer_id']) == '') {
                    unset($data['taxpayer_id']);
                }


                $employeeRules = array_merge(//merge more rules, the second instance this time
                        $employeeRules,
                        EmployeeImportRequest::EmployeesImportRules($employee->id)['update_rules']
                );

                $validator = Validator::make(
                                $data,
                                $employeeRules,
                                EmployeeImportRequest::employeeImportValidationMessages()['messages_for_create_or_update_rules']
                );

                if ($validator->fails()) {
                    $hasValidationErrors = true;
                    $validationErrors['row_' . $rowCount][] = $validator->errors()->all()[0];
                    return [
                        'validationErrors' => $validationErrors,
                        'hasValidationErrors' => $hasValidationErrors,
                        'createdCount' => $createdCount,
                        'updatedCount' => $updatedCount,
                    ];
                }
                $employee->update($data);

                // update in schedule record
                ScheduleUtils::updateScheduleRecord($employee);

                $updatedCount++;

            } else {
                // if no address/lga, use the corporate address/lga
                if (!$data['home_address']) {
                    $data['home_address'] = $corporate->contact_address;
                }
                if (!$data['lga_code']) {
                    $data['lga_code'] = $corporate->lga_code;
                }
                $employeeRules = array_merge($employeeRules,EmployeeImportRequest::EmployeesImportRules()['create_rules']);

                $validator = Validator::make(
                                $data,
                                $employeeRules,
                                EmployeeImportRequest::employeeImportValidationMessages()['messages_for_create_or_update_rules']
                );

                if ($validator->fails()) {
                    $hasValidationErrors = true;
                    $validationErrors['row_' . $rowCount][] = $validator->errors()->all()[0];
                    return [
                        'validationErrors' => $validationErrors,
                        'hasValidationErrors' => $hasValidationErrors,
                        'createdCount' => $createdCount,
                        'updatedCount' => $updatedCount,
                    ];
                } else {
                    // Employee model observer creates Individual & User if neccessary
                    $taxpayerId = $data['taxpayer_id'];
                    if (!isset($taxpayerId) || trim($taxpayerId) === '') {
                        $taxpayerId = TokenGenerator::makeTaxpayerId();
                        $employeeRules = array_merge($employeeRules, [
                            'taxpayer_id' => 'nullable|string',
                        ]);
                    }

                    $data = array_merge($data, [
                        'taxpayer_id' => $taxpayerId,
                    ]);


                    $employee = Employee::create($data);

                    // update in schedule record
                    ScheduleUtils::updateScheduleRecord($employee);
                    $createdCount++;
                }
            }
        }
        return [
            'validationErrors' => $validationErrors,
            'hasValidationErrors' => $hasValidationErrors,
            'createdCount' => $createdCount,
            'updatedCount' => $updatedCount,
        ];
    }

    public static function isUserExistsForSameBusinessAndCorporate($request) {
        $responseMessage = '';
        $query = [];
        $employee = Employee::where($query);
        if (request()->bvn) {
            $employee->orWhere([['bvn', '=', request()->bvn]]);
        } elseif (request()->phone) {
            $employee->orWhere([['phone', '=', request()->phone]]);
        } elseif (request()->nin) {
            $employee->orWhere([['nin', '=', request()->nin]]);
        } elseif (request()->tin) {
            $employee->orWhere([['tin', '=', request()->tin]]);
        } elseif (request()->email) {
            $employee->orWhere([['email', '=', request()->email]]);
        }

        $employee = $employee->orderBy('id', 'desc')->first();
        if($employee){
            if($employee->business_id == request()->business_id && $employee->corporate_id == request()->corporate_id ){
                $responseMessage = "This Employee already exists with same Corporate and Business";
            }
        }
        return $responseMessage;
    }

    public static function employeeExistsInOurSystem(Request $request) {
        $employee = null;
        $query = [];
        $employee = Employee::where($query);
        if ($request->bvn) {
            $employee->orWhere([['bvn', '=', $request->bvn]]);
        } if ($request->phone) {
            $employee->orWhere([['phone', '=', $request->phone]]);
        } if ($request->nin) {
            $employee->orWhere([['nin', '=', $request->nin]]);
        } if ($request->tin) {
            $employee->orWhere([['tin', '=', $request->tin]]);
        }
        if ($request->email){
            $employee->orWhere([['email', '=', $request->email]]);
        }if ($request->taxpayer_id){
            $employee->orWhere([['taxpayer_id', '=', $request->taxpayer_id]]);
        }

        return $employee->first();
    }

    public static function employeeExistsInOurSystemForThisBusiness($data) {
        $employee = null;
        $query = [];
        $businessID = $data['business_id'];
        // $corporateID = $data['corporate_id'];
        $employee = Employee::where($query);
        if ($data['bvn']) {
                $employee->orWhere(function($query) use ($data, $businessID) {
                $query->where('bvn',$data['bvn']);
                $query->where('business_id',$businessID);
                // $query->where('corporate_id',$corporateID);
              });

        }
         if ($data['phone']) {
                $employee->orWhere(function($query) use ($data, $businessID) {
                $query->where('phone',$data['phone']);
                $query->where('business_id',$businessID);
                // $query->where('corporate_id',$corporateID);
              });

        } if ($data['nin']) {
            $employee->orWhere(function($query) use ($data, $businessID) {
                $query->where('nin',$data['nin']);
                $query->where('business_id',$businessID);
                // $query->where('corporate_id',$corporateID);
              });

        } if ($data['tin']) {
               $employee->orWhere(function($query) use ($data, $businessID) {
                $query->where('tin',$data['tin']);
                $query->where('business_id',$businessID);
                // $query->where('corporate_id',$corporateID);
              });

        }
        if ($data['email']){
            $employee->orWhere(function($query) use ($data, $businessID) {
                $query->where('email',$data['email']);
                $query->where('business_id',$businessID);
                // $query->where('corporate_id',$corporateID);
              });

        }if ($data['taxpayer_id']){
                $employee->orWhere(function($query) use ($data, $businessID) {
                $query->where('taxpayer_id',$data['taxpayer_id']);
                $query->where('business_id',$businessID);
                // $query->where('corporate_id',$corporateID);
              });
        }
        return $employee->first();
    }

    public static function createEmployeeIfNotFound($data)
    {

       $createEmployeeData = [
        'corporate_id' =>$data['corporate_id'],
        'business_id' => $data['business_id'],
        'nin' => $data['nin'],
        'tin' => $data['tin'],
        'bvn' => $data['bvn'],
        'nhis' => $data['nhis'],
        'nhf'  => $data['nhf'],
        'taxpayer_id' => $data['taxpayer_id'],
        'title' => $data['title'],
        'designation'  => $data['designation'],
        'first_name' => $data['first_name'],
        'last_name' => $data['last_name'],
        'other_name' => $data['other_name'],
        'email' => $data['email'],
        'phone' => $data['phone'],

        'gross_income' => $data['annual_gross_income'],
        'pension' => $data['pension'],
        'rent' => $data['rent'],
        'transport' => $data['transport'],
        'start_month' => $data['start_month'],
        'nationality' => $data['nationality'],
        'zip_code' => $data['zip_code'],
        'home_address' => $data['home_address'],

        'cra' => $data['cra'],
        'total_income' => $data['total_income'],
        'life_assurance' => $data['life_assurance'],
        'lga_code' => $data['lga_code'],
        'basic' => $data['basic'],
        'other_income' => $data['other_income']
       ] ;

       return Employee::create($createEmployeeData);
    }

    public static function calculateCRA($gorossIncome)
    {
       $highestValue = 0;
       $twentyPercentReliefInPercentage = 20/ 100;//whichever is greater use it
       $twentyOnePercentRelief = 21/100;
       $twoHundredThousandConsolidation = ($gorossIncome * $twentyPercentReliefInPercentage) + (16666.67);
       $onePercenOfGrossIncomeConsolidation = (($gorossIncome * $twentyOnePercentRelief));
       $highestValue += $twoHundredThousandConsolidation > $onePercenOfGrossIncomeConsolidation?$twoHundredThousandConsolidation:$onePercenOfGrossIncomeConsolidation;
       return $highestValue;

    }
}

<?php

namespace App\Http\Controllers;

use App\Imports\IndividualImport;
use App\Models\Individual;
use App\Models\Application;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\Postalcode;
use App\Models\Role;
use App\Models\Timeline;
use App\Rules\PhoneNumber;
use App\User;
use Illuminate\Http\Request;
use App\Services\AccountService;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use App\Services\ValidationUtils;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class IndividualController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function individualSignupForNewUser(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $application = Application::where('unique_name', Application::UNIQUE_NAME_INDIVIDUAL)->first();
        $request->merge([
            'application_id' => $application->id, 
            'taxpayer_id' => TokenGenerator::makeTaxpayerId(),
        ]);

        $role = Role::where('name', 'individual_user')->first();

        $signUpUtils = new AccountService();
        $res = $signUpUtils->createUserAndIndividual($request, $role->id);
        
        if ($res['failure']) {
            $responseMessage = $res['message'];
            $error = $res['error'];
            $status = false;
        } else {
            if ($res['mailFailure']) {
                $responseMessage = 'Account created. ' . $res['message'];
            } else{
                if($res['emailSupplied']){//send an notification if a valid email was supplied
                    // $email = $res['data']['individual']['email'];
                    // $name = $res['data']['individual']['email'];
                    // EmailUtils::sendEmail(
                    //     config('mail.from.address'),
                    //     $individualData['email'],
                    //     'account_confirmation',
                    //     [
                    //         'name' => $name,
                    //         'link_login' => url('api/auth/signup/activate/' .$token),
                    //         'link_notification_options' =>  url(config('const.appHomeUrl')),
                    //         'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                    //         'image_1' => 'images/email/logo.jpg',
                    //         'image_2' => 'images/email/banner.jpg',
                    //         'image_3' => 'images/email/login.png'
                    //     ]
                    // );

                    // I will look into this later
                }

                $responseMessage = 'Account created.';
            }
            $status = true;
            $responseData = $res['data'];
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Individual Sign Up'));

        return response()->json($res);
    }

    public function individualSignupForExistingUser(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $rules = [
            'bvn' => 'required|numeric|digits:11|exists:employees,bvn'
        ];

        $messages = [
            'required' => 'The '. strtoupper(':attribute').' field is required.',
            'exists' => "This " . strtoupper(':attribute') . " doesn’t exist on the NSIRS platform.",
        ];
        
        Validator::make($request->all(), $rules, $messages)->validate();

        $application = Application::where('unique_name', Application::UNIQUE_NAME_INDIVIDUAL)->first();

        $employee = Employee::where(['bvn' => $request->bvn])->first();
        if ($employee) {

            $request->merge([
                'application_id' => $application->id,
                'title' => $employee->title,
                'first_name' => $employee->first_name,
                'surname' => $employee->last_name,
                'email' => $employee->email,
                'tin' => $employee->tin,
                'nin' => $employee->nin,
                'phone' => $employee->phone,
                'nationality' => $employee->nationality,
                // 'gender' => $employee->gender,
                // 'date_of_birth' => $employee->date_of_birth,
                // 'marital_status' => $employee->marital_status,
                'lga_code' => $employee->lga_code,
                'tax_office_id' => $employee->corporate->tax_office_id,
                'home_address' => $employee->home_address,
                'bvn' => $employee->bvn,
                'taxpayer_id' => $employee->taxpayer_id,
                'zip_code' => $employee->zip_code,
                'lga_code' => $employee->lga_code,
            ]);


            $role = Role::where('name', 'individual_user')->first();


            $signUpUtils = new AccountService();
            $res = $signUpUtils->createUserAndIndividual($request, $role->id, true);

        } else {
            $responseMessage = "User not found.";
        }

        if ($res['failure']) {
            $responseMessage = $res['message'];
            $error = $res['error'];
            $status = false;
        } else {
            if ($res['mailFailure']) {
                $responseMessage = 'Account created. ' . $res['message'];
            } else {
                $responseMessage = 'Account created.';
            }
            $status = true;
            $responseData = $res['data'];
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Individual Sign Up for Existing User'));

        return response()->json($res);
    }

    public function individualBvnVerification(Request $request)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        // validate input
        $validatedInput = [
            'identification_type' => 'required|integer|min:1|max:4',
            'bvn' => 'nullable|required_if:identification_type,==,1|string',
            'tin' => 'nullable|required_if:identification_type,==,2|string',
            'nin' => 'nullable|required_if:identification_type,==,3|string',
            'phone' => ['nullable','required_if:identification_type,==,4', new PhoneNumber]
        ];
        $messages = [
            'bvn.required_if' => 'The ' . strtoupper(':attribute') . '  field is required.',
            'tin.required_if' => 'The JTB-TIN field is required.',
            'nin.required_if' => 'The ' . strtoupper(':attribute') . ' is required.',
            'phone.required_if' => 'The :attribute' . ' field is required.',
        ];
        $validatedData = Validator::make($request->all(), $validatedInput, $messages)->validate();

        try {

            if ($request->has('identification_type') && $request->identification_type == Individual::IDENTIFICATION_TYPE_BVN) {
                $condition = 'bvn';
                $queryRequest = $request->bvn;
                $msgRes = strtoupper($condition);
            } elseif ($request->has('identification_type') && $request->identification_type == Individual::IDENTIFICATION_TYPE_JTB_TIN) {
                $condition = 'tin';
                $queryRequest = $request->tin;
                $msgRes = strtoupper($condition);
            } elseif ($request->has('identification_type') && $request->identification_type == Individual::IDENTIFICATION_TYPE_NIN) {
                $condition = 'nin';
                $queryRequest = $request->nin;
                $msgRes = strtoupper($condition);
            } elseif ($request->has('identification_type') && $request->identification_type == Individual::IDENTIFICATION_TYPE_PHONE) {
                $condition = 'phone';
                $queryRequest = $request->phone;
                $msgRes = strtoupper($condition);
            }
            $individual = Individual::where($condition, $queryRequest)->first();
            $employee = Employee::where($condition, $queryRequest)->first();
            
            if ($individual || $employee) {
                $responseMessage = $msgRes." already exist.";
            } else {
                $status = true;
                $responseMessage = "Successful";
                $response = "success";
            }
        } catch (\Throwable $e) {
            $responseMessage =  "An error occurred.";
            $error = LogUtils::errorLog($e);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Individual BVN Availability'));

        return response()->json($res);
    }

    public function create(Request $request) {

        // this taxpayer should belong to the same tax office as the authenticated user
        $request->merge([
            'tax_office_id' => auth()->user()->tax_office_id,
        ]);

        if($request->existing_taxpayer) { // already has taxpayer id
            return $this->individualSignupForExistingUser($request);
        } else {
            return $this->individualSignupForNewUser($request);
        }
    }

    public function importIndividualTaxpayers(Request $request) {
        ini_set('max_excution_time',300);
        $user = User::find(auth()->id());

        $rules = [
            'taxpayers_file' => 'required|mimetypes:xlsx,xls,csv,txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|max:1024',
        ];

        $messages = [
            'required' => 'The :attribute field must be supplied.',
            'mimetypes' => 'The :attribute file must be a valid Microsoft Excel, csv, or txt file.',
        ];
        
        Validator::make($request->all(), $rules, $messages)->validate();

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        DB::beginTransaction();

        try {
        
            $fileToImport = $request->file('taxpayers_file');
            $rows = Excel::toArray(new IndividualImport(), $fileToImport);

            $usersCount = 0;
            $updatedCount = 0;
            $createdCount = 0;
            $rowCount = 0;
            $validationErrors = [];
            $individualsToEmail = [];
            $hasValidationErrors = false;
            $codeError = false;

            $individualRules = [
                'title' => 'required|string|max:255',
                'first_name' => 'required|string|max:255',
                'surname' => 'required|string|max:255',
                'email' => 'nullable|email|max:255|unique:individuals,email',
                'bvn' => 'nullable|required_without_all:tin,nin|numeric|digits:11|unique:individuals,bvn', // used to find existing taxpayer
                'tin' => 'nullable|string|min:10|max:13|unique:individuals,tin', 
                'nin' => 'nullable|required_without_all:tin,bvn|numeric|digits:11|unique:individuals,nin', 
                'phone' =>  ['required','unique:individuals,phone', new PhoneNumber],
                'gender' => 'nullable|string|max:255',
                'nationality' => 'required|string|max:255',
                'date_of_birth' => 'nullable|date_format:Y-m-d|before_or_equal:now',
                'marital_status' => 'nullable|string|max:255',
                'occupation' => 'nullable|string|max:255',
                'home_address' => 'required|string',
                'zip_code' => 'required|string|exists:postalcodes,city',
                'lga_code' => 'required|string|exists:states,lga_code',
            ];

            foreach ($rows[0] as $row) { 
                
                // skil title row
                if($rowCount == 0) {
                    $rowCount++;
                    continue;
                };

                $rowCount++;
                $hasValidEmail = true;
                
                // skip empty row
                if(!isset($row[0])) {
                    continue;
                }

                $data = [
                    'title'                     => isset($row[0]) ? trim($row[0]) : null,
                    'first_name'                => isset($row[1]) ? trim($row[1]) : null,
                    'surname'                   => isset($row[2]) ? trim($row[2]) : null,
                    'email'                     => isset($row[3]) ? trim($row[3]) : null,
                    'bvn'                       => isset($row[4]) ? trim($row[4]) : null,
                    'tin'                       => isset($row[5]) ? trim($row[5]) : null,
                    'phone'                     => isset($row[6]) ? trim($row[6]) : null,
                    'gender'                    => isset($row[7]) ? trim($row[7]) : null,
                    'nationality'               => isset($row[8]) ? trim($row[8]) : null,
                    'date_of_birth'             => isset($row[9]) ? trim($row[9]) : null,
                    'marital_status'            => isset($row[10]) ? trim($row[10]) : null,
                    'occupation'                => isset($row[11]) ? trim($row[11]) : null,
                    'home_address'              => isset($row[12]) ? trim($row[12]) : null,
                    'zip_code'                  => isset($row[13]) ? trim($row[13]) : null,
                    'lga_code'                  => isset($row[14]) ? trim($row[14]) : null,
                    'nin'                  => isset($row[15]) ? trim($row[15]) : null,

                    'tax_office_id'             => $user->tax_office_id,
                    'created_by_app_id'         => $user->application_id,
                ];

                if(!trim($row[3])) {
                    $hasValidEmail = false;
                    $data['email'] = TokenGenerator::randStr(6) . trim($row[4]) . '@' . 'example' . TokenGenerator::randInt(6) . '.com';
                }

                // get the individual
                $individual = null;
                $individualQuery = [];
                
                if($data['bvn']) {
                    $individualQuery[] = ['bvn', '=', $data['bvn']];
                } elseif($data['tin']) {
                    $individualQuery[] = ['tin', '=', $data['tin']];
                } elseif($data['nin']) {
                    $individualQuery[] = ['nin', '=', $data['nin']];
                } elseif($data['phone']) {
                    $individualQuery[] = ['phone', '=', $data['phone']];
                } elseif($data['email']) {
                    $individualQuery[] = ['email', '=', $data['email']];
                }

                $individual = Individual::where($individualQuery)->first();
                if(ValidationUtils::startsWithNumber($data['first_name'])) {
                    $hasValidationErrors = true;
                    $validationErrors['row_' . $rowCount] = [
                        'Invalid first name',
                    ];
                }

                if(ValidationUtils::startsWithNumber($data['surname']) ) {
                    $hasValidationErrors = true;
                    $validationErrors['row_' . $rowCount] = [
                        'Invalid surname',
                    ];
                }
                

                // if individual exists
                if($individual && $individual->tax_office_id != $user->tax_office_id) {
                    $hasValidationErrors = true;
                    $validationErrors['row_' . $rowCount] = [
                        'This taxpayer exists but does not belong to your tax office.'
                    ];
                } elseif($individual) {

                    $individualRules = array_merge($individualRules, [
                        'bvn' => 'nullable|required_without_all:tin,nin|numeric|digits:11|unique:individuals,bvn,' . $individual->id,
                        'email' => 'required|email|unique:individuals,email,' . $individual->id,
                        'tin' => 'nullable|required_without_all:nin,bvn|string|min:10|max:13|unique:individuals,tin,' . $individual->id,
                        'nin' => 'nullable|required_without_all:tin,bvn|string|min:10|max:13|unique:individuals,nin,' . $individual->id,
                        'phone' => 'required|numeric|digits:11|unique:individuals,phone,' . $individual->id,
                    ]);                       
                            
                    $validator = Validator::make(
                        $data,
                        $individualRules,
                        [
                            'phone.unique' => 'The phone number has already been taken.',
                        ]
                    );

                    if($validator->fails()) {
                        $hasValidationErrors = true;
                        $validationErrors['row_' . $rowCount] = $validator->errors()->all();
                    } else {

                        // override some fields
                        $data['zip_code'] = Postalcode::where('city', $data['zip_code'])->first()->id;

                        // update
                        $individual->update($data);
                        $updatedCount++;
                    }
                } else { 
                    
                    $taxpayerId = TokenGenerator::makeTaxpayerId();

                    $data = array_merge($data, [
                        'taxpayer_id' => $taxpayerId,
                    ]);

                    $validator = Validator::make(
                        $data,
                        $individualRules,
                        [
                            'phone.unique' => 'The phone number has already been taken.',
                        ]
                    );

                    $validatorEmployee = Validator::make(
                        [
                            'bvn' => $data['bvn'],
                            'nin' => $data['nin'],
                            'tin' => $data['tin'],
                            'email' => $data['email'],
                        ],
                        [
                            'bvn' => 'nullable|required_without_all:tin,nin|numeric|digits:11|unique:employees,bvn', 
                            'nin' => 'nullable|required_without_all:tin,bvn|numeric|digits:11|unique:employees,nin', 
                            'tin' => 'nullable|required_without_all:bvn,nin|string|min:10|max:13|unique:employees,tin', 
                            'email' => 'required|email|max:255|unique:employees,email',
                        ],
                    );
                    $validatorUser = Validator::make(
                        [
                            'email'         => $data['email'],
                            'phone'         => $data['phone'],
                            'first_name'    => $data['first_name'],
                            'surname'       => $data['surname'],
                        ],
                        [
                            'email' => 'required|email|max:255|unique:users,email',
                            'phone'             => ['required', new PhoneNumber],
                            'first_name'        => 'required|string|max:255',
                            'surname'           => 'required|string|max:255',
                        ],
                        [
                            'email.unique' => 'User with that :attribute already exist.'
                        ]
                    );

                    if($validator->fails()) {
                        $hasValidationErrors = true;
                        $validationErrors['row_' . $rowCount] = $validator->errors()->all();
                    } elseif($validatorEmployee->fails()) {
                        $hasValidationErrors = true;
                        $validationErrors['row_' . $rowCount] = $validatorEmployee->errors()->all();
                    } elseif($validatorUser->fails()) {
                        $hasValidationErrors = true;
                        $validationErrors['row_' . $rowCount] = $validatorUser->errors()->all();
                    } else {
                        
                        // override some fields
                        $data['zip_code'] = Postalcode::where('city', $data['zip_code'])->first()->id;

                        $individual = Individual::create($data);
                        $createdCount++;

                        $user = AccountService::getUserInstanceForIndividual($individual, [
                            'email'         => $data['email'],
                            'phone'         => $data['phone'],
                            'first_name'    => $data['first_name'],
                            'surname'       => $data['surname'],
                        ]);
    
                        if($user) {
                            $user->save();
                            $usersCount++;

                            if($hasValidEmail) {
                                $individualsToEmail[] = [
                                    'individual' => $individual,
                                    'user' => $user,
                                ];
                            }
                        } else {
                            $codeError = true;
                        }
                    }
                }
            }

            if($hasValidationErrors) {
                DB::rollBack();
                $responseMessage = 'Validation not passed.';
                $responseData = $validationErrors;
            } elseif($codeError) {
                $responseMessage = 'Error has occured.';
            } else {
                // create
                Timeline::create([
                    'title' => $createdCount . ' Individual created; ' . $updatedCount . ' updated by ' . auth()->user()->name,
                    'user_id' => auth()->id(),
                    'tax_office_id' => $user->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);

                DB::commit();

                dispatch((new \App\Jobs\SendEmailsToNewIndividuals($individualsToEmail))->delay(now()->addSeconds(5))); 

                $responseMessage = $createdCount . ' Individual Taxpayers created; ' . $updatedCount . ' updated.';
                if($usersCount > 0) {
                    $responseMessage .= ' ' . $usersCount . ' New User accounts created. ' . count($individualsToEmail) . ' Emails supplied.';
                }
                $status = true;
            }
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e); 
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Upload Individuals'));

        return response()->json($res);
    }

    /**
     * get collection of individual taxpayers data
     */
    public function index(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = 'No individuals found.';

        $user = User::find(auth()->id());

        if($user->actingForIndividual()) {
            $request->merge([
                'id' => $user->individual->id,
            ]);
        } elseif(!$user->hasRole('revenue_super_admin')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id
            ]);
        }

        $request->validate([
            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'taxpayer_name' => 'nullable|string|min:3|max:255',
        ]);

        // for filtering queries
        $colEquals = $request->validate([
            'id' => 'nullable|integer|min:1',
            'gender' => 'nullable|string|max:255',
            'marital_status' => 'nullable|string|max:255',
            "tax_office_id" => 'nullable|integer',
            "has_valid_email" => 'nullable|integer',
            'created_by_app_id' => 'nullable|integer|min:0',
            'active_status' => 'nullable|string',
        ]);

        $colLike = $request->validate([
            'title' => 'nullable|string|max:255',
            'first_name' => 'nullable|string|max:255',
            'surname' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255|unique:individuals,email',
            'bvn' => 'nullable|numeric|digits:11|unique:individuals,bvn', // used to find existing taxpayer
            'tin' => 'nullable|string|min:10|max:13',
            'phone' => ['nullable', new PhoneNumber],
            'nationality' => 'nullable|string|max:255',
            'occupation' => 'nullable|string|max:255',
            'home_address' => 'nullable|string',
            'zip_code' => 'nullable|string',
            "taxpayer_id" => ['nullable',"string","max:225"]
        ]);

        try {

            $query = [];

            foreach($colEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($colLike as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['individuals.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

            // date filter
            $dateQuery = [];

            if($request->date_start && $request->date_end) {
                $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);   
                $dateStart = $dateStart->copy()->startOfDay();
                $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end); 
                $dateEnd = $dateEnd->copy()->endOfDay();

                $dateQuery = [
                    ['individuals.created_at', '>=', $dateStart],
                    ['individuals.created_at', '<=', $dateEnd],
                ];
            }

            $taxpayerNameSearch = str_replace(' ', '', $request->taxpayer_name);
            $data = DB::table('individuals')
                ->leftJoin('users', 'users.individual_id', 'individuals.id')
                ->leftJoin('employees', 'employees.taxpayer_id', 'individuals.taxpayer_id')
                ->leftJoin('tax_offices', 'tax_offices.id', 'individuals.tax_office_id')
                ->leftJoin('d_incomes', 'd_incomes.individual_id', 'individuals.id')
                ->leftJoin('d_deductions', 'd_deductions.individual_id', 'individuals.id')

                // START greatest-n-per-group problem
                ->leftJoin('d_a_schedules as da1','individuals.id','=','da1.individual_id')
                ->leftJoin('d_a_schedules as da2', function($join) {
                    $join->on('individuals.id', '=', 'da2.individual_id')
                    ->where(function ($query) {
                        $query->whereColumn('da1.created_at','<','da2.created_at')
                        ->orWhereColumn('da1.created_at','=','da2.created_at')
                        ->whereColumn('da1.id','<','da2.id');
                    });
                })
                ->whereNull('da2.id')
                // END greatest-n-per-group

                ->leftJoin('d_reliefs', 'd_reliefs.individual_id', 'individuals.id')
                ->where($query)
                ->where($dateQuery);

            // search in multiple columns
            if ($request->taxpayer_name) {
                $data->where('individuals.first_name', 'LIKE', $taxpayerNameSearch . "%")
                        ->orWhere('individuals.surname', 'LIKE', $taxpayerNameSearch . "%")
                        ->orWhere(function($q) use ($taxpayerNameSearch) {
                            // use binding for raw queries
                            $q->orWhereRaw("? LIKE CONCAT(individuals.first_name, '%') OR ? LIKE CONCAT(individuals.surname, '%')")
                            ->setBindings([
                                $taxpayerNameSearch,
                                $taxpayerNameSearch
                            ]);
                        });
            }

            $data->select(
                    'individuals.*', 
                    'employees.id as employee_id', 
                     DB::raw('(CASE
                        WHEN employees.id >= "0" THEN "1"
                        ELSE "0"
                        END) AS is_company_employee'),
                    'users.id as user_id', 
                    'tax_offices.name as tax_office_name',
                    'd_incomes.id as incomes_id',
                    'd_deductions.id as deductions_id',
                    'd_reliefs.id as reliefs_id',

                    'da1.created_at as last_schedule_date',
                    'da1.assessment_type'
                )
                ->groupBy('individuals.id')
                ->latest();

            if($request->per_page) {
                $data = $data->paginate((int)$request->per_page);
                $responseData = $data;
            } else {
                $data = $data->get();
                $responseData = [];
                $responseData['data'] = $data;
            }

            if ($data && $data->count() > 0) {
                $responseMessage = 'Query ok';
            } else {
                $responseMessage = 'No individuals found for this query.';
            }
            
            $status = true;

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Individuals'));

        return response()->json($res);
    }

    public function show(Request $request, $id) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if ($user->role->reference_id === 8) {
            $id =  $user->individual_id;
        }

        $individual = Individual::find($id);

        if(!$individual) {
            $responseMessage = 'Taxpayer not found.';
        } else {
            if((!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) && $individual->tax_office_id != $user->tax_office_id) {
                $responseMessage = 'The taxpayer tax office is different from yours.';
            } else {
                $status = true;
                $responseMessage = 'Found';
                $responseData = $individual;
            }
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Individual'));

        return response()->json($res);
    }

    public function update(Request $request) {
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        if ($user->role->reference_id === 8) {
            $request->merge([
                'individual_id' => $user->individual_id,
            ]);
        }

        $request->validate([
            'individual_id' => 'required|integer|exists:individuals,id',
        ]);

        $individual = Individual::find($request->individual_id);
        $validEmailStatus = $individual->has_valid_email;
        $individualUser = User::where(['individual_id'=>$individual->id])->first();
        $emailRule=[];
         // update has_valid_email field if email is supplied
         if(!$individual->has_valid_email && $request->email) {
            $individual->has_valid_email = true;
           $emailRule = [
               'email'=>"required|unique:individuals,email,$individual->id|unique:users,email,$individualUser->id"
            ];
        }

        $individualRules = [
            'individual_id' => 'required|integer|exists:individuals,id',
            'title' => 'nullable|string|max:255',
            'first_name' => 'nullable|string|max:255',
            'surname' => 'nullable|string|max:255',
            'phone' =>  ['nullable', new PhoneNumber],
            'gender' => 'nullable|string|max:255',
            'nationality' => 'nullable|string|alpha_spaces|max:255',
            'date_of_birth' => 'nullable|date_format:Y-m-d|before_or_equal:now',            
            'marital_status' => 'nullable|string|max:255',
            'occupation' => 'nullable|string|max:255',
            'home_address' => 'nullable|string',
            'zip_code' => 'nullable|string',
            'lga_code' => 'nullable|string|exists:states,lga_code',
            'bvn' => 'nullable|numeric|digits:11|unique:individuals,bvn,' . $individual->id, 
            'tin' => 'nullable|string|min:10|max:13|unique:individuals,tin,' . $individual->id, 
            'nin' => 'nullable|numeric|digits:11|unique:individuals,nin,' . $individual->id, 
        ];
        
        $individualData = $request->validate(array_merge($individualRules,$emailRule));

        if($user->actingForRevenue()) {

            $individualRules = array_merge($individualRules, [
                'email' => 'nullable|email|max:255|unique:individuals,email,' . $individual->id,
                'phone' => 'nullable|unique:individuals,phone,' . $individual->id,
                "tax_office_id" => 'nullable|integer|exists:tax_offices,id',
            ]);

            $messages = array(
                'phone.unique' => 'The phone number has already been taken.',
            );

            $individualData = Validator::make($request->all(), $individualRules, $messages)->validate();
//            $individualData = $request->validate($individualRules);
        }

        DB::beginTransaction();

        try {

            if(!$individual) {
                $responseMessage = 'Taxpayer not found.';
            } 
            else {

                if($individual->tax_office_id != $user->tax_office_id) {
                    $responseMessage = 'The taxpayer tax office is different from yours.';
                } else {

                    if($individual->tin){
                        $individualData['tin'] = $individual->tin;
                    }
                    if($individual->nin){
                        $individualData['nin'] = $individual->nin;
                    }
                    if($individual->bvn){
                        $individualData['bvn'] = $individual->bvn;
                    }
                    if($individual->cac_number) {
                        $individualData['cac_number'] = $individual->cac_number;
                    }
                    if($individual->email) {
                        $individualData['email'] = $individual->email;
                    }
                   $token =  bin2hex(random_bytes(60));
                    $userDateForUpdate = [
                        'tax_office_id' => $individual->tax_office_id,
                        "email" => $individualData['email'],
                        'activation_token' => $token
                    ];
                    // return $userDateForUpdate;
                   
                    $individual->update($individualData);

                    // @TODO change the users's tax offices only when tax office is changed
                    User::where('individual_id', $individual->id)->update($userDateForUpdate);
                    // 'tax_office_id' => $individual->tax_office_id
                    $name = $individualData['first_name']. " ". $individualData['surname'];
                    if(!$validEmailStatus || $validEmailStatus==false){//only send this activation email notification to those users that did not have valid email provided for them
                        EmailUtils::sendEmail(
                            config('mail.from.address'),
                            $individualData['email'],
                            'account_confirmation',
                            [
                                'name' => $name,
                                'link_login' => url('api/auth/signup/activate/' .$token),
                                'link_notification_options' =>  url(config('const.appHomeUrl')),
                                'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                                'image_1' => 'images/email/logo.jpg',
                                'image_2' => 'images/email/banner.jpg',
                                'image_3' => 'images/email/login.png'
                            ]
                        );

                    }

                    $status = true;
                    $responseMessage = 'Updated.';
                    $responseData = $individual;
                }
            }

            DB::commit();

        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Individual'));

        return response()->json($res);
    }

    public function payeTaxAmount(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'individual_id' => 'nullable|required_without:taxpayer_id|integer|exists:individuals,id',
            'taxpayer_id' => 'nullable|required_without:individual_id|string|exists:individuals,taxpayer_id',
            'tax_year' => 'nullable|date_format:Y',
        ]);

        if($request->taxpayer_id) {
            $individual = Individual::where('taxpayer_id', $request->taxpayer_id)->first();
        } else {
            $individual = Individual::find($request->individual_id);
        }
        $this->authorize('view', $individual);

        $dateStart = null;
        $dateEnd = null;

        try {
            if ($request->tax_year) {
                $dateStart = Carbon::createFromFormat('Y', $request->tax_year)->startOfYear();
                $dateEnd = Carbon::createFromFormat('Y', $request->tax_year)->endOfYear();
            } else {
                $dateStart = Carbon::now()->startOfYear();
                $dateEnd = Carbon::now()->endOfYear();
            }
            
            $responseData = AssessmentUtils::getIndividualPayeTax($individual, $dateStart, $dateEnd);
            $status = true;
            $responseMessage = 'Paye tax amount retrieved.';
            
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Individual'));

        return response()->json($res);
    }

}

<?php

namespace App\Http\Controllers;

use App\Imports\CorporateImport;
use App\Models\CompanyType;
use App\Models\Corporate;
use App\Models\Business;
use App\Models\EconomicActivity;
use App\Models\IndustrySector;
use App\Models\Role;
use App\Models\TaxOffice;
use App\Models\Timeline;
use App\Rules\PhoneNumber;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\Services\AccountService;
use App\Services\TimelineService;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use DateTime;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

/**
 * 
 * Handles CRUD operations for Corporate related actions
 */
class CorporateController extends Controller
{
    /**
     * get collection of corporates
     */
    public function index(Request $request)
    {
        
        $corporate = null;
        if($request->corporate_id) {
            $corporate = Corporate::find($request->corporate_id);
            $this->authorize('view', $corporate);
        }

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = 'No corporates found.';

        $user = User::find(auth()->id());

        if(!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id
            ]);
        }

        $request->validate([
            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
        ]);

        // for filtering queries
        $colEquals = $request->validate([
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'has_valid_email' => 'nullable|boolean',
            'created_by_app_id' => "nullable|integer|min:1|max:2",
            'active_status' => 'nullable|string',
        ]);

        $colLike = $request->validate([
            'cac_number' => 'nullable|string',
            'tin' => 'nullable|numeric|digits:10',
            'email' => 'nullable|email',

            'company_name' => 'nullable|string|max:255',

            'phone' => ['nullable', new PhoneNumber],
            'phone_2' => ['nullable', new PhoneNumber],
            'status' => 'nullable|boolean',
            'email_2' => 'nullable|email|max:255',
            'contact_address' => 'nullable|string|max:255',
            "taxpayer_id" => ['nullable',"string","max:225"],
            'parent_taxpayer_id' => 'nullable|string',
        ]);

        try {

            $query = [];

            foreach($colEquals as $safeTableCol => $userInput) {

                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    [$safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($colLike as $safeTableCol => $userInput) {

                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    [$safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

             // date filter
             $monthQuery = [];
             if($request->date_start && $request->date_end) {
                 $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);   
                 $dateStart = $dateStart->copy()->startOfDay();
                 $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end); 
                 $dateEnd = $dateEnd->copy()->endOfDay();

                 $monthQuery = [
                     ['created_at', '>=', $dateStart],
                     ['created_at', '<=', $dateEnd],
                 ];
             }


            $data = Corporate::where($query)
                ->where($monthQuery)
                ->with('taxOffice:id,name')
                ->with('industrySector:id,name as industry_sector')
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
                $responseMessage = 'Corporates found for this query';
            } else {
                $responseMessage = 'No corporates found for this query.';
            }

            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Corporates'));

        return response()->json($res);
    }

    /**
     * get corporates belonging to a corporate
     */
    public function childCorporates(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = 'No corporates found.';

        $user = User::find(auth()->id());

        if($user->actingForRevenue() && (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman'))) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id
            ]);
        } elseif($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',

            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
        ]);

        // for filtering queries
        $colEquals = $request->validate([
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
        ]);

        $colLike = $request->validate([
            'cac_number' => 'nullable|string',
            'tin' => 'nullable|numeric|digits:10',
            'email' => 'nullable|email',

            'company_name' => 'nullable|string|max:255',

            'phone' => ['nullable', new PhoneNumber],
            'phone_2' => ['nullable', new PhoneNumber],
            'status' => 'nullable|boolean',
            'email_2' => 'nullable|email|max:255',
            'contact_address' => 'nullable|string|max:255',
        ]);

        try {

            $corporate = Corporate::find($request->corporate_id);
            $query = [
                ['corporates.parent_taxpayer_id', '=', $corporate->taxpayer_id],
            ];

            foreach($colEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($colLike as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $query = array_merge($query, [
                    ['corporates.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

             // date filter
             $monthQuery = [];
             if($request->date_start && $request->date_end) {
                 $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);   
                 $dateStart = $dateStart->copy()->startOfDay();
                 $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end); 
                 $dateEnd = $dateEnd->copy()->endOfDay();

                 $monthQuery = [
                     ['created_at', '>=', $dateStart],
                     ['created_at', '<=', $dateEnd],
                 ];
            }

            $data = DB::table('corporates')
                ->leftJoin('industry_sectors', 'corporates.industry_sector_id', '=', 'industry_sectors.id')
                ->leftJoin('employees', 'employees.corporate_id', '=', 'corporates.id')
                ->where($query)
                ->where($monthQuery)
                ->select(
                    'corporates.id',
                    'corporates.company_name',
                    'corporates.taxpayer_id',
                    'industry_sectors.name as industry_sector',
                    DB::raw('count(employees.id) as employees_count'),
                    'corporates.created_at',
                )
                ->orderBy('corporates.created_at', 'desc');
                
            if ($data && $data->count() > 0) {
                if($request->per_page) {
                    $data = $data->paginate((int)$request->per_page);
                    $responseData = $data;
                } else {
                    $data = $data->get();
                    $responseData = [];
                    $responseData['data'] = $data;
                }
                $responseMessage = 'Query ok';
            } else {
                $responseData = [];
                $responseMessage = 'No corporates found for this query.';
            }

            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Corporates'));

        return response()->json($res);
    }

    /**
     * 
     * get the resource matching the id in the request
     * 
     * */
    public function show(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
            ]);
        }

        if ($user->actingForRevenue()) {
            $request->merge([
                'corporate_id' => $id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        // get corporate 
        $corporate = Corporate::where('id', $request->corporate_id)->with('taxOffice:id,name')->first();
        $this->authorize('view', $corporate);

        $responseData = $corporate;
        $responseMessage = 'ok.';
        $status = true;

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Corporate Home'));

        return response()->json($res);
    }

    /**
     * 
     * get data for corporate homepage
     * */
    public function home(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
            ]);
        }

        if ($user->actingForRevenue()) {
            $request->merge([
                'corporate_id' => $id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        // get corporate 
        $corporate = Corporate::find($request->corporate_id);
        $this->authorize('view', $corporate);

        try {

            // get total assessment due
            $responseData['assessmentDue'] = DB::table("monthly_assessments")
                ->where('corporate_id', $corporate->id)
                ->sum('monthly_tax_due'); // 12per years * 100 years = 1200 rows

            // get total settlement done
            $responseData['settlementDone'] = DB::table("monthly_assessments")
                ->where([
                    'corporate_id' => $corporate->id,
                    'payment_status' => 1,
                ])
                ->sum('monthly_tax_due');

            // get the settlement NOT done
            $responseData['settlementNotDone'] = $responseData['assessmentDue'] - $responseData['settlementDone'];

            // get employee count
            $responseData['employeeCount'] = $corporate->employees->count();

            $responseData['user'] = $user;

            $responseMessage = 'ok.';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Corporate Home'));

        return response()->json($res);
    }

    /**
     * Create corporate and user
     */
    public function store(Request $request)
    {
        $this->authorize('create', Corporate::class);

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $signUpUtils = new AccountService();

        $role = Role::where('name', 'corporate_manager')->first();

        if (!$role) {
            $responseMessage = 'User role to assign not found.';
        } else {

            // When admin is creating a corporate, the corporate must belong to the same tax office as the creator
            if(Auth::check()) {
                $user = User::find(auth()->id());
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]); 
            }

            $res = $signUpUtils->createUserAndCorporate($request, $role->id); 
 
            if(!isset($res)) {
                $responseMessage = "Something went wrong.";
                $status = false;
            } elseif(array_key_exists('failure', $res) && $res['failure']) {
                $responseMessage = $res['message'];
                $error = $res['error'];
                $status = false;
            } else {

                $responseData = $res['data'];

                if (array_key_exists('mailFailure', $res) && $res['mailFailure']) {
                    $responseMessage = 'Account created. ' . $res['message'];
                } else {
                    if(array_key_exists('data', $res)) {
                        $status = true;
                        $responseMessage = 'Corporate created successfully.';
                    } else {
                        $responseMessage = "Something went wrong.";
                        $status = false;
                    }
                }
            }
        }
        TimelineService::createTimeLineActivities("Create User and Corporate");
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Sign Up'));

        return response()->json($res); 
    }

    /**
     * 
     * update corporate
     */
    public function update(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // validate corporate id to edit
        $request->validate([
            // something to use and find corporate
            // use tin or rin instead?
            'id' => 'required|integer|exists:corporates,id',
        ]);

        // get corporate early so we can use it for other validations below
        $corporate = Corporate::find($request->id);
        if (!$corporate) {
            $responseMessage = 'No such corporate';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Corporate'));

            return response()->json($res);
        }

        $this->authorize('update', $corporate);

        // validate input
        $validatedInput = [
            'company_name' => 'nullable|string|max:255',
            'corporate_logo' => 'nullable|string',

            'phone' => ['required', 'required_without_all:cac_number,tin', new PhoneNumber],
            'phone_2' => ['nullable', new PhoneNumber],
            'status' => 'nullable|boolean',
            'has_valid_email' => 'nullable|boolean',
            'email_2' => 'nullable|email|max:255',
            'contact_address' => 'nullable|string|max:255',

            'industry_sector_id'    => 'nullable|integer|exists:industry_sectors,id',
            'company_type_id'       => 'nullable|integer|exists:company_types,id',
            // 'economic_activity_id'  => 'nullable|integer|exists:economic_activities,id',
            'parent_taxpayer_id'    => 'nullable|string|exists:corporates,taxpayer_id',
            'lga_code' => 'nullable|string|exists:states,lga_code',
        ];

        $validateCustomRules = [
            'cac_number' => 'nullable|required_without_all:tin,phone|string|max:255',
            'tin' => 'nullable|required_without_all:cac_number,phone|string|min:10|max:13',
            ];
        
        $messages = [
            'cac_number.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
            'tin.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
            'phone.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
            'tin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
        ];

        Validator::make($request->all(), $validateCustomRules, $messages)->validate();
        $validatedData = Validator::make($request->all(), $validatedInput, $messages)->validate();
        $user = User::find(auth()->id());

        if ($user->actingForRevenue()) {
            $validatePhone = [
                'phone' => 'required|unique:corporates,phone,' . $corporate->id,
            ];
            
            $validatePhoneArr = Validator::make(
                    $request->all(),
                    $validatePhone,
                    [
                        'phone.unique' => "The phone number has already been taken.",
                    ]
            )->validate();
            
            $validatedData = array_merge($validatedData, $validatePhoneArr, $request->validate([
                'cac_number' => 'nullable|string|max:255|unique:corporates,cac_number,' . $corporate->id,
                'tin' => 'nullable|string|min:10|max:13|unique:corporates,tin,' . $corporate->id,
                'email' => 'nullable|email|unique:corporates,email,' . $corporate->id,
                'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            ]));
            
        }

        try {

            // validate cac number. just to return error message with the cac is in uppercase!
            if ($request->cac_number && $user->actingForRevenue()) {
                $cacError = false;

                if (!is_string($request->cac_number)) {
                    $responseMessage = 'CAC number must be a string';
                    $cacError = true;
                } else {
                    // search the cac number
                    $cacNumberCount = Corporate::where([
                        ['cac_number', '=', $request->cac_number],
                        ['id', '!=', $corporate->id],
                    ])->count();

                    if ($cacNumberCount > 0) {
                        $responseMessage = 'CAC number already taken';
                        $cacError = true;
                    }
                }

                if ($cacError) {
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Corporate'));

                    return response()->json($res);
                } else {
                    $validatedData['cac_number'] = $request->cac_number;
                }
            }

            // Make sure fields like email, tin number, jtb-tin, cac, are not changed if they already exists
            if($corporate->tin){
                $validatedData['tin'] = $corporate->tin;
            }
            if($corporate->nin){
                $validatedData['nin'] = $corporate->nin;
            }
            if($corporate->email){
                $validatedData['email'] = $corporate->email;
            }
            if($corporate->cac_number) {
                $validatedData['cac_number'] = $corporate->cac_number;
            }
            $corporate->update($validatedData);

            User::where('corporate_id', $corporate->id)->update([
                'tax_office_id' => $corporate->tax_office_id
            ]);

            $responseData = $corporate->fresh();
            $responseMessage = 'Corporate updated.';
            $status = true;

            if ($request->status || $request->status === 0 || $request->status == false) {
                // update employee staus

                $affected = DB::table('employees')
                    ->where('corporate_id', $corporate->id)
                    ->update(['status' => $request->status]);

                if ($affected > 0) $responseMessage .= ' ' . $affected . ' employee statuses also updated.';
            }
            TimelineService::createTimeLineActivities("Update Corporate");
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Corporate'));

        return response()->json($res);
    }

    /**
     * 
     * bulk upload corporates
     */
    public function import(Request $request) 
    {
        $user = User::find(auth()->id());

        $rules = [
            'corporates' => 'required|mimetypes:xlsx,xls,csv,txt,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet|max:1024',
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
        
            $fileToImport = $request->file('corporates');
           
            // manually insert
            $rows = Excel::toArray(new CorporateImport(), $fileToImport);

            $updatedCount = 0;
            $createdCount = 0;
            $usersCount = 0;
            $rowCount = 0;
            $validationErrors = [];
            $codeError = false;
            $hasValidationErrors = false;

            $corporatesToEmail = [];

            $corporateRules = [
                'cac_number' => 'nullable|required_without_all:tin,phone|string|size:8|unique:corporates,cac_number',
                'tin' => 'nullable|required_without_all:cac_number,phone|string|min:10|max:13|unique:corporates,tin',
                'email' => 'nullable|email|unique:corporates,email',
                'phone' => ['required','required_without_all:cac_number,tin','unique:corporates,phone', new PhoneNumber],
                'contact_address' => 'required|string|max:255',

                'company_name' => 'required|string|max:255',  
                'phone_2' => ['nullable', new PhoneNumber],
                'email_2' => 'nullable|email|unique:corporates,email_2',

                'tax_office_id' => 'required|numeric|exists:tax_offices,id',
                'industry_sector_name' => 'required|string|exists:industry_sectors,name', 
                'company_type_name'       => 'required|string|exists:company_types,name',
                // 'economic_activity_name'  => 'nullable|string|exists:economic_activities,name',

                'created_by_app_id' => 'required|numeric|exists:applications,id',
                
                // optionals
                'parent_taxpayer_id' => 'nullable|string|exists:corporates,taxpayer_id',
                'taxpayer_id' => 'nullable|string|size:11|exists:corporates,taxpayer_id',

                'lga_code' => 'required|string|exists:states,lga_code',
            ];

            $userRules = [
                'email' => 'required|email|unique:users,email',
            ];

            foreach ($rows[0] as $row) {
                $hasValidEmail = true;
                $rowCount++;
                
                /**
                 * Below code is commented as previously CAC number was mandatory but now TIN and CAC number are optional
                 */
                // skip empty row
               if(!isset($row[0]) && !isset($row[1])) {
                   continue;
               }

                $data = [
                    'cac_number'                => isset($row[0]) ? trim($row[0]) : null,
                    'tin'                       => isset($row[1]) ? trim($row[1]) : null,
                    'email'                     => isset($row[2]) ? trim($row[2]) : null,
                    'phone'                     => isset($row[3]) ? trim($row[3]) : null,
                    'contact_address'           => isset($row[4]) ? trim($row[4]) : null,
                    'company_name'              => isset($row[5]) ? trim($row[5]) : null,

                    'phone_2'                   => isset($row[6]) ? trim($row[6]) : null,
                    'email_2'                   => isset($row[7]) ? trim($row[7]) : null,
                    'tax_office_id'             => $user->tax_office_id,

                    // 'industry_sector_id'         => isset($row[8]) ? trim($row[8]) : null,
                    'industry_sector_name'      => isset($row[8]) ? trim($row[8]) : null,
                    'lga_code'                  => isset($row[9]) ? trim($row[9]) : null,

                    'created_by_app_id'         => $user->application_id,

                    // optionals
                    'parent_taxpayer_id'        => isset($row[10]) ? trim($row[10]) : null,
                    'company_type_name'         => isset($row[11]) ? trim($row[11]) : null,
                    // 'economic_activity_name'    => isset($row[12]) ? trim($row[12]) : null,



                    'taxpayer_id'               => isset($row[13]) ? trim($row[13]) : null,

                ];

                if(!trim($row[2])) {
                    $hasValidEmail = false;
                    $row[2] = TokenGenerator::randStr(6) . trim($row[0]) . '@' . 'example' . TokenGenerator::randInt(6) . '.com';
                }

                // Get the corporate
                $corporate = null;
                $corporateQuery = [];
                
                if($data['taxpayer_id']) {
                    $corporateQuery[] = ['taxpayer_id', '=', $data['taxpayer_id']];
                } elseif($data['cac_number']) {
                    $corporateQuery[] = ['cac_number', '=', $data['cac_number']];
                }  elseif($data['tin']) {
                    $corporateQuery[] = ['tin', '=', $data['tin']];
                }elseif($data['phone']) {
                    $corporateQuery[] = ['phone', '=', $data['phone']];
                } elseif($data['email']) {
                    $corporateQuery[] = ['email', '=', $data['email']];
                }

                $corporate = Corporate::where($corporateQuery)->first();

                // if employee exists, make taxpayer id
                if($corporate && $corporate->tax_office_id != $user->tax_office_id) {
                    $hasValidationErrors = true;
                    $validationErrors['row_' . $rowCount] = [
                        'This taxpayer exists but does not belong to your tax office.'
                    ];
                }
                elseif($corporate) {  
                    
                    // taxpayer id
                    if(!$data['taxpayer_id'] || trim($data['taxpayer_id']) == '') {
                        unset($data['taxpayer_id']);
                     }

                    $corporateRules = array_merge($corporateRules, [
                        'cac_number' => 'nullable|required_without_all:tin,phone|string|size:8|unique:corporates,cac_number,' . $corporate->id,
                        'tin' => 'nullable|required_without_all:cac_number,phone|string|min:10|max:13|unique:corporates,tin,' . $corporate->id,
                        'email' => 'required|email|unique:corporates,email,' . $corporate->id,
                        'email_2' => 'nullable|email|unique:corporates,email_2,' . $corporate->id,
                        'phone' => 'required|numeric|digits:11|unique:corporates,phone,' . $corporate->id,
                    ]);                       
                    
                    $validator = Validator::make(
                        $data,
                        $corporateRules,
                            [
                                'cac_number.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
                                'tin.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
                                'phone.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
                                'tin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
                                'phone.unique' => 'The phone number has already been taken.',
                            ]
                    );

                    if($validator->fails()) {
                        $hasValidationErrors = true;
                        $validationErrors['row_' . $rowCount] = array_unique($validator->errors()->all());
                    } else {
                        // update

                        $industrySector = IndustrySector::where('name', $data['industry_sector_name'])->first();
                        $data['industry_sector_id'] = $industrySector->id;
                        
                        if($data['company_type_name']) {
                            $companyType = CompanyType::where('name', $data['company_type_name'])->first();
                            $data['company_type_id'] = $companyType->id;
                        }
                        
                        // if($data['economic_activity_name']) {
                        //     $economicActivity = EconomicActivity::where('name', $data['economic_activity_name'])->first();
                        //     $data['economic_activity_id'] = $economicActivity->id;
                        // }

                        $corporate->update($data);
                        $updatedCount++;
                    }

                } else { 

                    $taxpayerId = $data['taxpayer_id'];
                    if(!isset($taxpayerId) || trim($taxpayerId) === '') {
                        $taxpayerId = TokenGenerator::makeTaxpayerId(true);
                        $corporateRules = array_merge($corporateRules, [
                            'taxpayer_id' => 'nullable|string',
                        ]);
                    }

                    $data = array_merge($data, [
                        'taxpayer_id' => $taxpayerId,
                    ]);

                    $validator = Validator::make(
                        $data,
                        $corporateRules,
                        [
                            'email.unique' => 'Taxpayer with that :attribute already exist.',
                            'cac_number.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
                            'tin.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
                            'phone.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
                            'tin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
                            'phone.unique' => 'The phone number has already been taken.',
                        ]
                    );
                
                    $validatorUser = Validator::make(
                        $data,
                        $userRules,
                        [
                            'email.unique' => 'User with that :attribute already exist.'
                        ]
                    );

                    if($validator->fails()) {
                        $hasValidationErrors = true;
                        $validationErrors['row_' . $rowCount] = array_unique($validator->errors()->all());
                    } else if($validatorUser->fails()) {
                        $hasValidationErrors = true;
                        $validationErrors['row_' . $rowCount] = $validatorUser->errors()->all();
                    } else {

                        //create

                        $industrySector = IndustrySector::where('name', $data['industry_sector_name'])->first();
                        $data['industry_sector_id'] = $industrySector->id;

                        if($data['company_type_name']) {
                            $companyType = CompanyType::where('name', $data['company_type_name'])->first();
                            $data['company_type_id'] = $companyType->id;
                        }
                        
                        // if($data['economic_activity_name']) {
                        //     $economicActivity = EconomicActivity::where('name', $data['economic_activity_name'])->first();
                        //     $data['economic_activity_id'] = $economicActivity->id;
                        // }
                        
                        $corporate = Corporate::create($data);
                        $createdCount++;

                        $user = AccountService::getUserInstanceForCorporate($corporate, [
                            'email'         => $data['email'],
                            'phone'         => $data['phone'],
                            'name'          => $data['company_name'],
                        ]);

                        if($user) {
                            $user->save();
                            $usersCount++;

                            if($hasValidEmail) {
                                $corporatesToEmail[] = [
                                    'corporate' => $corporate,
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
                    'title' => $createdCount . ' Corporate created; ' . $updatedCount . ' updated by' . auth()->user()->name,
                    'user_id' => auth()->id(),
                    'tax_office_id' => $user->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);

                DB::commit();

                // email the new corporates that supplied email address
                dispatch((new \App\Jobs\SendEmailsToNewCorporates($corporatesToEmail))->delay(now()->addSeconds(5))); 

                $responseMessage = $createdCount . ' Corporates created; ' . $updatedCount . ' updated.';
                if($usersCount > 0) {
                    $responseMessage .= ' ' . $usersCount . ' New User accounts created. ' . count($corporatesToEmail) . ' Emails supplied.';
                }
                $status = true;
            }
        } catch(AuthorizationException $e) {
            DB::rollBack();
            $responseMessage = "You don't have the right permissions to edit Corporates";
        }
        catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e); 
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Upload Corporates'));

        return response()->json($res);
    }

    /**
     * 
     * update corporate
     */
    public function editors(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if($user->actingForCorporate() && $user->corporate_id) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
            ]);

            $request->validate([
                'corporate_id' => 'required|integer|exists:corporates,id',
            ]);
            
        } elseif($user->actingForRevenue() && $user->tax_office_id) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);

            $request->validate([
                'tax_office_id' => 'required|integer|exists:tax_offices,id',
            ]);
        }
        
        try {

            if($user->actingForRevenue()) {
                $editors = User::where([
                    'role_id' => 6,
                    'tax_office_id' => $request->tax_office_id
                ])->count(); // editor role is 6
            } elseif($user->actingForCorporate()) {
                $editors = User::where([
                    'role_id' => 6,
                    'corporate_id' => $request->corporate_id,
                ])->count(); // editor role is 6
            }
            
            if($editors > 0) {
                $responseMessage = 'Editor found.';
                $status = true;
            } else {
                $responseMessage = 'No editor in your organization.'; 
            }

            $responseData = [
                'has_editors' => $editors > 0,
                'editors_count' => $editors,
            ];

        }  catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Check if has editor'));
        
        return response()->json($res);
    }

    public function getRecentCorporates(Request $request)
    {

        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $response = Corporate::latest()->limit(5)->get();

            if ($response->count() > 0) {
                $responseMessage = "ok";
            } else {
                $responseMessage = "No record found";
            }
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'An error occurred';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Recent Corporates'));

        return response()->json($res);
    }

    /**
     * 
     * @param Request $request
     * @return type
     */
    public function businessList(Request $request)
    {
        
        $business = null;
        if($request->corporate_id) {
            $business = Corporate::find($request->corporate_id);
            $this->authorize('view', $business);
        }

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = 'No corporates found.';

        $user = User::find(auth()->id());

        if(!$user->hasRole('revenue_super_admin')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id
            ]);
        }

        $request->validate([
            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
        ]);

        // for filtering queries
        $colEquals = $request->validate([
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'has_valid_email' => 'nullable|boolean',
            'created_by_app_id' => "nullable|integer|min:1|max:2",
        ]);

        $colLike = $request->validate([
            'cac_number' => 'nullable|string',
            'tin' => 'nullable|numeric|digits:10',
            'email' => 'nullable|email',

            'company_name' => 'nullable|string|max:255',

            'phone' => ['nullable', new PhoneNumber],
            'phone_2' => ['nullable', new PhoneNumber],
            'status' => 'nullable|boolean',
            'email_2' => 'nullable|email|max:255',
            'contact_address' => 'nullable|string|max:255',

            'parent_taxpayer_id' => 'nullable|string',
        ]);

        try {

            $query = [];

            foreach($colEquals as $safeTableCol => $userInput) {

                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['businesses.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($colLike as $safeTableCol => $userInput) {

                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    ['businesses.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

             // date filter
             $monthQuery = [];
             if($request->date_start && $request->date_end) {
                 $dateStart = Carbon::createFromFormat('Y-m-d', $request->date_start);   
                 $dateStart = $dateStart->copy()->startOfDay();
                 $dateEnd = Carbon::createFromFormat('Y-m-d', $request->date_end); 
                 $dateEnd = $dateEnd->copy()->endOfDay();

                 $monthQuery = [
                     ['businesses.created_at', '>=', $dateStart],
                     ['businesses.created_at', '<=', $dateEnd],
                 ];
             }


            $data = Business::leftJoin('asset_taxpayer', 'asset_taxpayer.business_id', 'businesses.id')
                    ->leftJoin('corporates', 'corporates.id', 'asset_taxpayer.corporate_id')
                    ->leftJoin('employees', 'employees.business_id', 'asset_taxpayer.business_id')
                    ->where($query)
                    ->where($monthQuery)
//                    ->with('taxOffice:id,name')
                    ->select(
                            'businesses.id',
                            'businesses.business_id',
                            'businesses.business_name',
                            'businesses.business_address',
                            'corporates.id AS corporate_id',
                            'corporates.taxpayer_id',
                            'corporates.company_name',
                            DB::raw('count(employees.business_id) as employee_count'),
                            'businesses.created_at'
                            )
                            ->groupBy('asset_taxpayer.business_id')
                            ->orderBy('businesses.created_at', 'desc');
//                            ->latest();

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
                $responseMessage = 'No corporates found for this query.';
            }

            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Corporates'));

        return response()->json($res);
    }

}

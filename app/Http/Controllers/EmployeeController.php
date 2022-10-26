<?php
namespace App\Http\Controllers;
use App\Services\Generalhelpers;
use App\Http\Requests\EmployeeImportRequest;
use App\Http\Requests\GetEmployeeRequest;
use App\Http\Requests\StoreEmployeeRequest;
use App\Imports\EmployeeImport;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\ScheduleRecord;
use App\Models\Timeline;
use App\User;
use App\Models\Application;
use App\Models\AssetTaxpayer;
use App\Rules\PhoneNumber;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use App\Services\ScheduleUtils;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;
use App\Services\EmployeeService;
use Illuminate\Validation\ValidationException;
use App\Services\ValidationUtils;
use Exception;
use Illuminate\Validation\UnauthorizedException;

/**
 * 
 * Handles CRUD operations for Employee related actions
 */
class EmployeeController extends Controller
{
    /**
     * get resource collection
     * 
     */
    public function index(GetEmployeeRequest $request)
    {
        $employeeService = new EmployeeService($request);

        return $employeeService->getEmployees();
    }

    /**
     * 
     * get the resource matching the id in the request
     * 
     */
    public function show(Request $request, $id){
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $user = User::find(auth()->id());
        
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        }
        if ($user->actingForRevenue()) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }
        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        $corporate = Corporate::find($request->corporate_id);

        try {
            if (!$user->actingForCorporate() && !$user->actingForRevenue()) {
                $responseMessage = "You don't have the right permissions to query employee list.";
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = "The selected corporate does not belong to your tax office.";
            } else {

                // get the corporate id of the authenticated user
                // and find the employee of interest
                if ($corporate && $corporate->employees) {
                //$responseData = $corporate->employees->find($id);
                $responseData = DB::table('employees')
                        ->leftJoin('postalcodes', 'postalcodes.id', '=', 'employees.zip_code')
                        ->leftJoin('businesses','businesses.id','=','employees.business_id')
                        ->leftJoin('corporates','corporates.id','=','employees.corporate_id')
                        ->select('employees.*','postalcodes.postalcode',
                           'businesses.business_id','businesses.business_name','businesses.id as business_primary_id','businesses.business_address',
                           'corporates.company_name','corporates.taxpayer_id as corporate_taxpayer_id')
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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Employees'));
        return response()->json($res);
    }


    /**
     * 
     * create resource
     * 
     */
    public function store(StoreEmployeeRequest $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        
        $validatedData = $request->validated();
        
        if($user->actingForCorporate()){
            $request->merge(['corporate_id'=>$user->corporate_id]);
        }
        elseif($user->actingForRevenue()){
            $request->merge(['corporate_id'=>$request->corporate_id]);
        }else{
            $res = AppHttpUtils::responseStructure('you are not authorize', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create an Announcement'));
    
            return response()->json($res);
        }

        $corporate= Corporate::where(['id'=>$request->corporate_id])->first();

        if($corporate && $corporate->active_status== AssetTaxpayer::TAXPAYER_INACTIVE){
            $res = AppHttpUtils::responseStructure('This corporate is not active', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create an em'));
    
            return response()->json($res);
        }
       
    
        $validatedData['pension'] = $validatedData['pension'] ?? 0;
        $validatedData['cra'] = $validatedData['cra'] ?? 0;

        $employee = EmployeeService::employeeExistsInOurSystem($request);
        // validate taxpayer id and other uniqe cols if taxpayer id is in request
        if (!$employee) {
            $validatedData = array_merge($validatedData, [
                'taxpayer_id' => TokenGenerator::makeTaxpayerId(),
            ]);
        }else{
            $validatedData = array_merge($validatedData,['taxpayer_id'=>$employee->taxpayer_id]);
        }
        try { 

            $corporate = Corporate::find($request->corporate_id);
            $computedTaxValues = EmployeeService::computedTaxValues(
                $request->total_income, 
                $request->pension, 
                $request->nhis, 
                $request->nhf,
                $request->life_assurance);
                $userValidationMessage = EmployeeService::userCanCreateOrImportOrUpdateEmployee($user,$corporate,$request,'store');
           
            if($userValidationMessage){
                $responseMessage = $userValidationMessage;
            }
            
            elseif (!$computedTaxValues['status']) {
                $responseMessage = $computedTaxValues['message'];
            } else {
                // merge computed values to employee data
                $validatedData['gross_income'] = $computedTaxValues['data']['gross_income'];
                $validatedData['cra'] = $computedTaxValues['data']['cra'];
                    $isUserExistsMessage = EmployeeService::isUserExistsForSameBusinessAndCorporate($validatedData);
                    if($isUserExistsMessage){
                        $responseMessage = $isUserExistsMessage;
                    } else {
                        $employee = Employee::create($validatedData);
                        $responseData = $employee;
                        $responseMessage = 'resource created';
                    }
                $status = true;
            }
        } 
        catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Employee'));

        return response()->json($res);
    }
    public function store2(StoreEmployeeRequest $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        
        $validatedData = $request->validated();
        
        if($user->actingForCorporate()){
            $request->merge(['corporate_id'=>$user->corporate_id]);
        }
        elseif($user->actingForRevenue()){
            $request->merge(['corporate_id'=>$request->corporate_id]);
        }else{
            $res = AppHttpUtils::responseStructure('you are not authorize', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create an Announcement'));
    
            return response()->json($res);
        }

        $corporate= Corporate::where(['id'=>$request->corporate_id])->first();

        if($corporate && $corporate->active_status== AssetTaxpayer::TAXPAYER_INACTIVE){
            $res = AppHttpUtils::responseStructure('This corporate is not active', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create an em'));
    
            return response()->json($res);
        }
       
    
        $validatedData['pension'] = $validatedData['pension'] ?? 0;
        $validatedData['cra'] = $validatedData['cra'] ?? 0;

        $employee = null;

        // validate taxpayer id and other uniqe cols if taxpayer id is in request
        if ($request->taxpayer_id) {
            // employee must exist since taxpayer_id was validated above
            $employee = Employee::where('taxpayer_id', trim($request->taxpayer_id))->first();
            $request->validate([
                'taxpayer_id' => 'nullable|string|size:11|unique:employees,taxpayer_id,' . $employee->id,
                'tin' => 'nullable|numeric|digits:10|unique:employees,tin,' . $employee->id,
                'nin' => 'nullable|numeric|digits:11|unique:employees,tin,' . $employee->id,
                'bvn' => 'nullable|numeric|digits:11|unique:employees,bvn,' . $employee->id,
                'email' => 'nullable|email|unique:employees,email,' . $employee->id,
            ]);
        }
        else {
            // generate taxpayer id if not in request
            $validatedData = array_merge($validatedData, [
                'taxpayer_id' => TokenGenerator::makeTaxpayerId(),
            ]);
        }

        try { 

            $corporate = Corporate::find($request->corporate_id);
            $computedTaxValues = EmployeeService::computedTaxValues(
                $request->total_income, 
                $request->pension, 
                $request->nhis, 
                $request->nhf,
                $request->life_assurance);

            $userValidationMessage = EmployeeService::userCanCreateOrImportOrUpdateEmployee($user,$corporate,$request,'store');
           
            if($userValidationMessage){
                $responseMessage = $userValidationMessage;
            }
            
            elseif (!$computedTaxValues['status']) {
                $responseMessage = $computedTaxValues['message'];
            } else {
                // merge computed values to employee data
                $validatedData['gross_income'] = $computedTaxValues['data']['gross_income'];
                $validatedData['cra'] = $computedTaxValues['data']['cra'];

                if ($employee) {
                    $employee->update($validatedData);
                    $responseData = $employee->fresh();
                    $responseMessage = 'resource updated';
                } else {
                    $isUserExistsMessage = EmployeeService::isUserExistsForSameBusinessAndCorporate($validatedData);
                    if($isUserExistsMessage){
                        $responseMessage = $isUserExistsMessage;
                    } else {
                        $employee = Employee::create($validatedData);
                        $responseData = $employee;
                        $responseMessage = 'resource created';
                    }
                }
                $status = true;
            }
        } 
        catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Employee'));

        return response()->json($res);
    }

    /**
     * 
     * update resource
     */
    public function update(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
                // 'tax_office_id' => $user->tax_office_id,
            ]);
        }
    
        if ($user->actingForRevenue()) {
            $request->validate([
                'corporate_id' => 'required|integer|exists:corporates,id',
                // 'tax_office_id' => 'required|integer|exists:tax_offices,id',
            ]);
        }

        $request->validate([//for business_id and the employee id to be updated
            'id' => 'required|integer|exists:employees,id',
            // 'business_id'=> 'required|integer|exists:businesses,id',//since the business is not chnaging
        ]);
        
        
        $corporate = Corporate::find($request->corporate_id);

        if($corporate && $corporate->active_status== AssetTaxpayer::TAXPAYER_INACTIVE){
            $res = AppHttpUtils::responseStructure('This corporate is not active', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create an em'));
    
            return response()->json($res);
        }

        $employee = null;
        $checksFailed = false;
        $userValidationMessage = EmployeeService::userCanCreateOrImportOrUpdateEmployee($user,$corporate,$request,'update');

        if($userValidationMessage)
        {
            $checksFailed = true;
            $responseMessage = $userValidationMessage;
        } 
        
        // get employee
        if ($corporate && $corporate->employees) {
            $employee = $corporate->employees->find($request->id);
        }
    
        if ($checksFailed) {
            
            // do nothing. response information already set
        } elseif (!$employee) {
            $responseMessage = 'No such employee in your organization ';
        } else {
          
            // validate input
            $validatedRules = [
                'tin' => 'nullable|required_without_all:nin,bvn|numeric|digits:10',
                'bvn' => 'nullable|required_without_all:tin,nin|numeric|digits:11',
                'nin' => 'nullable|required_without_all:tin,bvn|numeric|digits:11',
                // 'tin' => 'nullable|required_without_all:nin,bvn|numeric|digits:10|unique:employees,tin,' . $employee->id,
                // 'bvn' => 'nullable|required_without_all:tin,nin|numeric|digits:11|unique:employees,bvn,' . $employee->id,
                // 'nin' => 'nullable|required_without_all:tin,bvn|numeric|digits:11|unique:employees,nin,' . $employee->id,

                'gross_income' => 'nullable|numeric|min:0',
                'total_income' => 'nullable|numeric|min:0',
                'life_assurance' => 'nullable|numeric|min:0',

                'nhis' => 'nullable|numeric|min:0',
                'nhf' => 'nullable|numeric|min:0',
                'pension' => 'nullable|numeric|min:0',
                'basic' => 'required|numeric|min:10',
                'transport' => 'nullable|numeric|min:0',
                'rent' => 'nullable|numeric|min:0',
                'cra' => 'nullable|numeric|min:0',

                'other_income' => 'nullable|numeric|min:0',

                'title' => 'nullable|string|max:255',
                'first_name' => 'nullable|string|max:255',
                'last_name' => 'nullable|string|max:255',
                'other_name' => 'nullable|string|max:255',
                'nationality' => 'nullable|string|max:255',
                'home_address' => 'nullable|string|max:255',

                'designation' => 'nullable|string',

                'email' => 'nullable|email',
                
                'zip_code' => 'nullable|string',
            
                'phone' => ['required', new PhoneNumber],
                
                'start_month' => 'nullable|numeric|between:1,12',

                'status' => 'nullable|boolean',

                // for updating schedule
                'schedule_record_id' => 'nullable|integer|exists:monthly_schedule_records,id',
                'lga_code' => 'nullable|string|exists:states,lga_code',
               
            ];
            
            $messages = [
                'taxpayer_id.exists' => 'This taxpayer ID doesn’t exist on the RAS platform.',
                'nin.required_without_all' => 'Please provide either BVN or JTB-TIN or NIN.',
                'tin.required_without_all' => 'Please provide either BVN or JTB-TIN or NIN.',
                'bvn.required_without_all' => 'Please provide either BVN or JTB-TIN or NIN.',
                'tin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
                'nin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
                'bvn.unique' => "The " . strtoupper(':attribute') . " has already been taken",
                'phone.unique' => "The phone number has already been taken.",
                'start_month.between' => 'The start month must be a valid month',
                'basic.required'=> "Basic salary column is required",
                'basic.min' => "The basic salary must not be less than ₦10"
            ];
            $validatedData = Validator::make($request->all(), $validatedRules, $messages)->validate();
            
            $computedTaxValues = EmployeeService::computedTaxValues(
                $request->total_income, 
                $request->pension, 
                $request->nhis, 
                $request->nhf,
                $request->life_assurance, 
                $employee);

            if (!$computedTaxValues['status']) {
                $responseMessage = $computedTaxValues['message'];
            } else {
            
                $validatedData['pension'] = $validatedData['pension'] ?? 0;

                // merge computed values to employee data
                $grossIncome = $computedTaxValues['data']['gross_income'];
                $cra = $computedTaxValues['data']['cra'];

                $validatedData['gross_income'] = $grossIncome;
                $validatedData['cra'] = $cra;
        
                DB::beginTransaction();
        
                try {
                    if($employee) {

                        $this->authorize('update', $employee);
                        // return $validatedData;
                        // update employee
                        $employee->update($validatedData);
                        $employee->fresh();
    
                        $responseMessage = 'Employee updated.';
    
                        // update in schedule record
                        ScheduleUtils::updateScheduleRecord($employee);
    
                        Timeline::create([
                            'title' => auth()->user()->name . ' updated an employee',
                            'user_id' => auth()->id(),
                            'corporate_id' => $corporate->id,
                            'tax_office_id' => $user->tax_office_id,
    
                            'role_id' => auth()->user()->role_id,
                            'application_id' => auth()->user()->application_id,
                        ]);
    
                        DB::commit();
    
                        $responseData = $employee->fresh();
                        $status = true;
                        
                    }
        
                } catch (Throwable $e) {
                    DB::rollBack();
        
                    $responseMessage = 'Error has occured.';
                    $error = LogUtils::errorLog($e);
                }
            }
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Employee'));

        return response()->json($res);
    }

    /**
     * 
     * bulk upload employees
     */
    public function import(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $validationErrors = [];
        $hasValidationErrors = false;

        $user = User::find(auth()->id());
        
        if ($user->actingForCorporate()) {
         
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }
        
       $rules = EmployeeImportRequest::EmployeesImportRules()['rules_for_mandatory_fields'];
       $messages  =   EmployeeImportRequest::employeeImportValidationMessages()['messages_for_mandatory_fields'];
       Validator::make($request->all(), $rules, $messages)->validate();
       
        DB::beginTransaction();
        $corporate = Corporate::find($request->corporate_id);
        //check if corporate is still active
        
        if($corporate && $corporate->active_status== AssetTaxpayer::TAXPAYER_INACTIVE){
            $res = AppHttpUtils::responseStructure('This corporate is not active', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create an em'));
    
            return response()->json($res);
        }
        
        $userValidationMessage = EmployeeService::userCanCreateOrImportOrUpdateEmployee($user,$corporate,$request,'import');
        
        try {

            $fileToImport = $request->file('employees');
            if($userValidationMessage){
                $responseMessage = $userValidationMessage;
            }else {
                // check if user has the right previleges to take this action
                // $this->authorize('createEmployee', $corporate);

                // manually insert
                $rows = Excel::toArray(new EmployeeImport($request->corporate_id), $fileToImport);
    
                $employeeRules =EmployeeImportRequest::EmployeesImportRules()['create_rules'];
                // this method loops through the array and in return does the insertion or update
                $employeeCreation = EmployeeService::employeeImportProcess(
                    $rows,
                    $corporate,
                    $request,
                    $employeeRules
                );
                // return $employeeCreation;
                $updatedCount       = $employeeCreation['updatedCount'];
                $createdCount       = $employeeCreation['createdCount'];

                //check if the has validation error is not false and asign the value to the $validationErrors variable
                if($employeeCreation['hasValidationErrors']){
                    $validationErrors =$employeeCreation['validationErrors'];
                    DB::rollBack();
                    $responseMessage = 'Validation not passed.';
                    $responseData = $validationErrors;
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Upload Employees'));
                    return response()->json($res);
                } else {
                    DB::commit();
                    // created by 
                    
                    Generalhelpers::createTimeLine($createdCount,$corporate->id, $updatedCount, $user);
                    $responseMessage = $createdCount . ' Employee record created; ' . $updatedCount . ' updated.';
                    $status = true;
                }
            }
        } 
        catch (AuthorizationException $e) {
            DB::rollBack();
            $responseMessage = "You don't have the right permissions to edit this organisation's employees";
        } 
        catch (ValidationException $e) {
            DB::rollBack();
            $responseMessage = 'Validation not passed.';
            $validationUtils = new ValidationUtils();
            return $validationUtils->validationErrorResponse($e, $request);
        }
        catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Upload Employees'));

        return response()->json($res);
    } 

    /**
     * 
     * get resource matching the id
     *
     **/
    public function destroy(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $employee = Employee::where([
            'id' => $request->id,
        ])->first();
        
        if($employee == null){
            $responseMessage = "This employee data does not exist";
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Delete Employees'));
            return response()->json($res);
        }elseif ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }elseif($user->actingForRevenue() && $employee != null){
          $request->merge(['corporate_id'=>$employee->corporate_id]);
        }

        $request->validate([
            'id' => 'required|integer|exists:employees,id',
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        
        
        $corporate = Corporate::find($request->corporate_id);

        if($corporate && $corporate->active_status== AssetTaxpayer::TAXPAYER_INACTIVE){
            $res = AppHttpUtils::responseStructure('This corporate is not active', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create an em'));
    
            return response()->json($res);
        }

        if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && ($user->tax_office_id != $corporate->tax_office_id)) {
            $responseMessage = 'The selected employee does not exist or was already deleted or the selected corporate does not belong to your tax office.';
        } elseif (!$employee) {
            $responseMessage = 'The selected employee does not exist or was already deleted or there is no such employee belonging to the selected corporate.';
        } elseif (!$employee || $employee->deleted_at) {
            $responseMessage = 'The selected employee does not exist or was already deleted.';
        } else {

            $this->authorize("delete", $employee);

            // commit if email is sent successfully
            DB::beginTransaction();

            $employeeId = $employee->id;

            $employee->delete();

            $scheduleRecord = ScheduleRecord::where('employee_id', $employeeId)->first();
            if($scheduleRecord) {
                
                // add employee record to schedule
               $schedule = Schedule::where([
                    'id' => $scheduleRecord->schedule_id,
                    'corporate_id' => $employee->corporate_id,
                    'assessment_status' => 0,
                ])->first();

                if($schedule) {
                    $scheduleRecord->delete();
                    $responseMessage .= ' Schedule record deleted.';
                }
            }

            $portal = Application::select('name')->where('id', auth()->user()->application_id)->first()->name;
            $sendEmail = EmailUtils::sendEmail(
                config('mail.from.address'),
                config('mail.nsirs'),
                'employee_deleted',
                [
                    'company_name' => $corporate->company_name,
                    'company_taxpayer_id' => $corporate->taxpayer_id,
                    'employee_name' => $employee->last_name . ' ' . $employee->first_name,
                    'employee_taxpayer_id' => $employee->taxpayer_id,
                    'date_deleted' => Carbon::parse(now())->format('d F Y'),
                    'revenue_portal_name' => $portal,
                    'image_1' => 'images/email/logo.jpg',
                    'image_2' => 'images/email/banner.jpg',
                    'image_3' => 'images/email/login.png'
                ]
            );

            Timeline::create([
                'title' => auth()->user()->name . ' deleted an employee',
                'user_id' => auth()->id(),
                'corporate_id' => $corporate->id,
                'tax_office_id' => $user->tax_office_id,

                'role_id' => auth()->user()->role_id,
                'application_id' => auth()->user()->application_id,
            ]);

            if($sendEmail['status']) {
                DB::commit();

                $status = true;
                $responseMessage = 'Employee deleted. Email notification sent to the revenue admin.';
            } else {
                $responseMessage = 'Action aborted because attempt to send employee deletion notification failed.';
            }
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Delete Employees'));

        return response()->json($res);
    }

    /**
     * 
     * get resource matching the id
     *
     **/
    public function restore(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        }

        $request->validate([
            'id' => 'required|integer|exists:employees,id',
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        $employee = Employee::where([
            'id' => $request->id,
            'corporate_id' => $request->corporate_id
        ])->withTrashed()->first();

        $corporate = Corporate::find($request->corporate_id);

        if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && ($user->tax_office_id != $corporate->tax_office_id)) {
            $responseMessage = 'The selected employee does not exist or the selected corporate does not belong to your tax office.';
        } elseif (!$employee) {
            $responseMessage = 'The selected employee does not exist or there is no such employee belonging to the selected corporate.';
        } elseif ($employee && !($employee->trashed())) {
            $responseMessage = 'The selected employee is not in a deleted state.';
        } else {

            $this->authorize("delete", $employee);

            $employee->restore();

            Timeline::create([
                'title' => auth()->user()->name . ' restored a deleted employee',
                'user_id' => auth()->id(),
                'corporate_id' => $corporate->id,
                'tax_office_id' => $user->tax_office_id,

                'role_id' => auth()->user()->role_id,
                'application_id' => auth()->user()->application_id,
            ]);

            $responseData = $employee;
            $responseMessage = 'Employee restored.';
            $status = true;
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Restore Employee'));

        return response()->json($res);
    }


    /**
     * get resource collection
     * 
     */
    public function deleted(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = 'No deleted employees found.';

        $user = User::find(auth()->id());

        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if ($user->actingForRevenue()) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
            'tax_office_id' => 'required|integer|exists:tax_offices,id',
        ]);

        $corporate = Corporate::find($request->corporate_id);

        try {
            if (!$user->actingForCorporate() && !$user->actingForRevenue()) {
                $responseMessage = "You don't have the right permissions to query employee list.";
            } elseif (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = "The selected corporate does not belong to your tax office.";
            } else {
                // find the employees of corporate/user making this request
                $responseData = Employee::onlyTrashed()->where([
                    'corporate_id' => $request->corporate_id,
                ])->get();

                if ($responseData && $responseData->count() > 0) {
                    $responseMessage = 'Employees found.';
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
}

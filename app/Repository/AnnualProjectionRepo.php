<?php

namespace App\Repository;

use App\Contracts\IAnnualProjectionRepo;
use App\Http\Requests\GetProjectionsRequest;
use App\Http\Requests\StoreAnnualProjectionRequest;
use App\Imports\ProjectionsImport;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\FileProjection;
use App\Models\Timeline;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use App\User;
use Carbon\Carbon;
use Hamcrest\Type\IsNumeric;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class AnnualProjectionRepo implements IAnnualProjectionRepo {

    public function store(StoreAnnualProjectionRequest $request){
        {
            $error = null;
            $status = false;
            $responseMessage = '';
            $response = "failure";
            $responseData = null;
            $rowCount = 0;
            $updatedCount = 0;
            $createdCount = 0;
            $validationErrors = [];
            $hasValidationErrors = false;
    
            DB::beginTransaction();
    
            $user = User::find(auth()->id());

            if ($user->hasRole('corporate_editor')) {
                $request->merge([
                    'corporate_id' => auth()->user()->corporate_id
                ]);
            }
    
    
            try {
    
                $date = now();
                $year = Carbon::createFromFormat('Y-m-d H:i:s', $date)->year;
    
                $dueDate = Carbon::parse(Carbon::parse($year . '-03-31')->endOfMonth()->format('Y-m-d'));
    
                $corporate = Corporate::find($request->corporate_id);
    
                if ($user->hasRole('corporate_editor') && ($request->corporate_id != $user->corporate_id)) {
                    $responseMessage = "You can only file annual projection for your corporate";
                } elseif ($user->hasRole('revenue_editor') && ($user->tax_office_id !== $corporate->tax_office_id)) {
                    $responseMessage = 'It seems this corporate is not under your tax office';
                } else {
                    $file = $request->file('projection');
    
                    $rows = Excel::toArray(new ProjectionsImport($corporate), $file);
    
                    foreach ($rows[0] as $row) {
    
                        $rowCount++;
    
                        // skip empty row
                        if (!isset($row[0])) {
                            continue;
                        }
    
                        $rules = $request::otherRules();//from the form request class
                               
                        $data = $request::getProjectionDataFromRequest($request,$row);
        
                            $employee = null;
                            $employeeQuery = [
                                ['corporate_id', '=', $corporate->id],
                            ];
                            if($data['bvn']) {
                                $employeeQuery[] = ['bvn', '=', $data['bvn']];
                            } elseif($data['tin']) {
                                $employeeQuery[] = ['tin', '=', $data['tin']];
                            } elseif($data['nin']) {
                                $employeeQuery[] = ['nin', '=', $data['nin']];
                            }
                            
                            $employee = Employee::where($employeeQuery)
                                                ->withTrashed()
                                                ->first();
                                        
    
                        $employeeData = new Employee();
                        // Check if employee exist
                        if (!$employee || $employee->deleted_at) {
                            DB::rollBack();
                            $status = false;
    
                            $validationErrors['row_' . $rowCount] = ['No such employee in your organization.'];
                            $response = $validationErrors;
                            $responseMessage = 'Please check your data';
                            // break;
                        } else {
    
                            $employeeData->gross_income = $employee->gross_income;
                            $employeeData->cra = $employee->cra;
                            $employeeData->pension = $employee->pension;
                            $employeeData->nhis = $employee->nhis;
                            $employeeData->nhf = $employee->nhf;
                            $employeeData->total_income = $employee->total_income;
    
                            $assessmentUtils = new AssessmentUtils($employeeData);
    
                            $annualProjectionId = "PRJ"  . $request->projection_year . $employee->corporate_id;
    
                            if (($user->hasRole('corporate_editor') && $user->corporate_id === $employee->corporate_id) ||
                                ($user->hasRole('revenue_editor') && ($user->tax_office_id === $corporate->tax_office_id))
                            ) {
    
                                $fileProjection = FileProjection::where([
                                    'employee_id'        => $employee->id,
                                    'corporate_id'       => $employee->corporate_id,
                                    'business_id'        => $employee->business_id,
                                    'projection_year'    => $request->projection_year,
                                    'file_projection_status'    => '0'
                                ])->first();

                                $validator = Validator::make($data, $rules);
                                    
                                if ($validator->fails()) {
                                    $hasValidationErrors = true;
                                    $validationErrors['row_' . $rowCount] = $validator->errors()->all();
                                }
    
                                if ($hasValidationErrors) {
                                    DB::rollBack();
                                    $responseMessage = 'Validation not passed.';
                                    $responseData = $validationErrors;
                                } else {
                                    $projectionData =[
                                        'employee_id'        => $employee->id,
                                        'corporate_id'       => $employee->corporate_id,
                                        'taxpayer_id'        => $employee->taxpayer_id,
                                        'month'              => $data['months'],
                                        'projection_year'    => $data['projection_year'],
                                        'nontaxable_income'  => $assessmentUtils->getNonTaxableIncome(),
                                        'taxable_income'     => $assessmentUtils->getTaxableIncome(),
                                        'tax_due'            => $assessmentUtils->getMontlyTaxDue(),
                                        'gross_income'       => $employee->gross_income,
                                        'business_id'  => $employee->business_id,
                                        'annual_projection_id'  => $annualProjectionId,
                                    ];
    
                                    if ($fileProjection) {//update if found
                                        $fileProjection->update($projectionData);
                                        $updatedCount++;
                                    } else {
                                        //this helps to merge on the existing data and return an associative arrays for us to create new records
                                       $projectionDataToBeCreated = $projectionData + [ 
                                        'created_by_app_id'     => $user->application_id,
                                        'forwarded_to'          => '0',
                                        'user_id'               => $user->id,
                                        'projection_id'         => TokenGenerator::generateProjectionId(),
                                        'date_forwarded'        => now(),
                                       ];
                                        FileProjection::create( $projectionDataToBeCreated);
                                        $createdCount++;
                                    }
    
                                    DB::commit();
    
                                    $status = true;
                                    $response = "success";
                                    $responseMessage = $createdCount . ' projection created, ' . $updatedCount . ' projection updated';
    
                                    Timeline::create([
                                        'title' => $user->name . ' uploaded annual projection',
                                        'user_id' => $user->id,
                                        'corporate_id' => $corporate->id,
                                        'tax_office_id' => $user->tax_office_id
                                    ]);
                                }
                            } else {
                                DB::rollBack();
                                $responseMessage = "At least one employee does not belong to your corporate";
                                $status = false;
                                $response = "failure";
                                break;
                            }
                        }
                    }
                }
            } catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
                $failures = $e->failures();
    
                foreach ($failures as $failure) {
                    $data = [
                        'row' => $failure->row(), // row that went wrong
                        'col' => $failure->attribute(), // either heading key (if using heading row concern) or column index
                        'errors' => $failure->errors(), // Actual error messages from Laravel validator
                        'value' => $failure->values()[$failure->attribute()], // The values of the row that has failed.
                    ];
    
                    $responseData[] = $data;
                    $responseMessage = 'validation not passed';
                }
            }
            
            catch (Throwable $e) {
                $responseMessage = "An error occurred";
                $error = LogUtils::errorLog($e);
            }
    
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData ? $responseData : $response);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Annual File Projection'));
    
            return response()->json($res);
        }
    }

    public  function getProjections(Request
     $request){
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $user = User::find(auth()->id());

            $selectQuery = 
                        "file_projections.projection_id,
                        file_projections.annual_projection_id,
                        file_projections.user_id,
                        file_projections.corporate_id as corporate_id,
                        corporates.company_name as company_name,
                        file_projections.projection_year,
                        file_projections.file_projection_status,
                        file_projections.date_forwarded,
                        file_projections.taxpayer_id,
                        file_projections.created_by_app_id as app_id,
                        file_projections.forwarded_to,
                        file_projections.taxable_income,
                        file_projections.nontaxable_income,
                        file_projections.tax_due,
                        file_projections.created_at as date_filed";

                $filters =[
                    'business_id', 'projection_year', 'corporate_id','annual_projection_id',
                    'company_name'=>'company_name', 'date_from'=>'created_at',
                    'app_id'=>  'created_by_app_id',
                ];

                
                $response = DB::table('file_projections')
                    ->leftJoin('corporates', 'file_projections.corporate_id', '=', 'corporates.id')
                    ->leftJoin('businesses', 'file_projections.business_id','=','businesses.id')
                    ->selectRaw($selectQuery);

            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                $response = $response->where(['file_projections.corporate_id'=> $user->corporate_id, 
                ]);

            } else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                $response = DB::table('file_projections')
                    ->leftJoin('corporates', 'file_projections.corporate_id', '=', 'corporates.id')
                    ->selectRaw($selectQuery)->where('corporates.tax_office_id', $user->tax_office_id);
            } else {
                $response = DB::table('file_projections')
                    ->leftJoin('corporates', 'file_projections.corporate_id', '=', 'corporates.id')
                    ->selectRaw($selectQuery);
            }

            foreach($filters as $key=> $filter){
                if(!is_numeric($key) && $request->has($key)){//it uses the key of the array for the associative part of the mixed arrays
                    
                    if($request->$key=='company_name'){
                        $response = $response->where("corporates.$filter", 'LIKE', '%'. $request->$filter . '%');
                    }
                    if($request->$key=='app_id'){
                        $response = $response->where(["file_projections.$filter "=>$request->$filter]);
                    }
                    if($request->$key=='date_from'){
                        $response->whereBetween('file_projections.created_at', [$request->$key, Carbon::createFromFormat('Y-m-d', $request->date_to)->endOfDay()]);
                    }
                }//index arrays from here
                if(is_numeric($key) && $request->has($filter)){
    
                    $response->where(["file_projections.$filter"=>$request->$filter]);
                }
            }
            return $response->get();

            if ($request->per_page) {
                $response = $response->latest('file_projections.created_at')->paginate((int)$request->per_page);
            } else {
                $response = $response->latest('file_projections.created_at')->get();
            }

            if ($response->count() > 0) {
                $status = true;
                $responseMessage = "Records fetched successfully";
            } else {
                $response = null;
                $responseMessage = "No record found";
            }
        } catch (Throwable $e) {
            $response = "failure";
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All File Projections'));

        return response()->json($res);
    }

}
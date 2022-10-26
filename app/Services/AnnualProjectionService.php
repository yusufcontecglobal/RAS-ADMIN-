<?php

namespace App\Services;
use App\Http\Requests\StoreAnnualProjectionRequest;
use App\Imports\ProjectionsImport;
use App\Models\AssetTaxpayer;
use App\Models\Business;
use App\Models\Corporate;
use App\Models\Employee;
use App\Models\FileProjection;
use App\Models\Individual;
use App\Models\TaxpayerRole;
use App\Models\Timeline;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class AnnualProjectionService {
    
    public function store(StoreAnnualProjectionRequest $request){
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
            
            $user = User::find(auth()->id());
            if ($user->hasRole('corporate_editor')) {
                $request->merge([
                    'corporate_id' => auth()->user()->corporate_id
                ]);
            }elseif($user->actingForRevenue()){//for access purpose
                $request->validate(['corporate_id' => 'required|integer|exists:corporates,id',]);
            }
            
            $taxpayerRole = TaxpayerRole::where('assigned_id', TaxpayerRole::CORPORATE_BUSINESS_HEADQUARTERS_ASSIGNED_ID)->first();
            
            $assetTaxpayer = AssetTaxpayer::where([
                'business_id'=>$request->business_id,
                'taxpayer_role_id'=> $taxpayerRole->id,
                'corporate_id'=>$request->corporate_id
                ])->where('corporate_id', '>', 0 )->first();
                
                if(!$assetTaxpayer){
                    $responseMessage= 'Projection can only be filed for businesses that are linked to a corporate as corporate business headquarter';
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData ? $responseData : $response);
                    return $res;
                }
                
                DB::beginTransaction();
                try {
             
                $date = now();
                $year = Carbon::createFromFormat('Y-m-d H:i:s', $date)->year;
    
                $dueDate = Carbon::parse(Carbon::parse($year . '-03-31')->endOfMonth()->format('Y-m-d'));
    
               $corporate = Corporate::find($request->corporate_id);
              
               //check if this corporate is deactivated
               if($corporate && $corporate->active_status == AssetTaxpayer::TAXPAYER_INACTIVE){
                   $responseMessage = "This corporate is not active";
                   $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData ? $responseData : $response);
                   return $res;
               }
               
               $accessCheckMessage = AnnualProjectionService::userCanWorkOnProjection($user,$corporate,$request);
               
               if($accessCheckMessage){
                   $responseMessage= $accessCheckMessage;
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
                               
                        $data = StoreAnnualProjectionRequest::getProjectionDataFromRequest($request,$row,$user);
                        $data['phone'] = $data['phone_number'];//override the phone_number field
                        $data['last_name'] = $data['surname'];//override the surname field
                        $totalIncome = $data['basic']  + $data['rent'] + $data['transport'] + $data['other_income'];
                        $grossIncome = $data['life_assurance'] + $data['nhf'] + $data['nhis'] + $data['pension'];
                        $annualGross = $totalIncome - $grossIncome;

                        $data['annual_gross_income'] = $annualGross;
                        $data['total_income'] = $totalIncome;
                        $cra = EmployeeService::calculateCRA($annualGross);
                        $data['cra'] = $cra;

                        if(!Individual::individualExistsInOurSystem($data)){
                            $responseMessage = " The taxpayer information supplied is not valid please capture same for this business as an employee before proceeding";
                            $validationErrors['row_' . $rowCount][] = $responseMessage;
                            $response = $validationErrors;
                            $responseMessage='';
                            $hasValidationErrors=true;
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Upload Annual Return Schedules'));
                            return $res;
                        }

                        if(Individual::individualExistsInOurSystem($data) && !EmployeeService::employeeExistsInOurSystemForThisBusiness($data)){
                            $individual = Individual::individualExistsInOurSystem($data);
                            $data['email'] = $data['email'] !=null?$data['email']: $individual->email;
                            $data['taxpayer_id'] = $individual->taxpayer_id;
                            $data['nin'] = $individual->nin;
                            $data['bvn'] = $individual->bvn;
                            $data['tin'] = $individual->tin;
                            $data['home_address'] = $individual->home_address;
                            EmployeeService::createEmployeeIfNotFound($data);
                            $data['taxpayer_id'] = $individual->taxpayer_id;
                        }
        
                        $employee = null;   
                        $employee = EmployeeService::employeeExistsInOurSystemForThisBusiness($data);     
                        $employeeData = new Employee();
                        // Check if employee exist
                        if (!$employee || $employee->deleted_at) {
                            DB::rollBack();
                            $status = false;
    
                            $validationErrors['row_' . $rowCount] = ['No such employee in the selected business or organization.'];
                            $response = $validationErrors;
                            $responseMessage = 'Please check your data';
                            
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
                                    $hasValidationErrors=true;
                                    $status=false;
                                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Upload Annual Return Schedules'));
                                    return $res;
                                }
    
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
                                    'tax_office_id' => $user->tax_office_id,
                                    'basic' => $data['basic'],
                                    'rent' => $data['rent'],
                                    'nhis' => $data['nhis'],
                                    'transport' => $data['transport'],
                                    'nhf' => $data['nhf'],
                                    'life_assurance' => $data['life_assurance'],
                                    'pension' => $data['pension'],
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
                            } else {
                                $hasValidationErrors=true;
                                $responseMessage = "At least one employee does not belong to your corporate";
                                $status = false;
                                $response = "failure";
                                break;
                            }
                        }
                    }
                }
                if ($hasValidationErrors) {
                    DB::rollBack();
                    $responseMessage = 'Validation not passed.';
                    $responseData = $validationErrors;
                }else{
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
            }catch (Throwable $e) {
                $responseMessage = "An error occurred";
                $error = LogUtils::errorLog($e);
            }
    
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData ? $responseData : $response);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Annual File Projection'));
            return $res;
        }
    

    public  function getProjections(Request  $request){
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';
    
        //validate the business and corporate _id to make sure it exist before using it for filtering
        $request->validate([
            'business_id'=>['nullable','exists:businesses,id','exists:asset_taxpayer,business_id','integer','exists:file_projections,business_id'],
                'corporate_id'=>['nullable','exists:corporates,id','integer','exists:file_projections,corporate_id'],
        ]);
    
    try {
        $user = User::find(auth()->id());
        
        if($user->actingForCorporate()){
          $request->merge(['corporate_id'=>$user->corporate_id]);
        }
       
        $corporate = Corporate::where(['id'=>$request->corporate_id])->first();
        
        $accessCheckMessage = AnnualProjectionService::userCanWorkOnProjection(
        $user, $corporate,$request);
       
        
        if($accessCheckMessage){
            $responseMessage =$accessCheckMessage;
        }
        $selectQuery = 
                    "file_projections.projection_id,
                    file_projections.annual_projection_id,
                    file_projections.user_id,
                    file_projections.corporate_id as corporate_id,
                    businesses.business_name as business_name,
                    businesses.id as business_id,
                    corporates.company_name as company_name,
                    corporates.id as corporate_id,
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
            'business_id', 'projection_year', 'corporate_id','annual_projection_id',  'business_name'=>'business_name', 'date_from'=>'created_at',
            'app_id'=>  'created_by_app_id','company_name'=>'company_name',
        ]; 
        $response = DB::table('file_projections')
            ->leftJoin('corporates', 'file_projections.corporate_id', '=', 'corporates.id')
            ->leftJoin('businesses', 'file_projections.business_id','=','businesses.id')
            ->selectRaw($selectQuery);

        if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
            $response = $response->where([
                    'file_projections.corporate_id'=> $user->corporate_id, 
                ]);

        }
         else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
            $response = $response->where(['file_projections.tax_office_id'=>$user->tax_office_id]);
        } 
        elseif($user->hasRole('revenue_super_admin')) {
            $response = $response->selectRaw($selectQuery);
        }

        foreach($filters as $key=> $filter){
            if(!is_numeric($key) && $request->has($key)){//it uses the key of the array for the associative part of the mixed arrays
                
                if($key=="business_name" && $request->$key !=''){
                    $response = $response->where("businesses.$filter", 'LIKE', '%'. $request->$filter . '%');
                }
                if($key=="company_name" && $request->$key !=''){
                    $response = $response->where("corporates.$filter", 'LIKE', '%'. $request->$filter . '%');
                }
                if($key=='app_id' && $request->$key !='' ){
                    $response = $response->where(["file_projections.$filter "=>$request->$filter]);
                }
                if($key == 'date_from' && $request->$key !=''){
                   $response= $response->whereBetween('file_projections.created_at', [$request->$key, Carbon::createFromFormat('Y-m-d', $request->date_to)->endOfDay()]);
                }
            }//index arrays from here
            if(is_numeric($key) && $request->has($filter) && $request->$filter !=''){
                $response = $response->where(["file_projections.$filter"=>$request->$filter]);
            }
        }
        if ($request->per_page ) {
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
        return $res;
    }

    public static function userCanWorkOnProjection($user,$corporate=null, $request){
        $responseMessage='';
        $assetTaxpayer =  AssetTaxpayer::where(['corporate_id'=>$request->corporate_id, "business_id"=>$request->business_id]) ->first();
       if($user->actingForRevenue() && $corporate !=null && !AssetService::userAndCorporateBelongToSameTaxOffice($corporate->id)){
           $responseMessage = "You don't have access to this record";
       }
        elseif($user->actingForCorporate() && !$assetTaxpayer) {
               $responseMessage = "You can't create a projections  for this business";
        } elseif($user->actingForCorporate() && $assetTaxpayer->corporate_id != $user->corporate_id) {
               $responseMessage = "You can't create a projections  for this business";
        } 
        elseif ($corporate !=null && $corporate->tax_office_id != $user->tax_office_id) {
                $responseMessage = 'You cannot create/query a projections  for a company that does not belong to your tax office.';
        }
         elseif($user->actingForCorporate() && $user->corporate_id != $corporate->id) {
                    $responseMessage = 'You cannot create projections  for a different organisation';
        }elseif ($user->hasRole('corporate_editor') && ($request->corporate_id != $user->corporate_id)) {
                $responseMessage = "You can only file annual projection for your corporate";
        } 
        elseif ($user->hasRole('revenue_editor') && $corporate  && $user->tax_office_id !== $corporate->tax_office_id) {
                $responseMessage = 'It seems this corporate is not under your tax office';
        }
            return $responseMessage;
    }


        public function getAllProjectionsByCorporates(Request $request){
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';
        $user = User::find(auth()->id());
        
        $query =[];
        
        if($user->actingForRevenue() &&(!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman'))){
            $query = array_merge($query,['corporates.tax_office_id'=>$user->tax_office_id]);
            // $request->validate(['corporate_id'=>['required']]);
        }elseif($user->actingForCorporate()){
            $query = array_merge($query,['corporates.corporate_id'=>$user->corporate_id]);
            // $request->merge(['corporate_id'=>$user->corporate_id]);
        }
        
        try {
            $response = DB::table('file_projections')
            ->leftJoin('corporates', 'file_projections.corporate_id', '=', 'corporates.id')
            ->leftJoin('tax_offices', 'corporates.tax_office_id', 'tax_offices.id')
            ->leftJoin('businesses', 'file_projections.business_id','businesses.id')
            ->where($query)
            // ->where('corporate_id','=',$request->corporate_id)
            ->select([
                    "file_projections.id",
                    "file_projections.projection_id",
                    "file_projections.annual_projection_id",
                    "file_projections.user_id",
                    "file_projections.corporate_id as corporate_id",
                    "file_projections.projection_year",
                    "file_projections.file_projection_status",
                    "file_projections.date_forwarded",
                    "file_projections.forwarded_to",
                    "file_projections.taxpayer_id",
                    "file_projections.created_by_app_id as app_id",
                    "file_projections.created_at as date_filed",
                    "file_projections.tax_due as expected_annual_tax",
                    "tax_offices.name as tax_office",
                    "corporates.company_name as company",
                    "corporates.id as corporate_primary_id",
                    "businesses.business_name",
                    "businesses.business_id",
                    "businesses.id as business_primary_id",
            ]);
            
            $filters =[
                "projection_year","tax_office","business_name","app_id","annual_projection_id","date_from","date_to","business_id"
            ];

    
            if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
                $response->where(['file_projections.corporate_id' => $user->corporate_id]);
            } else if ($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                $response->where('corporates.tax_office_id', $user->tax_office_id)->groupBy('file_projections.annual_projection_id');
            } else {
                $response->groupBy('file_projections.annual_projection_id');
            }
            
           //loop through the filters array
            foreach($filters as $filter){
                if($request->has($filter) && $request->$filter !=''){
                    if($filter=='business_name'){
                        $response->where('businesses.business_name', 'LIKE', '%' . $request->buisness_name . '%');
                    }
                    if($filter == 'tax_office'){
                        $response->where('tax_offices.name', 'LIKE', '%' . $request->tax_office . '%');
                    }
                    if($filter =='date_from' || $filter=='date_to'){
                        $response->whereBetween('file_projections.created_at', [$request->date_from, Carbon::createFromFormat('Y-m-d', $request->date_to)->endOfDay()]);
                    }
                    if($filter == 'app_id'){
                        $response->where('file_projections.created_by_app_id', '=', $request->app_id);
                    }
                    $response->where("file_projections.$filter", '=', $request->$filter);
                }
            }
            
            if ($request->per_page) {
               $response = $response->latest('file_projections.created_at')->paginate((int)$request->per_page);
            } 
            else {
                        $response = $response->latest('file_projections.created_at');
            }
            // $response =$response->get();

            if ($response->count() > 0) {
                $status = true;
                $responseMessage = "Records fetched successfully";
            } else {
                $response = null;
                $responseMessage = "No record found";
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All File Projections By Corporates'));

        return $res;
    }

     // This method get single projection
     public function singleProjection(Request $request, $id){

        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $user = User::find(auth()->id());
            $projection = FileProjection::where('projection_id',$id)->first();
    
           if(!$projection){
            $responseMessage = "Invalid projection_id selected";
           }else{

               $corporate = Corporate::where('id',$user->corporate_id)->first();
               
               $assetTaxpayer =  AssetTaxpayer::where(["business_id"=>$projection->business_id]) ->first();
               
       
               if($user->actingForRevenue() && !AssetService::userAndCorporateBelongToSameTaxOffice($user->corporate_id))
                   {
                       $responseMessage = "You don't belong to this tax office";
                   } elseif($user->actingForCorporate() && !$assetTaxpayer) {
                       $responseMessage = "You can't query projection for this business";
                    } elseif ($corporate->tax_office_id != $user->tax_office_id) {
                        $responseMessage = 'You cannot create/edit an employee for a company that does not belong to your tax office.';
                    }elseif($user->corporate_id != $projection->corporate_id){
                   $responseMessage = "This record is not under your corporate or your tax office";
                   $status=true;
               }else{
                   $data = DB::table('file_projections')
                       ->join('corporates', 'file_projections.corporate_id', 'corporates.id')
                       ->leftJoin('businesses','file_projections.business_id', 'businesses.id');
                   if ($user->hasRole('corporate_manager') || $user->hasRole('corporate_editor') || $user->hasRole('corporate_viewer')) {
   
                       $data = $data->where([
                           'projection_id' => $id, 
                           'corporate_id' => $user->corporate_id,
                           'file_projections.business_id'  =>$projection->business_id
                       ])->first();
                   } elseif($user->hasRole('revenue_manager') || $user->hasRole('revenue_editor') || $user->hasRole('revenue_viewer')) {
                          $data = $data->where(
                              ['file_projections.projection_id' => $id, 
                              'file_projections.tax_office_id' => $user->tax_office_id
                              ])->first();
                   } elseif($user->hasRole('revenue_super_admin')) {
                          $data= $data->where(['projection_id' => $id])->first();
                   }
   
                   if (!$data) {
                       $responseMessage = 'Record not found';
                   } else {
                       $responseMessage = 'Query ok';
                       $response = $data;
                       $status = true;
                   }
                }
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Single Projection'));

        return $res;
    }
}
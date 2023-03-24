<?php
namespace App\Services;

use App\Http\Requests\GenerateBusinessPremiseAssessementRequest;
use App\Http\Requests\GenerateBusinessPremiseBulkAssessmentRequest;
use App\Models\Business;
use App\Models\BusinessPremiseData;
use App\Models\BusinessPremissAssessment;
use App\Models\BusinessPremissAssessmentRecord;
use App\Models\BusinessType;
use App\Models\Corporate;
use App\Models\Individual;
use App\Models\IndustrySector;
use App\Models\Invoice;
use App\Rules\ExistInIndOrCmp;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class BusinessPremisesService{
    public static function transactionType():array{
      return['Registration','Renewal'];
    }

    public const ADMINPORTAL = 'Admin portal';
    public const SELFPORTAL = 'Self portal';
    public const ONEOFF = "One Off";
    public const YEARLY ="Yearly";
    public const REGISTRATION = 'Registration';
    public const RENEWAL = 'Renewal';

    public static function getBusinessPremiseAssessmentType(Request $request)
    {
        $status = false;
        $message = "No data found";
        $business = Business::find($request->business_id);

        $businessType = BusinessType::find($business->business_type);
        $businessIndustrySector = IndustrySector::find($business->industry_sector_id);

        $businessPremiseData = BusinessPremiseData::where([
            'business_size'=>$business->business_size,
            'transaction_type' =>$request->transaction_type,
            'business_town_classification' => $business->business_premise,
            'business_type' => $businessType->name,
            'industry_sector' => $businessIndustrySector->name,
            // 'industry_subsector' => trim($businessIndustrySubSector->name),
        ])->first();

        if($businessPremiseData){
            $status=true;
            $message ="Data was found";
            return ['data'=>$businessPremiseData,'status'=> $status, 'message'=>$message ];
        }else  return ['data'=>$businessPremiseData,'status'=> $status, 'message'=>$message ];
    }

    public function generateBusinessPremiseSingleAssessment(GenerateBusinessPremiseAssessementRequest $request)
    {
        $responseData=null;
        $status=false;
        $responseMessage='';
        $error=null;
        $businessPremiseAssessment =null;
        $businessPremiseAssessmentID = TokenGenerator::makeBusinessPremiseID();
        $user = User::find(auth()->id());
        $taxpayer = null; //We need this information to send email when assessment is generated
        // Check who is logged in
        if ($user->actingForCorporate()) {
            $taxpayer = Corporate::find($user->corporate_id);
            $request->merge(['taxpayer_id' => $taxpayer->taxpayer_id]);
            $generatedFrom = self::SELFPORTAL;
            $taxpayerName = $taxpayer->company_name;
        } elseif($user->actingForIndividual()) {
            $taxpayer = Individual::find($user->individual_id);
            $request->merge(['taxpayer_id' => $taxpayer->taxpayer_id]);
            $generatedFrom = self::SELFPORTAL;
            $taxpayerName = $taxpayer->surname . " " . $taxpayer->first_name;

        }elseif($user->actingForRevenue()){
            $request->validate(['taxpayer_id'=>['required','string',new ExistInIndOrCmp]]);
            $generatedFrom = self::ADMINPORTAL;
            $taxpayer_id = $request->taxpayer_id;
            if(substr($taxpayer_id,0,3) == "IND"){
               $taxpayer = Individual::where(['taxpayer_id'=>$taxpayer_id])->first();
               $taxpayerName = $taxpayer->surname . " " . $taxpayer->first_name;
            }
            if(substr($taxpayer_id,0,3) == "CMP"){
               $taxpayer = Corporate::where(['taxpayer_id'=>$taxpayer_id])->first();
               $taxpayerName = $taxpayer->company_name;
            }
        }
        // get the validated data
        $taxpayer_id = $request->taxpayer_id;
        $data = $request->validated();
        $business = Business::find($data['business_id']);
        $data = array_merge($data, [
             "taxpayer_id" => $taxpayer_id,
             "tax_office_id" => $user->tax_office_id,
             'created_by_app_id'=>$user->application_id,
             'generated_from' => $generatedFrom,
             'date_generated' => Carbon::now()->format('Y-m-d'),
             "business_premise_assessment_id" => $businessPremiseAssessmentID
        ]);

        DB::beginTransaction();
        try{
            // Satrt the difference database tables queries to get the right data for this assessment using the data supplied above
            $assessmentTypeData = self::getBusinessPremiseAssessmentType($request);

            // Check if the status of this response is true before you can proceed
            if($assessmentTypeData['status'] != true){
                $responseMessage = $assessmentTypeData['message'];
                $responseMessage .= " for the information supplied";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessSinglePremiseAssessment'));
                return response()->json($res);
            }

            $transactionAmount = $assessmentTypeData['data']['transaction_amount'];
            $assessmentTypeID = $assessmentTypeData['data']['id'];
            $balance =0;
            $amountPaid = 0;
            $balance = $transactionAmount - $amountPaid;//doing this for clarity sake
            $transactiontype = $data['transaction_type'];
            $business_id= $data['business_id'];

            // Business Renewal Should only happen once in a life time
            if($transactiontype == self::REGISTRATION){
                if($this->registrationIsDuplicated($taxpayer_id,$business_id) ==true){
                    $responseMessage = "This business already has registration assessment generated for it";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessSinglePremiseAssessment'));
                    return response()->json($res);
                }
            }

            // Business registration has to come before renewals, so check for this
           if($transactiontype == self::RENEWAL){
               if(self::checkIfRegistrationHasbeenDoneBeforeRenewal($taxpayer_id,$data['business_id']) == false){
                   $responseMessage = "Please generate business registration assessment before renewal";
                       $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                       write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessSinglePremiseAssessment'));
                       return response()->json($res);
               }
            // Renewal should come a year ahead of registration
             if($this->UserIsGeneratingRenewalAssessmentForYearsBeforeRegistrationAssessment($request)==true){
                $responseMessage = "The year selected can't be before the year registration assessment was done for this business '$business->business_name' ";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessSinglePremiseAssessment'));
                return response()->json($res);
             }

             // Do not allow a business to be renewed more than once in a year
             if($this->renewalIsDuplicated($taxpayer_id,$business_id,$request->year,$transactiontype) ==true){
                $responseMessage = "This business already has renewal assessment generated for it in this year $request->year";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessSinglePremiseAssessment'));
                return response()->json($res);
            }

            if($this->userIsGeneratingRegistrationAndRenewalAssessmentSameYear($taxpayer_id,$business_id,$request->year)){
                $responseMessage = "You are renewing a business same year you registered it. Please renew for a different year";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessSinglePremiseAssessment'));
                return response()->json($res);
           }

        }
            $data = array_merge($data,[
                'transaction_amount'=>$transactionAmount,
                'amount_to_pay_as_tax' => $transactionAmount,//no need for calculation this value is constant
                'tax_base_amount' => $transactionAmount,//This will be used in the assessmentrecords table
                'amount_paid' => $amountPaid,
                'balance' => $balance,
                'business_premise_assessment_type_id' => $assessmentTypeID

            ]);

            // If we get here, it means the information supplied yielded some data we can proceed with
            $businessPremiseAssessment =BusinessPremissAssessment::create($data);
            $assessmentRecords = BusinessPremissAssessmentRecord::create($data);
            $businessPremiseAssessment->AssessmentRecords = $assessmentRecords;


            if($businessPremiseAssessment && $assessmentRecords){
                $status= true;
                $responseMessage = "Assessment generated successfully";
                DB::commit();

                // Send SMS and Mail to the taxpayer that this assessment was generated for
                SmsUtils::sendMailAndSMS($businessPremiseAssessment,$taxpayerName,$taxpayer,'business_premise_assessment_id',"Business Premise Assessment");

            }else{
                $responseMessage = "Could not generate assessment";
                DB::rollBack();
            }
        if(!$user->actingForIndividual()){
        TimelineService::createTimeLineActivities("Generate Business Premise Single Assessment");
        }

        $responseData = $businessPremiseAssessment;

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
            DB::rollBack();
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessSinglePremiseAssessment'));
        return response()->json($res);
    }

    /**
     * helps check for duplicate assessment
     */

    public static function assessmentHasBeenGeneratedForOneOffAssessmentType($assessment_type_id, $taxpayer_id,$transactiontype,$business_id,$year=null):bool
    {
         $query=[
             'taxpayer_id' => $taxpayer_id,
             'business_id' => $business_id,
             'business_premise_assessment_type_id' => $assessment_type_id,
             "transaction_type" => $transactiontype
         ];
         if($year){
             $query = array_merge($query,['year'=>$year]);
         }
         $assessmentRecord = BusinessPremissAssessmentRecord::where($query)->first();

         if($assessmentRecord != null){
             return true;
         }else{
           return false;
         }
    }

    public static function checkIfRegistrationHasbeenDoneBeforeRenewal($taxpayer_id,$business_id):bool
    {
        $query=[
            'taxpayer_id' => $taxpayer_id,
            'business_id' => $business_id,
            'transaction_type' => self::REGISTRATION
        ];
        $assessmentRecord = BusinessPremissAssessmentRecord::where($query)->first();

        if($assessmentRecord != null){
            return true;
        }else{
          return false;
        }
    }

    public static function AssessmentHasBeenGeneratedForThis($taxpayer_id,$business_id,$year):bool
    {
        $query = $query=[
            'taxpayer_id' => $taxpayer_id,
            'business_id' => $business_id,
            'year' => $year
        ];

        $assessmentRecord = BusinessPremissAssessmentRecord::where($query)->first();

        if($assessmentRecord != null){
            return true;
        }else{
          return false;
        }
    }
    public static function renewalIsDuplicated($taxpayer_id,$business_id,$year,$transactiontype):bool
    {
        $query = $query=[
            'taxpayer_id' => $taxpayer_id,
            'business_id' => $business_id,
            'year' => $year,
            'transaction_type' => $transactiontype
        ];

        $assessmentRecord = BusinessPremissAssessmentRecord::where($query)->first();

        if($assessmentRecord != null){
            return true;
        }else{
          return false;
        }
    }

    public static function registrationIsDuplicated($taxpayer_id,$business_id):bool
    {
        $query = $query=[
            'taxpayer_id' => $taxpayer_id,
            'business_id' => $business_id,
            'transaction_type' => self::REGISTRATION
        ];

        $assessmentRecord = BusinessPremissAssessmentRecord::where($query)->first();

        if($assessmentRecord != null){
            return true;
        }else{
          return false;
        }
    }
    public static function userIsGeneratingRegistrationAndRenewalAssessmentSameYear($taxpayer_id,$business_id,$year):bool
    {
        $query = $query=[
            'taxpayer_id' => $taxpayer_id,
            'business_id' => $business_id,
            'year' => $year,
            'transaction_type' => self::REGISTRATION
        ];
        $assessmentRecord = BusinessPremissAssessmentRecord::where($query)->first();
        if($assessmentRecord != null){
            return true;
        }else{
          return false;
        }
    }

    public function getBusinessPremiseAssessmentLists(Request $request)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;
        $query = [];
        $taxpayer = null;
        $individualQuerySurname = [];
        $individualQueryLastName = [];
        $corporateQuery = [];
        //    Get the user that is logged in
        $user = User::find(auth()->id());
        if ($user->actingForRevenue() && !$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
            $query[] = [['business_premiss_assessments.tax_office_id' => $user->tax_office_id]];
        } elseif ($user->actingForCorporate()) {
            $taxpayer = Corporate::find($user->corporate_id);
            $query[] = [['business_premiss_assessments.taxpayer_id' => $taxpayer->taxpayer_id]];
        } elseif ($user->actingForIndividual()) {
            $taxpayer = Individual::find($user->individual_id);
            $query[] = [['business_premiss_assessments.taxpayer_id' => $taxpayer->taxpayer_id]];
        }
        $assessmentColEqualsData = $request->validate([
            'taxpayer_id' => 'nullable|string',
            'created_by_app_id' => 'nullable|integer',
            'year' => "nullable|date_format:Y",
            // 'transaction_type'=>['nullable','string']
        ]);

        $taxpayerColLikeData = $request->validate([
            'taxpayer_name' => 'nullable|string', //company_name, first_name, surname
        ]);

        foreach ($assessmentColEqualsData as $safeTableCol => $userInput) {
            if ($userInput === null) continue;
            $query = array_merge($query, [
                ['business_premiss_assessments.' . $safeTableCol, '=', $userInput]
            ]);
        }

        foreach ($taxpayerColLikeData as $safeTableCol => $userInput) {

            if ($userInput === null) continue;

            $individualQuerySurname = array_merge($individualQuerySurname, [
                ['individuals.surname', 'LIKE', '%' . $userInput . '%',]
            ]);
            $individualQueryLastName = array_merge($individualQueryLastName, [
                ['individuals.first_name', 'LIKE', '%' . $userInput . '%',]
            ]);

            $corporateQuery = array_merge($corporateQuery, [
                ['corporates.company_name', 'LIKE', '%' . $userInput . '%',]
            ]);
        }


        $request->validate(['per_page' => ['nullable', 'integer']]);

        try {
            $landUseChargeAssessments = DB::table('business_premiss_assessments')
                ->leftJoin('invoices', 'invoices.business_premise_assessment_id', '=', 'business_premiss_assessments.id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'business_premiss_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'business_premiss_assessments.taxpayer_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'business_premiss_assessments.business_id')
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'business_premiss_assessments.id',
                    'business_premiss_assessments.created_by_app_id',
                    'business_premiss_assessments.generated_from',
                    DB::raw('Round(business_premiss_assessments.transaction_amount,2) as transaction_amount'),
                    DB::raw('Round(business_premiss_assessments.amount_paid,2) as amount_paid'),
                    'business_premiss_assessments.year',
                    DB::raw('Round(business_premiss_assessments.balance,2) as balance'),
                    'business_premiss_assessments.business_premise_assessment_id',
                    'business_premiss_assessments.payment_status',
                    'business_premiss_assessments.status',
                    'business_premiss_assessments.taxpayer_id',
                    'business_premiss_assessments.date_generated',
                    'business_premiss_assessments.amount_to_pay_as_tax as tax_amount',
                    'corporates.company_name as corporate_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'individuals.first_name as individual_first_name',
                    'individuals.surname as individual_surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    'businesses.business_name',
                    "invoices.invoice_number",
                    DB::raw("Round(invoices.amount_due,2) as amount_due"),
                )
                ->groupBy('business_premiss_assessments.business_premise_assessment_id')
                ->orderBy('business_premiss_assessments.created_at', 'desc');


            if ($request->per_page) {
                $landUseChargeAssessments = $landUseChargeAssessments->paginate((int)$request->per_page);
            } else {
                $landUseChargeAssessments =  $landUseChargeAssessments->get();
            }
            if (count($landUseChargeAssessments) > 0) {
                $responseMessage = "Business Premise Assessment records  found";
            } else {
                $responseMessage = "No record was found";
            }
            $status = true;
            $responseData = $landUseChargeAssessments;
        } catch (Throwable $ex) {
            DB::rollback();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#getBusinessPremiseAssessmentLists'));
        return $res;
    }
/**
 * This will return all businesses that does not have renewal assessment generated for them
 * @return $responseData
 */
    public function getBusinessesForBulkAssessmentGeneration(Request $request)
    {
        $responseMessage = '';
        $responseData =null;
        $status = false;
        $query =[];
        $user = User::find(auth()->id());

        $year = $request->year;


        if($user->actingForRevenue()){
            $query = array_merge($query,[
                'business_premiss_assessment_records.tax_office_id' => $user->tax_office_id
            ]);

        }elseif($user->actingForIndividual()){
            $individual = Individual::find($user->individual_id);
            $query = array_merge($query,['taxpayer_id'=>$individual->taxpayer_id]);
        }elseif($user->actingForCorporate()){
            $corporate = Corporate::find($user->corporate_id);
            $query = array_merge($query,['taxpayer_id'=>$corporate->taxpayer_id]);
        }

        $renewal = self::RENEWAL;

        $renewalAssessmentIDs = DB::table('business_premiss_assessment_records')
        ->where(['transaction_type'=>$renewal])
        ->where('year','=',$year)->get();
        $businessIDs =[];
        $assessmentIDs =[];
        foreach($renewalAssessmentIDs as $assessment){
           array_push($assessmentIDs, $assessment->id);
           array_push($businessIDs, $assessment->business_id);
        }
        $registrationBusinessIDs = BusinessPremissAssessmentRecord::where([
            'transaction_type' => self::REGISTRATION
        ])->whereIn('business_premiss_assessment_records.business_id',$businessIDs)->pluck('business_id');
        // return $renewalAssessmentIDs;
        $eligibles = DB::table('business_premiss_assessment_records')
        ->leftJoin('businesses','businesses.id','=','business_premiss_assessment_records.business_id')
        ->leftJoin('business_operations','business_operations.id','businesses.business_operation')
        ->where($query)
        ->where(['business_premiss_assessment_records.transaction_type'=> self::REGISTRATION])
        ->where('business_premiss_assessment_records.year','<',$year)
        ->where(function($q) use ($assessmentIDs,$registrationBusinessIDs){
            $q->whereNotIn('business_premiss_assessment_records.id',$assessmentIDs)
            ->whereNotIn('business_premiss_assessment_records.business_id',$registrationBusinessIDs);
        })
        ->select(
        'business_name',
        'business_premise',
        'business_size',
        'business_premiss_assessment_records.*',
        'transaction_type',
        'business_operations.name as business_operation'
        );


        if($request->per_page){
            $eligibles = $eligibles->paginate((int) $request->per_page);
        }else{
            $eligibles = $eligibles->get();
        }

        if(count($eligibles) >0){
            $status = true;
            $responseMessage = "Record was found";
        }else{ $responseMessage="No business is eligible for bulk assessment operation for the selected year $year"; }

        $responseData= $eligibles;

        return [
            'data' => $responseData,
            'message' => $responseMessage,
            'status' => $status
        ];
    }
/**
 * @return $this->getBusinessesForBulkAssessmentGeneration
 */
    public function businessesForBulkAssessment(Request $request)
    {
        $responseData = null;
        $error = null;
        $status=false;
        $responseMessage= '';
        $request->validate([
            'year' => ['required','date_format:Y']
        ]);

        try{
            $businesses = $this->getBusinessesForBulkAssessmentGeneration($request);

            $responseData = $businesses['data'];
            $responseMessage = $businesses['message'];
            $status = $businesses['status'];
        }catch (Throwable $ex) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseAssessmentController#getBusinessesForBulkAssessmentGeneration'));
        return $res;
    }

    public function generateBusinessPremiseBulkAssessment(GenerateBusinessPremiseBulkAssessmentRequest $request)
    {
        $status = false;
        $error = null;
        $responseMessage ='';
        $responseData = null;

        $assesmentCount =0;
        $assessmentRecordData = [];
        DB::beginTransaction();
        try{
            $businessPremiseAssessments =[];
            $user = User::find(auth()->id());
            // Check who is logged in
            $generatedFrom = self::ADMINPORTAL;
            if ($user->actingForCorporate()) {
                $generatedFrom = self::SELFPORTAL;
            } elseif($user->actingForIndividual()) {
                $generatedFrom = self::SELFPORTAL;

            }

            $businesses = $this->getBusinessesForBulkAssessmentGeneration($request);

            $businessestatus = $businesses['status'];
            $data = $businesses['data'];
            // Make sure there is at least one business to generate assessment for
            if($businessestatus == false || count($data) < 1){
                $responseMessage = $businesses['message'];
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessPremiseBulkAssessment'));
                return $res;
            }
            // If there is business, we can proceed to loop through the businesses and run all the needed queries
            foreach($data as $businessData){
                $businessPremiseAssessmentID = TokenGenerator::makeBusinessPremiseID();

                $taxpayerID = $businessData->taxpayer_id;

                $request->merge([
                    'taxpayer_id' => $taxpayerID,
                    'business_id'=>$businessData->business_id,
                    'transaction_type'=>self::RENEWAL
                ]);

                // Make sure that we have data to generate assessment with
                $assessmentTypeData = self::getBusinessPremiseAssessmentType($request);

                if($assessmentTypeData['status'] != true){
                    $status = $assessmentTypeData['status'];
                    $responseMessage = $assessmentTypeData['message'];
                    $responseMessage .= " for the information supplied for this business  $businessData->business_name";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessPremiseBulkAssessment'));
                    return response()->json($res);
                }

                if($this->UserIsGeneratingRenewalAssessmentForYearsBeforeRegistrationAssessment($request)==true){
                    $responseMessage = " The year selected can't be below the year registration assessment was done for this business  $businessData->business_name";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessPremiseBulkAssessment'));
                    return response()->json($res);
                }

                $transactionAmount = $assessmentTypeData['data']['transaction_amount'];

                $taxpayer_id = $request->taxpayer_id;
                $transactionAmount = $assessmentTypeData['data']['transaction_amount'];
                $amountPaid = 0;
                $balance = $transactionAmount - $amountPaid;//doing this for clarity sake
                $assessmentTypeID = $assessmentTypeData['data']['id'];
                $transactiontype = $assessmentTypeData['data']['transaction_type'];
                $taxpayerName =  '';
                $taxpayer =null;
                if(substr($taxpayer_id,0,3) == "IND"){
                    $taxpayer = Individual::where(['taxpayer_id'=>$taxpayer_id])->first();
                    $taxpayerName = $taxpayer->surname . " " . $taxpayer->first_name;
                 }
                 if(substr($taxpayer_id,0,3) == "CMP"){
                    $taxpayer = Corporate::where(['taxpayer_id'=>$taxpayer_id])->first();
                    $taxpayerName = $taxpayer->company_name;
                 }
                $assessmentRecordData= array_merge($assessmentRecordData, [
                    "taxpayer_id" => $taxpayer_id,
                    'year' => $request->year,
                    "business_premise_assessment_id" => $businessPremiseAssessmentID,
                    'business_id' => $request->business_id,
                    'transaction_amount' => $transactionAmount,
                    'tax_base_amount' => $transactionAmount,
                    'transaction_type' => $transactiontype,
                    'business_premise_assessment_type_id' => $assessmentTypeID,
                    "tax_office_id" => $user->tax_office_id,
                ]);
                $assessmentData= array_merge($assessmentRecordData, [
                    "tax_office_id" => $user->tax_office_id,
                    'created_by_app_id'=>$user->application_id,
                    'generated_from' => $generatedFrom,
                    'date_generated' => Carbon::now()->format('Y-m-d'),
                    'amount_paid' => $amountPaid,
                    'balance' => $balance,
                    'amount_to_pay_as_tax' => $transactionAmount
                ]);

                $assessments = BusinessPremissAssessment::create($assessmentData);
                $assessmentRecords = BusinessPremissAssessmentRecord::create($assessmentRecordData);
                $assesmentCount ++;
                if($assessments && $assessmentRecords){
                    if($assesmentCount > 1) $records = " Records ";
                    else $records = " Record ";
                    $status = true;
                    $responseMessage = "$assesmentCount Assessment $records generated successfully";
                    DB::commit();
                    SmsUtils::sendMailAndSMS($assessments,$taxpayerName,$taxpayer,'business_premise_assessment_id',"Business Premise Assessment");
                }else{
                    $responseMessage = "Could not create assessment. Please retry";
                    DB::rollBack();
                }

                $assessments->assessmentRecords = $assessmentRecords;
                $businessPremiseAssessments = $assessments;
            }//foreach loop ends here
            if(!$user->actingForIndividual()){
                TimelineService::createTimeLineActivities("Generate Business Premise Bulk Assessment");
            }
            $responseData = $businessPremiseAssessments;
        }catch (Throwable $ex) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseDependencyController#generateBusinessPremiseBulkAssessment'));
        return $res;
    }

    public function getBusinessPremiseAssessmentRecords(Request $request,$id)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = true;
        $businessPremiseAssessment = null;
        $assessmentRecords = null;

        $query = [];
        $corporateTaxPayerQuery = [];
        $individualTaxPayerQuery = [];

        try {

            $query[] = ['business_premiss_assessments.id', '=', $id];

            $businessPremiseAssessment = DB::table('business_premiss_assessments')
                ->leftJoin('invoices', 'invoices.business_premise_assessment_id', '=', 'business_premiss_assessments.id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'business_premiss_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'business_premiss_assessments.taxpayer_id')

                ->where($query)
                ->select(
                    'business_premiss_assessments.id',
                    'business_premiss_assessments.created_by_app_id',
                    'business_premiss_assessments.generated_from',
                    'business_premiss_assessments.date_generated',
                    DB::raw('Round(business_premiss_assessments.transaction_amount,2) as transaction_amount'),
                    DB::raw('Round(business_premiss_assessments.amount_paid,2) as amount_paid'),
                    'business_premiss_assessments.year',
                    DB::raw('Round(business_premiss_assessments.balance,2) as balance'),
                    'business_premiss_assessments.business_premise_assessment_id',
                    'business_premiss_assessments.payment_status',
                    'business_premiss_assessments.status',
                    'business_premiss_assessments.taxpayer_id',
                    'amount_to_pay_as_tax as tax_amount',
                    'invoices.id AS invoice_id',
                    'invoices.invoice_number',
                    DB::raw('Round(invoices.amount_due,2) as invoice_amount_due'),
                    DB::raw('Round(invoices.amount_paid,2) as invoice_amount_paid'),
                    'business_premiss_assessments.payment_status',
                )->first();

            if ($businessPremiseAssessment) {
                $corporateTaxPayerQuery[] = ['corporates.taxpayer_id', '=', $businessPremiseAssessment->taxpayer_id];
                $individualTaxPayerQuery[] = ['individuals.taxpayer_id', '=', $businessPremiseAssessment->taxpayer_id];

                $corporateTaxPayer =  DB::table('corporates')
                    ->where($corporateTaxPayerQuery)
                    ->select(
                        'corporates.company_name as taxpayer_name',
                        'corporates.taxpayer_id',
                        'corporates.phone',
                        'corporates.contact_address',
                    )
                    ->first();

                $individualTaxPayer =  DB::table('individuals')
                    ->where($individualTaxPayerQuery)
                    ->select(
                        'individuals.first_name as taxpayer_first_name',
                        'individuals.surname as taxpayer_surname',
                        'individuals.taxpayer_id',
                        'individuals.phone',
                        'individuals.home_address',
                    )
                    ->first();

                $assessmentRecords = DB::table('business_premiss_assessment_records')
                    ->where(['business_premise_assessment_id' => $businessPremiseAssessment->business_premise_assessment_id])
                    ->select(
                        "business_premiss_assessment_records.id",
                        "business_premiss_assessment_records.business_premise_assessment_id",
                        "business_premiss_assessment_records.year",
                        "business_premiss_assessment_records.transaction_amount",
                        "business_premiss_assessment_records.tax_base_amount as amount_assessed",
                        "business_premiss_assessment_records.transaction_type",
                    )->get();
            }

            if ($businessPremiseAssessment && $assessmentRecords) {
                $businessPremiseAssessment->corporate = $corporateTaxPayer;
                $businessPremiseAssessment->individual = $individualTaxPayer;
                $businessPremiseAssessment->assessment_records = $assessmentRecords;
                $businessPremiseAssessment->invoice = Invoice::where(['business_premise_assessment_id' =>$businessPremiseAssessment->id])->first();
                $responseData = $businessPremiseAssessment;
                $status = true;
                $responseMessage = "Assessment details found";
            } else {
                $responseMessage = "No record was found";
            }
        } catch (Throwable $ex) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'BusinessPremiseAssessmentController#getAssessmentRecords'));
        return $res;
    }

    /**
     * This will help prevent users from generating renewal assessment for those years older than the year registration assessment was generated against a business
     */
    public function UserIsGeneratingRenewalAssessmentForYearsBeforeRegistrationAssessment($request):bool
    {
      $year = $request->year; //The year they want to generate assessment for

      $assessmentRecord =  BusinessPremissAssessmentRecord::where([
          "business_id" => $request->business_id,
          'taxpayer_id' => $request->taxpayer_id,
          "transaction_type" => self::REGISTRATION
      ])->first();

      if($assessmentRecord AND $assessmentRecord->year > $year){
       return true;
      }else{
          return false;
      }
    }
}

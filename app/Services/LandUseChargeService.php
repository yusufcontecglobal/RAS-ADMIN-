<?php

namespace App\Services;

use App\Http\Requests\ApproveLandUseChargeObjectionRequest;
use App\Http\Requests\GenerateLandUseChargeAssessmentRequest;
use App\Http\Requests\LandUseChargeObjectionRequest;
use App\Models\AssetZone;
use App\Models\Corporate;
use App\Models\FileUploadAppeal;
use App\Models\GroundPropertOccupancyForLandUseChargeAssessment;
use App\Models\Individual;
use App\Models\InviteAppeal;
use App\Models\Invoice;
use App\Models\Land;
use App\Models\LandAllocationType;
use App\Models\LandOccupancy;
use App\Models\LandPurpose;
use App\Models\LandUseChargeAssessment;
use App\Models\LandUseChargeAssessmentAppeal;
use App\Models\LandUseChargeAssessmentAppealComment;
use App\Models\LandUseChargeAssessmentRecord;
use App\Models\LandUseChargeAssessmentType;
use App\Models\LandUseChargeAssessmentUpdate;
use App\Models\StampDutyAssessment;
use App\Models\StampdutyAssessmentAppeal;
use App\Rules\ExistInIndOrCmp;
use App\User;
use Hamcrest\Type\IsBoolean;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class LandUseChargeService{
    public const ADMINPORTAL = 'Admin portal';
    public const SELFPORTAL = 'Self portal';
    public const CERTIFICATEOFOCCUPANCY = "Certificate of Occupancy";
    public const GROUNDRENT = "Ground Rent";
    public const PROPERTYTAX = "Property Tax";
    public const FIX = "Fixed";
    public const VARAIBLE = "Variable";
    public const DEPENDENT = "Dependent";
    public const ONEOFF = "One-Off";
    public const YEARLY = "yearly";
    public const RECURRENT = "Recurrent";
    public const  TENAMENTRATE = 'Tenament Rate';
        
    public function generateLandUseChargeAssessment(GenerateLandUseChargeAssessmentRequest $request)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;
        $generatedFrom="";
        $user = User::find(auth()->id());
        $createdByAppID = $user->application_id;
        if ($user->actingForCorporate()) {
            $corporate = Corporate::find($user->corporate_id);
            $request->merge(['taxpayer_id' => $corporate->taxpayer_id]);
            $generatedFrom = self::SELFPORTAL;
        } elseif ($user->actingForIndividual()) {
            $individual = Individual::find($user->individual_id);
            $request->merge(['taxpayer_id' => $individual->taxpayer_id]);
            $generatedFrom = self::SELFPORTAL;
            
        } elseif($user->actingForRevenue()) {
            $request->validate(
                [
                    'taxpayer_id' => ['required', 'string', new ExistInIndOrCmp],
                ],
            );
            $generatedFrom = self::ADMINPORTAL;
        }
        
        $assessmentType = null;
        $taxBaseAmount = 0;//Amount to pay as tax after all calculations have been done
        $transactionAmount = 0;//All the transactions sumed up together will make up this
        $landInformation = Land::find($request->land_id);
        $taxpayer_id = $request->taxpayer_id;
        $year  = $request->year;
        DB::beginTransaction();
        try{
            $landUseChargeAssessmentID = TokenGenerator::makeLandUseChargeID();
            $totalTaxBaseAmount =0;
            $transactionAmount = 0;
           
            if(self::getTaxpayerInformation($taxpayer_id) == null){
                $responseMessage = "The taxpayer ID:$taxpayer_id supplied does not exist in our system";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#generateLandUseChargeAssessment'));
                return $res;
            }

            foreach ($request->assessment_array as $assessments) {
                $assessmentType = LandUseChargeAssessmentType::find($assessments['assessment_type_id']);
                $assessmentRecordsData = [  
                    'land_use_charge_assessment_type_id' => $assessmentType->id,
                    'land_use_charge_assessment_id' => $landUseChargeAssessmentID,
                    "assessment_year" => $year,
                    "taxpayer_id" => $taxpayer_id,
                    'land_id' => $landInformation->id,
                ];

                // Check if the assessment types selected has type one off and return an error response
                if($assessmentType->frequency == self::ONEOFF){
                  if(self::assessmentHasBeenGeneratedForOneOffAssessmentType($assessmentType->id, $taxpayer_id,$landInformation->id)){
                    $responseMessage = "You can only generate assessment for $assessmentType->land_rate_type assessment of type $assessmentType->computation_type whose frequency is $assessmentType->frequency once";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#generateLandUseChargeAssessment'));
                    return $res;
                  }
                }
                // Check if the assessment frequency should be yealy only
                if($assessmentType->frequency == self::YEARLY){
                  if(self::assessmentHasBeenGeneratedForOneOffAssessmentType($assessmentType->id, $taxpayer_id, $landInformation->id, $year)){
                    $responseMessage = "You can only generate assessment for $assessmentType->land_rate_type assessment of type $assessmentType->computation_type whose frequency is $assessmentType->frequency once in a year";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#generateLandUseChargeAssessment'));
                    return $res;
                  }
                }
            
                if($assessmentType->computation_type == self::VARAIBLE){

                    if($assessments['amount'] < 10){
                        $responseMessage = "Amount assessed can not be less than ₦10 for assessment of type  
                         '$assessmentType->land_rate_type' ";
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#generateLandUseChargeAssessment'));
                        return $res;
                    }
                   
                    $userImputedAmount = $assessments['amount'];
                    
                    $taxBaseAmount = $this->calculateAssessmentAmountForVariableAssessmentType($assessmentType,$userImputedAmount);//amount to be taxed
                   
                    $assessmentRecordsData['tax_base_amount']  = round($taxBaseAmount,2);
                    $assessmentRecordsData['balance']  = round($taxBaseAmount,2);
                   
                    $assessmentRecordsData['transaction_amount'] = round($userImputedAmount,2);
                   
                   $totalTaxBaseAmount += $taxBaseAmount;
                   
                   $transactionAmount += $userImputedAmount;
                }//variable ends here
                
                elseif($assessmentType->computation_type == self::DEPENDENT){
                    if($assessmentType->land_rate_type == self::PROPERTYTAX){
                        if($assessments['amount'] < 10){
                            $responseMessage = "Tax Base Amount assessed can not be less than ₦10 for assessment of type  
                             '$assessmentType->land_rate_type' ";
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#generateLandUseChargeAssessment'));
                            return $res;
                        }
                        $userImputedAmount = $assessments['amount'];
                        $taxBaseAmount = self::calculateAssessmentForPROPERTYTAX($landInformation, $assessmentType->id, $userImputedAmount);
                        $assessmentRecordsData['tax_base_amount']  = round($taxBaseAmount,2);
                        $assessmentRecordsData['balance']  = round($taxBaseAmount,2);
                        $assessmentRecordsData['transaction_amount'] = round($userImputedAmount,2);
                        $totalTaxBaseAmount += $taxBaseAmount;
                        $transactionAmount += $userImputedAmount;
                    }
                    elseif($assessmentType->land_rate_type == self::TENAMENTRATE){
                        if($assessments['amount'] < 10){
                            $responseMessage = "Tax Base Amount assessed can not be less than ₦10 for assessment of type  
                             '$assessmentType->land_rate_type' ";
                            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#generateLandUseChargeAssessment'));
                            return $res;
                        }
                        $userImputedAmount = $assessments['amount'];
                        $taxBaseAmount = self::calculateAssessmentForPropertyTax($landInformation, $assessmentType->id, $userImputedAmount);
                        $assessmentRecordsData['tax_base_amount']  = round($taxBaseAmount,2);
                        $assessmentRecordsData['balance']  = round($taxBaseAmount,2);
                        $assessmentRecordsData['transaction_amount'] = round($userImputedAmount,2);
                        $totalTaxBaseAmount += $taxBaseAmount;
                        $transactionAmount += $userImputedAmount;

                    }
                    elseif($assessmentType->land_rate_type == self::GROUNDRENT){

                        $taxBaseAmount = self::calculateAssessmentForGrondRent($landInformation, $assessmentType->id);
                        $assessmentRecordsData['tax_base_amount']  = round($taxBaseAmount,2);
                        $assessmentRecordsData['balance']  = round($taxBaseAmount,2);
                        $assessmentRecordsData['transaction_amount'] = round($taxBaseAmount,2);
                        $totalTaxBaseAmount += $taxBaseAmount;
                        $transactionAmount += $taxBaseAmount;

                    }
                    elseif($assessmentType->land_rate_type == self::CERTIFICATEOFOCCUPANCY){
                        $taxBaseAmount = self::calculateAssessmentForCOfO($landInformation, $assessmentType->id);
                        $assessmentRecordsData['tax_base_amount']  = round($taxBaseAmount,2);
                        $assessmentRecordsData['balance']  = round($taxBaseAmount,2);
                        $assessmentRecordsData['transaction_amount'] = round($taxBaseAmount,2);
                        $totalTaxBaseAmount += $taxBaseAmount;
                        $transactionAmount += $taxBaseAmount;
                  }
                }//Dependent ends here 

               else if($assessmentType->computation_type == self::FIX){
                    $taxBaseAmount = $assessmentType->rate;
                    $assessmentRecordsData['tax_base_amount']  =round($taxBaseAmount,2);
                    $assessmentRecordsData['balance']  =round($taxBaseAmount,2);
                    $assessmentRecordsData['transaction_amount'] = round($taxBaseAmount,2);
                    $totalTaxBaseAmount += $taxBaseAmount;
                    $transactionAmount += $taxBaseAmount;
                }
            //No need repeating the process let just check if this is for objection approval     
                $assessmentRecords[] = LandUseChargeAssessmentRecord::create($assessmentRecordsData);
            }//foreach loop ends here
          
            $amountPaid = 0;
            $totalTransactionAmount = $transactionAmount;

            $balance = $totalTaxBaseAmount - $amountPaid;

            $data = [
                'transaction_amount' => round($totalTransactionAmount,2), //This amount was calculated from the loop above
                "created_by_app_id" => $createdByAppID,
                "generated_from" => $generatedFrom,
                'date_generated' => now()->format('Y-m-d'),
                'taxpayer_id' => $taxpayer_id,
                'land_use_charge_assessment_id' => $landUseChargeAssessmentID,
                'balance' => round($balance,2),
                'amount_paid' =>  round($amountPaid,2),
                'tax_office_id' => $user->tax_office_id,
                'land_id' => $landInformation->id,
                'assessment_year' => $year,
                'amount_to_pay_as_tax' => round($totalTaxBaseAmount,2),// This amount was calculated from the loop above
            ];

            $assessment = LandUseChargeAssessment::create($data);
            if ($assessment) {
                DB::commit();
                $assessment->assessmentRecords = $assessmentRecords;
                $responseData = $assessment;

                //SEND SMS AND EMAIL NOTIFICATION
                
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
                
                SmsUtils::sendMailAndSMS($assessment,$taxpayerName,$taxpayer,'land_use_charge_assessment_id','Land Use Charge Assessment');
                TimelineService::createTimeLineActivities("Generate Land Use Charge Assessment");
                $status = true;
                $responseMessage = "Assessment generated successfully";
            } else {
                DB::rollBack();
                $responseMessage = "Could not generate Assessment for this transaction. Please try again";
            }

        }catch(Throwable $ex){
            DB::rollback();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#generateAssessment'));
        return $res;
    }

    public static function getTaxpayerInformation($taxpayer_id)
    {
        $taxpayer = null;
        if(substr($taxpayer_id,0,3) == "IND"){
            $taxpayer = Individual::where(['taxpayer_id'=>$taxpayer_id])->first();
          }elseif(substr($taxpayer_id,0,3) == "CMP"){
              $taxpayer = Corporate::where(['taxpayer_id'=>$taxpayer_id])->first();
          }
        return $taxpayer;
    }

    public static function calculateAssessmentForCOfO($landInformation,$assessment_type_id)
    {
        
         $zoneCode = AssetZone::find($landInformation->zone_code_id);
         $landAllocationType = LandAllocationType::find($landInformation->land_allocation_type_id);
         $landOccupancyType = LandOccupancy::find($landInformation->land_occupancy_type_id);
         $landPurpose = LandPurpose::find($landInformation->land_purpose_id);
        $assessmentType = LandUseChargeAssessmentType::find($assessment_type_id);

        $groundPropertyOccupancyData = GroundPropertOccupancyForLandUseChargeAssessment::where(
            [
                "occupancy_type" => $landOccupancyType->occupancy,
                "zone_code" => $zoneCode->zone_code,
                "allocation_type" => $landAllocationType->land_allocation_type,
                'land_purpose' => $landPurpose->purpose,
                'assessment_type' => $assessmentType->land_rate_type
            ]
        )->first();
        
        $purposeRate = $groundPropertyOccupancyData->purpose_rate / 100;
        $zoneRate = $groundPropertyOccupancyData->zone_rate / 100;
        $stateAllocationRate = $groundPropertyOccupancyData->state_allocation_rate / 100;
        $landMearsument = $landInformation->land_measurement;
        $purposeAmount = $purposeRate * $landMearsument;
        $allocationAmount = $purposeAmount * $stateAllocationRate;
        $zoneAmount = $purposeAmount * $zoneRate;
        $sumOfTaxes = $purposeAmount + $allocationAmount + $zoneAmount;
        return $sumOfTaxes;

    }
    public static function calculateAssessmentForLandUseCharge($landInformation, $assessment_type_id, $taxAmount)
    {
         $query=[];

         $zoneCode = AssetZone::find($landInformation->zone_code_id);
         $landAllocationType = LandAllocationType::find($landInformation->land_allocation_type_id);
         $landOccupancyType = LandOccupancy::find($landInformation->land_occupancy_type_id);
         $landPurpose = LandPurpose::find($landInformation->land_purpose_id);
         $assessmentType = LandUseChargeAssessmentType::find($assessment_type_id);

         $query = array_merge($query,[
             "occupancy_type" => $landOccupancyType->occupancy,
             "zone_code" => $zoneCode->zone_code,
             "allocation_type" => $landAllocationType->land_allocation_type,
             'land_purpose' => $landPurpose->purpose,
             'assessment_type' => $assessmentType->land_rate_type
         ]);

            $groundPropertyOccupancyData = GroundPropertOccupancyForLandUseChargeAssessment::where($query)->first();
            $purposeRate = $groundPropertyOccupancyData->purpose_rate / 100;
            $stateAllocationRate = $groundPropertyOccupancyData->state_allocation_rate / 100;
            $occupancyRate = $groundPropertyOccupancyData->occupancy_rate / 100;
            $landMearsument = $landInformation->land_measurement;      
            $purposeAmount = ($purposeRate * $landMearsument);
            $allocationAmount = ($stateAllocationRate * $purposeAmount);
            $allocationAmount = ($stateAllocationRate * $purposeAmount);
            $grandRent = $purposeAmount + $allocationAmount;
            $propertyTax = $taxAmount * $occupancyRate;
            $tenamentTax = ($propertyTax * 50)/100;
            $landUseCharge = $grandRent + $propertyTax + $tenamentTax;
            return $landUseCharge;
    }
    // public static function calculateAssessmentTenamentRate($landInformation, $assessment_type_id, $taxAmount)
    // {
    //      $query=[];

    //      $zoneCode = AssetZone::find($landInformation->zone_code_id);
    //      $landAllocationType = LandAllocationType::find($landInformation->land_allocation_type_id);
    //      $landOccupancyType = LandOccupancy::find($landInformation->land_occupancy_type_id);
    //      $landPurpose = LandPurpose::find($landInformation->land_purpose_id);
    //      $assessmentType = LandUseChargeAssessmentType::find($assessment_type_id);

    //      $query = array_merge($query,[
    //          "occupancy_type" => $landOccupancyType->occupancy,
    //          "zone_code" => $zoneCode->zone_code,
    //          "allocation_type" => $landAllocationType->land_allocation_type,
    //          'land_purpose' => $landPurpose->purpose,
    //          'assessment_type' => $assessmentType->land_rate_type
    //      ]);

    //         $groundPropertyOccupancyData = GroundPropertOccupancyForLandUseChargeAssessment::where($query)->first();
    //         $occupancyRate = $groundPropertyOccupancyData->occupancy_rate / 100;
    //         $propertyTax = $taxAmount * $occupancyRate;
    //         $tenamentTax = ($propertyTax * 50)/100;
    //         return $tenamentTax;
    // }
    public static function calculateAssessmentForGrondRent($landInformation, $assessment_type_id)
    {
         $query=[];

         $zoneCode = AssetZone::find($landInformation->zone_code_id);
         $landAllocationType = LandAllocationType::find($landInformation->land_allocation_type_id);
         $landOccupancyType = LandOccupancy::find($landInformation->land_occupancy_type_id);
         $landPurpose = LandPurpose::find($landInformation->land_purpose_id);
         $assessmentType = LandUseChargeAssessmentType::find($assessment_type_id);

         $query = array_merge($query,[
             "occupancy_type" => $landOccupancyType->occupancy,
             "zone_code" => $zoneCode->zone_code,
             "allocation_type" => $landAllocationType->land_allocation_type,
             'land_purpose' => $landPurpose->purpose,
             'assessment_type' => $assessmentType->land_rate_type
         ]);

            $groundPropertyOccupancyData = GroundPropertOccupancyForLandUseChargeAssessment::where($query)->first();
            $purposeRate = $groundPropertyOccupancyData->purpose_rate / 100;
            $stateAllocationRate = $groundPropertyOccupancyData->state_allocation_rate / 100;
            $landMearsument = $landInformation->land_measurement;      
            $purposeAmount = ($purposeRate * $landMearsument);
            $allocationAmount = ($stateAllocationRate * $purposeAmount);
            $groundRent = $purposeAmount + $allocationAmount;
            return $groundRent;
    }
    public static function calculateAssessmentForPropertyTax($landInformation, $assessment_type_id, $taxAmount)
    {
         $query=[];

         $zoneCode = AssetZone::find($landInformation->zone_code_id);
         $landAllocationType = LandAllocationType::find($landInformation->land_allocation_type_id);
         $landOccupancyType = LandOccupancy::find($landInformation->land_occupancy_type_id);
         $landPurpose = LandPurpose::find($landInformation->land_purpose_id);
         $assessmentType = LandUseChargeAssessmentType::find($assessment_type_id);

         //  No records for Tenament Rate assessment type in the GroundPropertOccupancyForLandUseChargeAssessment model, because of this will use the record for Property Tax and just 50% from the value arrived at
        if($assessmentType->land_rate_type == self::TENAMENTRATE){
            $assessmentType->land_rate_type = self::PROPERTYTAX;
        }

         $query = array_merge($query,[
             "occupancy_type" => $landOccupancyType->occupancy,
             "zone_code" => $zoneCode->zone_code,
             "allocation_type" => $landAllocationType->land_allocation_type,
             'land_purpose' => $landPurpose->purpose,
             'assessment_type' => $assessmentType->land_rate_type
         ]);

            $groundPropertyOccupancyData = GroundPropertOccupancyForLandUseChargeAssessment::where($query)->first();
            $occupancyRate = $groundPropertyOccupancyData->occupancy_rate / 100;
            $taxBaseAmount = $taxAmount * $occupancyRate;
            if($assessmentType->land_rate_type == self::TENAMENTRATE){
                $taxBaseAmount = (50/100) * $taxBaseAmount;
            }
            return $taxBaseAmount;
    }
   public function calculateAssessmentAmountForVariableAssessmentType($assessmentType, $amount)
   {
         $assessmentRate = $assessmentType->rate / 100;
         $amountToBeAssessd = ($assessmentRate * $amount);
         return $amountToBeAssessd;
   }

   public static function getTaxpayerInfo($taxpayer_id)
   {
        $taxpayerIdPrefix = substr($taxpayer_id, 0, 3);
        $indCorpTaxPayer = null;
        $taxpayerData=null;
        if ($taxpayerIdPrefix == "IND") {

            $indCorpTaxPayer = Individual::where('taxpayer_id', $taxpayer_id)->first();
            $taxpayerData = ['name'=> $indCorpTaxPayer->surname . " " . $indCorpTaxPayer->first_name, 'phone'=> $indCorpTaxPayer->phone, 'email' => $indCorpTaxPayer->email];
        } else {
            $indCorpTaxPayer = Corporate::where('taxpayer_id', $taxpayer_id)->first();
            $taxpayerData = ['name'=> $indCorpTaxPayer->surname . " " . $indCorpTaxPayer->first_name, 'phone'=> $indCorpTaxPayer->phone, 'email' => $indCorpTaxPayer->email];
        }
        return $taxpayerData;
   }

   public static function assessmentHasBeenGeneratedForOneOffAssessmentType($assessment_type_id, $taxpayer_id, $land_id, $year=null):bool
   {
    $assessmentRecord =null;
        $query=[
            'taxpayer_id' => $taxpayer_id,
            'land_use_charge_assessment_type_id' => $assessment_type_id,
            'land_id' => $land_id,
        ];
        if($year){
            $query = array_merge($query,['assessment_year'=>$year]);
        }
        $assessmentRecord = LandUseChargeAssessmentRecord::where($query)->first();

        if(!is_null($assessmentRecord)){
            return true;
        }else{
          return false;
        }
   }

   /**
    * This method will return those information that the frontend will to calculate tax value when assessment type is either Property Tax or Ground Rent.
    */

    public function CalculateTaxValueByTheFrontEndWhenAssessmentTypeIsEitherTenamentRateOrPropertyTax($landInformation,$assessment_type_id)
    {
        $query=[];

         $zoneCode = AssetZone::find($landInformation->zone_code_id);
         $landAllocationType = LandAllocationType::find($landInformation->land_allocation_type_id);
         $landOccupancyType = LandOccupancy::find($landInformation->land_occupancy_type_id);
         $landPurpose = LandPurpose::find($landInformation->land_purpose_id);
         $assessmentType = LandUseChargeAssessmentType::find($assessment_type_id);

        //  No records for Tenament Rate assessment type in the GroundPropertOccupancyForLandUseChargeAssessment model, because of this will use the record for Property Tax and just 50% from the value arrived at
        if($assessmentType->land_rate_type == self::TENAMENTRATE){
            $assessmentType->land_rate_type = self::PROPERTYTAX;
        }
        
         $query = array_merge($query,[
             "occupancy_type" => $landOccupancyType->occupancy,
             "zone_code" => $zoneCode->zone_code,
             "allocation_type" => $landAllocationType->land_allocation_type,
             'land_purpose' => $landPurpose->purpose,
             'assessment_type' => $assessmentType->land_rate_type
         ]);

            $groundPropertyOccupancyData = GroundPropertOccupancyForLandUseChargeAssessment::where($query)->first();
            $occupancyRate = $groundPropertyOccupancyData->occupancy_rate / 100;               
            $tenamentRate = ($occupancyRate) * (50/100);
            return [
                'tenament_rate' =>$tenamentRate,   'property_tax_rate' => $occupancyRate
            ];
    }

  /**
   * This method will return all land use charge assessment records as it pertains to a taxpayer for self portal and by tax_office for admin portal
   */

   public function getLandUseChargeAssessmentlist(Request $request)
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
            $query[] = [['land_use_charge_assessments.tax_office_id' => $user->tax_office_id]];
        } elseif ($user->actingForCorporate()) {
            $taxpayer = Corporate::find($user->corporate_id);
            $query[] = [['land_use_charge_assessments.taxpayer_id' => $taxpayer->taxpayer_id]];
        } elseif ($user->actingForIndividual()) {
            $taxpayer = Individual::find($user->individual_id);
            $query[] = [['land_use_charge_assessments.taxpayer_id' => $taxpayer->taxpayer_id]];
        }
        $assessmentColEqualsData = $request->validate([
            'taxpayer_id' => 'nullable|string',
            'created_by_app_id' => 'nullable|integer',
            'assessment_year' => "nullable|date_format:Y"
        ]);

        $taxpayerColLikeData = $request->validate([
            'taxpayer_name' => 'nullable|string', //company_name, first_name, surname
        ]);

        foreach ($assessmentColEqualsData as $safeTableCol => $userInput) {
            if ($userInput === null) continue;
            $query = array_merge($query, [
                ['land_use_charge_assessments.' . $safeTableCol, '=', $userInput]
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
            $landUseChargeAssessments = DB::table('land_use_charge_assessments')
                ->leftJoin('invoices', 'invoices.land_use_charge_assessment_id', '=', 'land_use_charge_assessments.id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'land_use_charge_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'land_use_charge_assessments.taxpayer_id')
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'land_use_charge_assessments.id',
                    'land_use_charge_assessments.created_by_app_id',
                    'land_use_charge_assessments.generated_from',
                    DB::raw('Round(land_use_charge_assessments.transaction_amount,2) as transaction_amount'),
                    DB::raw('Round(land_use_charge_assessments.amount_paid,2) as amount_paid'),
                    'land_use_charge_assessments.assessment_year',
                    DB::raw('Round(land_use_charge_assessments.balance,2) as balance'),
                    'land_use_charge_assessments.land_use_charge_assessment_id',
                    'land_use_charge_assessments.payment_status',
                    'land_use_charge_assessments.status',
                    'land_use_charge_assessments.taxpayer_id',
                    'land_use_charge_assessments.date_generated',
                    'land_use_charge_assessments.amount_to_pay_as_tax as tax_amount',
                    'corporates.company_name as corporate_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'individuals.first_name as individual_first_name',
                    'individuals.surname as individual_surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    "invoices.invoice_number",
                    DB::raw("Round(invoices.amount_due,2) as amount_due"),
                )
                ->groupBy('land_use_charge_assessments.land_use_charge_assessment_id')
                ->orderBy('land_use_charge_assessments.created_at', 'desc');


            if ($request->per_page) {
                $landUseChargeAssessments = $landUseChargeAssessments->paginate((int)$request->per_page);
            } else {
                $landUseChargeAssessments =  $landUseChargeAssessments->get();
            }
            if (count($landUseChargeAssessments) > 0) {
                $responseMessage = "Land Use Charge Assessment records  found";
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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#getLandUseChargeAssessmentlist'));
        return $res;
    }

    /**
     * this function will return records details of every assessment. If an assessment has 3 intrument counts for instance,3 records will be returned
     */
    public function getAssessmentRecords(Request $request, $id)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = true;
        $landUseChargeAssessment = null;
        $assessmentRecords = null;
        
        $query = [];
        $corporateTaxPayerQuery = [];
        $individualTaxPayerQuery = [];

        try {

            $query[] = ['land_use_charge_assessments.id', '=', $id];

            $landUseChargeAssessment = DB::table('land_use_charge_assessments')
                ->leftJoin('invoices', 'invoices.land_use_charge_assessment_id', '=', 'land_use_charge_assessments.id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'land_use_charge_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'land_use_charge_assessments.taxpayer_id')

                ->where($query)
                // ->where(['land_use_charge_assessments.id'=>$id])
                ->select(
                    'land_use_charge_assessments.id',
                    'land_use_charge_assessments.created_by_app_id',
                    'land_use_charge_assessments.generated_from',
                    'land_use_charge_assessments.transaction_amount',
                    'land_use_charge_assessments.amount_paid',
                    'land_use_charge_assessments.assessment_year',
                    'land_use_charge_assessments.balance',
                    'land_use_charge_assessments.land_use_charge_assessment_id',
                    'land_use_charge_assessments.payment_status',
                    'land_use_charge_assessments.status',
                    'land_use_charge_assessments.taxpayer_id',
                    'land_use_charge_assessments.date_generated',
                    'land_use_charge_assessments.created_by_app_id',
                    'land_use_charge_assessments.date_generated',
                    'amount_to_pay_as_tax as tax_amount',
                    'invoices.id AS invoice_id',
                    'invoices.invoice_number',
                    'invoices.amount_due as invoice_amount_due',
                    'invoices.amount_paid as invoice_amount_paid',
                    'land_use_charge_assessments.payment_status',
                )->first();

            if ($landUseChargeAssessment) {
                $corporateTaxPayerQuery[] = ['corporates.taxpayer_id', '=', $landUseChargeAssessment->taxpayer_id];
                $individualTaxPayerQuery[] = ['individuals.taxpayer_id', '=', $landUseChargeAssessment->taxpayer_id];
               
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
                //   $assessmentRecords = StampDutyAssessmentRecord::where(['land_use_charge_assessment_id'=>$landUseChargeAssessment->land_use_charge_assessment_id])
                $assessmentRecords = DB::table('land_use_charge_assessment_records')
                    ->where(['land_use_charge_assessment_id' => $landUseChargeAssessment->land_use_charge_assessment_id])
                    ->leftJoin('land_use_charge_assessment_types', 'land_use_charge_assessment_types.id', '=', 'land_use_charge_assessment_records.land_use_charge_assessment_type_id') //join from the instrument types table
                    ->select(
                        "land_use_charge_assessment_records.id",
                        "land_use_charge_assessment_records.land_use_charge_assessment_type_id",
                        "land_use_charge_assessment_records.land_use_charge_assessment_id",
                        "land_use_charge_assessment_records.assessment_year",
                        "land_use_charge_assessment_records.transaction_amount",
                        "land_use_charge_assessment_records.tax_base_amount as amount_assessed",
                        "land_use_charge_assessment_types.frequency",
                        "land_use_charge_assessment_types.rate",
                        "land_use_charge_assessment_types.land_rate_type",
                        "land_use_charge_assessment_types.computation_type",
                    )->get();
            }

            if ($landUseChargeAssessment && $assessmentRecords) {
                $assessmentUpdate = LandUseChargeAssessmentUpdate::where(['land_use_charge_assessment_id' => $landUseChargeAssessment->id])
                    ->get(['id', 'land_use_charge_assessment_amount As revised_assessment', 'land_use_charge_objection_amount as amount_assessed', 'land_use_charge_assessment_objection_date AS date']);
                $landUseChargeAssessment->corporate = $corporateTaxPayer;
                $landUseChargeAssessment->individual = $individualTaxPayer;
                $landUseChargeAssessment->assessment_records = $assessmentRecords;
                $landUseChargeAssessment->assessment_updates = $assessmentUpdate;
                $landUseChargeAssessment->invoice = Invoice::where(['land_use_charge_assessment_id'=> $landUseChargeAssessment->id])->first();
                $responseData = $landUseChargeAssessment; 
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
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#getAssessmentRecords'));
        return $res;
    }

    /**
     *
     * forwar Land Use Charge assessment objection if any
     */
    public function forwardObjection(LandUseChargeObjectionRequest $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $user = User::find(auth()->id());
        // merge the user's taxpayer ID if user is Individual taxpayer
        if ($user->actingForIndividual()) { 
            $individual = Individual::find($user->individual_id);
            $request->merge([
                'taxpayer_id' => $individual->taxpayer_id,
            ]);
        }

        if ($user->actingForCorporate()) {
            $corporate = Corporate::find($user->corporate_id);
            $request->merge([
                'taxpayer_id' => $corporate->taxpayer_id,
            ]);
        }

        if (!$request->submitted) {
            $request->merge([
                'submitted' => false, // avoiding null issues for a boolean col
            ]);
        }

        $data = array_merge($request->validated(),['tax_office_id'=>$user->tax_office_id]);
        $data['taxpayer_id'] = $request->taxpayer_id;

        //Get Land Use Charge Assessment
        $assessment = LandUseChargeAssessment::find($request->land_use_charge_assessment_id);


    // get the appeal, if exists
        $appeal = LandUseChargeAssessmentAppeal::where([
            'land_use_charge_assessment_id' => $request->land_use_charge_assessment_id,
            // 'taxpayer_id' => $request->taxpayer_id,
        ])->first();

        if ($request->taxpayer_id !== $assessment->taxpayer_id) {
            $responseMessage = 'The selected assessment does not belong to the taxpayer.';
        } elseif ($user->tax_office_id != $assessment->tax_office_id) { 
            $responseMessage = 'The assessment  does not belong to your tax office.';
        } elseif ($assessment && $assessment->payment_status == StampDutyAssessment::PAID) { 
            $responseMessage = 'This assessment has already been paid for.';
        } elseif ($appeal && $appeal->submitted) {
            $responseMessage = 'Objection already submitted for the selected assessment.';
        } else {
            $data['user_id'] = $user->id;
            $data['created_by_app_id'] = $user->application_id;

            $appeal = LandUseChargeAssessmentAppeal::updateOrCreate(
                [
                    'land_use_charge_assessment_id' => $request->land_use_charge_assessment_id,
                ],
                $data
            );

            /**
             * File URLs saved corresponding to appeals
             */
            // save comment
            if ($request->comment) {
                LandUseChargeAssessmentAppealComment::updateOrCreate(
                    ['land_use_charge_assessment_appeals_id' => $appeal->id],
                    [
                        'comment' => $request->comment,
                        'land_use_charge_assessment_appeals_id' => $appeal->id,
                        'taxpayer_id' => $request->taxpayer_id,
                        'user_id' => $user->id,
                    ]
                );
            }

            if ($request->has('file_url')) {
                $file_urls = $request->file_url;
                foreach ($file_urls as $file) {
                    $file_data['file_url'] = $file;
                    FileUploadAppeal::create(
                        [
                            'land_use_charge_assessment_appeals_id' => $appeal->id,
                            'file_url' => $file,
                        ]
                    );
                }
            }

            $assessment->status = 1; // appealed
            $assessment->save();
            TimelineService::createTimeLineActivities("Forwarded Land Use Charge Objection");

            $status = true;
            $responseMessage = 'Objection sent.';
            $responseData = $appeal;
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeAssessmentController#forwardObjection'));

        return response()->json($res);
    }

    public function inviteForMeeting(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $currentDateTime = Carbon::now();
        $newDateTime = Carbon::now()->addMonths(3);

        $invite_data = $request->validate([
            'invite_date' => 'required|date_format:Y-m-d|after:' . Carbon::parse($currentDateTime)->format('Y-m-d') . '|before_or_equal:' .  Carbon::parse($newDateTime)->format('Y-m-d'),
            'invite_time' => 'required|date_format:H:i',
            "id" => 'required|integer|exists:land_use_charge_assessment_appeals,id',
            'comment' => 'nullable|string',
        ]);


        DB::beginTransaction();

        try {

            $landUseChargeAssessmentAppeal = LandUseChargeAssessmentAppeal::find($request->id);
            $landUseChargeAssessment = LandUseChargeAssessment::where('id', '=', $landUseChargeAssessmentAppeal->land_use_charge_assessment_id)->first();

            $invite = InviteAppeal::where('land_use_charge_assessment_appeals_id', $request->id)->first();
            if (!$landUseChargeAssessmentAppeal || !$landUseChargeAssessment) {
                $responseMessage = "No Land use Charge assessment or assessment appeal found";
            } elseif ($user->tax_office_id != $landUseChargeAssessment->tax_office_id) {
                $responseMessage = 'It seems you selected a corporate that is not under your tax office.';
            } else if (!$user->hasRole('revenue_manager')) {
                $responseMessage = "Only Head of station or Revenue Manager has the authorization to this resource";
            }
            // Reassessment not found?
            elseif (!$landUseChargeAssessment) {
                $responseMessage = 'Land use Charge assessment of interest not found for this corporate.';
            }
            // invite already exist
            elseif ($invite) {
                $responseMessage = 'It seems an invite already exists.';
            }
            // all checks passed...
            else {
                // save invite for appeal
                if ($request->invite_date && $request->invite_time) {
                
                    $invite_data['land_use_charge_assessment_appeals_id'] = $request->id;
                    $invite_data['comments'] = $request->comment;
                    // return $invite_data;
                    $inviteAppeal = InviteAppeal::create($invite_data);
                    if ($inviteAppeal) {
                        LandUseChargeAssessmentAppeal::where(['id' => $request->id])->update(['status' => StampdutyAssessmentAppeal::INVITED_MEETING]);//defined in that model already
                    }
                    $responseMessage = 'Invite data added successfully.';
                    $responseData = $inviteAppeal;
                    $status = true;
                }

                DB::commit();

                $taxpayerInformation = StampdutyService::getTaxpayerToEmail($landUseChargeAssessment);

                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $taxpayerInformation['email'],
                    'invite_appeal',
                    [
                        'name' => $taxpayerInformation['name'],
                        'invite_date' => $inviteAppeal->invite_date,
                        'invite_time' => $inviteAppeal->invite_time,
                        'link_login' => config('const.appHomeUrl'),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send notification email.';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Email notification sent.';
                }
            }
            TimelineService::createTimeLineActivities("Land Use Charge Appeal Invite For Meeting");
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));

        return response()->json($res);
    }

  /**
   * This will retun all assessment appeals that are pertained to either a tax office or a taxpayer_id
   */
    public function assessmentAppealsList(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // merge the user's individual id if user is Individual taxpayer
        if ($user->hasRole('revenue_super_admin') || $user->hasRole('executive_chairman')) {
        } else {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        if ($user->actingForCorporate()) {
            $corporate = Corporate::find($user->corporate_id);
            $request->merge(['taxpayer_id' => $corporate->taxpayer_id]);
        }

        if ($user->actingForIndividual()) {
            $individual = Individual::find($user->individual_id);
            $request->merge(['taxpayer_id' => $individual->taxpayer_id]);
        }

        $request->validate([
            'per_page' => 'nullable|integer',
        ]);

        // for filtering the queries
        $colEqualsData = $request->validate([
            'status' => 'nullable|integer',
            'taxpayer_id' => 'nullable|string',
            'created_by_app_id' => 'nullable|integer',
        ]);

        $collectorColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer',
        ]);

        $collectorColLike = $request->validate([
            'generated_from' => 'nullable|string',
        ]);


        $taxpayerColEqualsData = $request->validate([
            'email' => 'nullable|email',
        ]);

        $taxpayerColLikeData = $request->validate([
            'name' => 'nullable|string', //company_name, first_name, surname
        ]);

        try {
            $query = [];
            $individualQuerySurname = [];
            $individualQueryLastName = [];
            $corporateQuery = [];

            if ($user->actingForCorporate() || $user->actingForIndividual()) {
                $query = [
                    ['land_use_charge_assessment_appeals.taxpayer_id', '=', $request->taxpayer_id]
                ];
            }


            // set query filters
            foreach ($colEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['land_use_charge_assessment_appeals.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColEquals as $safeTableCol => $userInput) {

                if ($userInput === null) continue;
                //Revisit
                $query = array_merge($query, [
                    ['land_use_charge_assessments.' . $safeTableCol, '=', $userInput]
                ]);
            }

            foreach ($collectorColLike as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    ['land_use_charge_assessments.' . $safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            foreach ($taxpayerColEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $individualQuerySurname = array_merge($individualQuerySurname, [
                    ['individuals.' . $safeTableCol, '=', $userInput]
                ]);

                $individualQueryLastName = array_merge($individualQueryLastName, [
                    ['individuals.' . $safeTableCol, '=', $userInput]
                ]);

                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.' . $safeTableCol, '=', $userInput]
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

            // return response()->json($query);


            // Get the data
            $assessments = DB::table('land_use_charge_assessment_appeals')
                ->leftJoin('land_use_charge_assessments', 'land_use_charge_assessments.id', '=', 'land_use_charge_assessment_appeals.land_use_charge_assessment_id')
                // ->leftJoin('invoices', 'land_use_charge_assessments.id', '=', 'invoices.direct_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'land_use_charge_assessment_appeals.user_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'land_use_charge_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'land_use_charge_assessments.taxpayer_id')
                // ->groupBy('land_use_charge_assessments.land_use_charge_assessment_id')//??
                ->where($query)
                ->where($individualQuerySurname)
                ->orWhere($individualQueryLastName)
                ->orWhere($corporateQuery)
                ->select(
                    'land_use_charge_assessment_appeals.*',
                    'land_use_charge_assessments.payment_status',
                    'users.application_id',

                    'corporates.company_name as corporate_name',

                    'individuals.first_name',
                    'individuals.surname',
                    'land_use_charge_assessments.amount_to_pay_as_tax'
                )
                ->orderBy('land_use_charge_assessment_appeals.created_at', 'desc');

            if ($request->per_page) {
                $assessments = $assessments->paginate((int)$request->per_page);
                $responseData = $assessments;
            } else {
                $assessments = $assessments->get();
                $responseData = [];
                $responseData['data'] = $assessments;
            }

            if ($assessments && $assessments->count() > 0) {
                $responseMessage = 'Appeals found.';
                $status = true;
            } else {
                $responseMessage = 'No appeals found.';
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Land Use Charge Assessments Appeals'));

        return response()->json($res);
    }

     /**
     *
     * get the resource matching the id in the request
     *
     */
    public function assessmentAppealDetails(Request $request, $id)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';


        $user = User::find(auth()->id());
        if (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
            $request->merge(['tax_office_id' => $user->tax_office_id]);
        }


        // query filter
        $query = [];

        try {

            $query[] = ['land_use_charge_assessment_appeals.id', '=', $id];


            $landUseChargeAssessmentAppeal = LandUseChargeAssessmentAppeal::find($id);

            $assessmentAppeal = DB::table('land_use_charge_assessment_appeals')
                ->leftJoin('land_use_charge_assessments', 'land_use_charge_assessments.id', '=', 'land_use_charge_assessment_appeals.land_use_charge_assessment_id')
                // ->leftJoin('invoices', 'land_use_charge_assessments.id', '=', 'invoices.direct_assessment_id')
                ->leftJoin('users', 'users.id', '=', 'land_use_charge_assessment_appeals.user_id')
                ->leftJoin('corporates', 'corporates.taxpayer_id', '=', 'land_use_charge_assessments.taxpayer_id')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'land_use_charge_assessments.taxpayer_id')
                ->groupBy('land_use_charge_assessments.land_use_charge_assessment_id')
                ->where($query)
                ->select(
                    'land_use_charge_assessment_appeals.*',
                    'land_use_charge_assessments.payment_status',
                    'users.application_id',
                    'corporates.company_name as corporate_name',
                    'corporates.taxpayer_id as corporate_taxpayer_id',
                    'individuals.first_name',
                    'individuals.surname',
                    'individuals.taxpayer_id as individual_taxpayer_id',
                    'land_use_charge_assessments.amount_to_pay_as_tax'
                )
                ->first();
            // return $assessmentAppeal;
            $fileUploadAppeals = null;
            $inviteAppeal = [];
            $appealComments = [];
            $invite_validity = 0;

            if ($landUseChargeAssessmentAppeal) {
                $fileUploadAppeals = DB::table('file_upload_appeals')
                    ->where('land_use_charge_assessment_appeals_id', $landUseChargeAssessmentAppeal->id)
                    ->select(
                        'id',
                        'file_url',
                    )
                    ->get();
                $invite  = InviteAppeal::where(['land_use_charge_assessment_appeals_id' => $landUseChargeAssessmentAppeal->id])->first();

                $currentDateTime = Carbon::now();
                $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');
                $currentTime = Carbon::parse($currentDateTime)->format('H:i');
                $assessmentAppeal->files = $fileUploadAppeals;

                if ($assessmentAppeal->status == StampdutyAssessmentAppeal::DEFAULT) {
                    $invite_validity = 0;
                } elseif ($assessmentAppeal->status == StampdutyAssessmentAppeal::APPROVED || $assessmentAppeal->status == StampdutyAssessmentAppeal::REJECTED) { //this objection has either been accepted or rejected
                    $invite_validity = 1;
                } elseif ($assessmentAppeal->status  == StampdutyAssessmentAppeal::INVITED_MEETING && $invite) { //has been invited for a meeting but check to see if the meeting date is passed to enable the objection approval button
                    $inviteDate = $invite->invite_date;
                    $inviteTime = Carbon::parse($invite->invite_time)->format('H:i');
                    if ($currentDate >= $inviteDate) {
                        $invite_validity = 1;
                    }
                }

                $assessmentAppeal->invite_validity = $invite_validity;
                $Comments  = LandUseChargeAssessmentAppealComment::where(['land_use_charge_assessment_appeals_id' => $landUseChargeAssessmentAppeal->id])->first();
                if ($invite) {
                    $inviteAppeal[] = $invite;
                } else {
                    $inviteAppeal = [];
                }
                if ($Comments) {
                    $appealComments[] = $Comments;
                } else {
                    $appealComments = [];
                }
                $assessmentAppeal->invites = $inviteAppeal;
                $assessmentAppeal->comments = $appealComments;
                $responseData = $assessmentAppeal;
                $responseMessage = 'Land Use Charge Appeal found';
            } else {
                $responseMessage = 'Land Use Charge Appeal not found';
            }
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Land Use Charge Assessment Appeal Details'));

        return response()->json($res);
    }

    public function getAssessmentRecordsForObjectionApproval(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $assessmentRecords =null;
        $request->validate(['per_page'=>'nullable|integer','land_use_charge_assessment_id'=>'required|integer|exists:land_use_charge_assessments,id']);
        try{
        //  land_use_charge_assessment_id is an integer value
          $assessment = LandUseChargeAssessment::where(['id'=>$request->land_use_charge_assessment_id])->first(['land_use_charge_assessment_id as assessment_id','land_id']);
        //   return $assessment;
          $assessmentRecords = DB::table('land_use_charge_assessment_records')->where(['land_use_charge_assessment_id'=>$assessment->assessment_id])
          ->leftJoin('land_use_charge_assessment_types','land_use_charge_assessment_types.id','=','land_use_charge_assessment_records.land_use_charge_assessment_type_id')
          ->select(
                  'land_use_charge_assessment_records.land_use_charge_assessment_type_id',
                  'land_use_charge_assessment_records.id',
                  'land_use_charge_assessment_records.transaction_amount as tax_base_amount',//this flip is due to frontend requirement
                  'land_use_charge_assessment_records.tax_base_amount as transaction_amount', //this flip is due to frontend requirement
                  'land_use_charge_assessment_types.computation_type',
                  'land_use_charge_assessment_types.rate',
                  'land_use_charge_assessment_types.land_rate_type',
                  'land_use_charge_assessment_types.frequency'
          );
          
          $landInformation = Land::find($assessment->land_id);
        
          if($assessmentRecords->count() > 0){
            //   Rebuild the response tom include land details if assessment type is dependent
            $assessmentRecords = $assessmentRecords->get();
            $groundRentArray = null;
            foreach($assessmentRecords as $record){
                if($record->computation_type == self::DEPENDENT){

                 if($record->land_rate_type == self::TENAMENTRATE || $record->land_rate_type == self::PROPERTYTAX){
                     $additional_information = $this->CalculateTaxValueByTheFrontEndWhenAssessmentTypeIsEitherTenamentRateOrPropertyTax($landInformation,$record->land_use_charge_assessment_type_id);
                     $assessmentRecords->info = $additional_information;
                     $groundRentArray= $additional_information; 
                    }
                }
                
            }
              $responseMessage = "records found";
              $status = true;
          }else {
              $responseMessage ="No rcord was found";
            }
          $assessment->assessmentRecords = $assessmentRecords;
          $assessment->tenament_rate_and_property_tax = $groundRentArray;
          $responseData = $assessment;
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LanduseChargeAssessmentController#getAssessmentRecordsForObjectionApproval'));

        return response()->json($res);
    }

    public function approve(ApproveLandUseChargeObjectionRequest $request)
    {
        $landUseChargeAssessmentAppeal = null;
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        $currentDateTime = Carbon::now();
        $currentDate = Carbon::parse($currentDateTime)->format('Y-m-d');

         // validate input
         if($request->approved == true){
             $request->validate([
                "input_new_tax_amount" => ['required','boolean'],
             ]);
             if(is_bool($request->input_new_tax_amount) && $request->input_new_tax_amount == true){
                 
                 $request->validate([
                    'assessment_array'=>['required','array','min:1'],
                    "assessment_array.*.assessment_type_id"=>['required',"integer"],
                    "land_use_charge_assessment_id"=> ['required','string'],
                 ]);
    
             }
         }

        if ($request->approved == true) {
            $verdict = 'Accepted';
        } else {
            $verdict = 'Rejected';
        }
    
        DB::beginTransaction();

        try {
            $landUseChargeAssessmentAppeal = LandUseChargeAssessmentAppeal::find($request->id);
            if (!$landUseChargeAssessmentAppeal) {
                $responseMessage = "No record was found for your request";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeController#approve'));
                return response()->json($res);
            }
            $landUseChargeAssessment = LandUseChargeAssessment::where(['id' => $landUseChargeAssessmentAppeal->land_use_charge_assessment_id])->first();            
            $inviteAppeal = InviteAppeal::where(['land_use_charge_assessment_appeals_id' => $landUseChargeAssessmentAppeal->id])->first();
            $landUseChargeTaxCollector = AssessmentUtils::getTaxpayer($landUseChargeAssessmentAppeal->taxpayer_id);
            if(!$inviteAppeal){
                $responseMessage= "No invite appeal found for this objection";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'LandUseChargeController#approve'));
                return response()->json($res);
            }
            $formatedDate  = Carbon::createFromFormat('Y-m-d', $inviteAppeal->invite_date);
            $date = $formatedDate->format('d \of  F Y');

            if ($inviteAppeal && $currentDate < $inviteAppeal->invite_date) {
                $responseMessage = "This objection ivite date must get to $date date before  approval can be done ";
            }
            
            elseif ($user->tax_office_id != $landUseChargeTaxCollector->tax_office_id) {
                $responseMessage = 'It seems you selected a corporated that is not under your tax office.';
            }
            // Reassessment not found?
            elseif (!$landUseChargeAssessment) {
                $responseMessage = 'Assessment of interest not found for this corporate.';
            } elseif ($landUseChargeAssessment->payment_status == StampDutyAssessment::PAID) {
                $responseMessage = "This assessment has been paid for";
            } elseif ($landUseChargeAssessment->taxpayer_id != $request->taxpayer_id) {
                $responseMessage = 'The selected assessment appeal does not belong to the selected taxpayer.';
            }
            // if Objection approved, no further action
            elseif ($landUseChargeAssessmentAppeal->status == StampdutyAssessmentAppeal::APPROVED) {
                $responseMessage = 'This Objection is already approved.';
            } elseif ($landUseChargeAssessmentAppeal->status == StampdutyAssessmentAppeal::REJECTED) {
                $responseMessage = 'This Objection is already rejected.';
            } elseif ($landUseChargeAssessmentAppeal->status == StampdutyAssessmentAppeal::DEFAULT) {
                $responseMessage = "There must be an invite for meeting before approval ";
            }
            // all checks passed...
            else {
            //  Using Stamp duty constants here because I don't see any reason to redefine them
                if ($request->approved == false) {
                    $landUseChargeAssessmentAppeal->status = StampdutyAssessmentAppeal::REJECTED;
                } else {
                    $landUseChargeAssessmentAppeal->status = StampdutyAssessmentAppeal::APPROVED;
                    if ($request->input_new_tax_amount == true) {
                        
                      $update = $this->updateAssessmentIfObjectionApprovalRequiresNewInput($request);
                      if($update['success']==false){
                        $responseMessage = $update['error'];
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Invite appeal for reassessmet'));
                        return response()->json($res);
                      }
                

                      $newTaxAmount = $update['amount_to_pay_as_tax'];
                    
                      $landUseChargeAssessmentUpdate = $landUseChargeAssessment->toArray();
                      
                        $landUseChargeAssessmentUpdate['land_use_charge_objection_amount'] = $landUseChargeAssessment->amount_to_pay_as_tax;

                        $landUseChargeAssessmentUpdate['land_use_charge_assessment_amount'] = $newTaxAmount;
                        $landUseChargeAssessmentUpdate['land_use_charge_assessment_id'] = $landUseChargeAssessment->id;
                        $landUseChargeAssessmentUpdate['taxpayer_id'] = $request->taxpayer_id;
                        $landUseChargeAssessmentUpdate['land_use_charge_assessment_objection_date'] = now()->format('Y-m-d:H-i');
                      LandUseChargeService::createAssessmentUpdate($landUseChargeAssessmentUpdate);
                        // Update the assessment with the new inputs
                    }
                    $landUseChargeAssessmentAppeal->admin_message = $request->admin_message;
                    $responseData = $landUseChargeAssessmentAppeal;
                }

                $landUseChargeAssessmentAppeal->submitted = StampdutyAssessmentAppeal::SUBMITTED;
                $landUseChargeAssessmentAppeal->save();
                TimelineService::createTimeLineActivities("Land use Charge Assessment Appeal Aproval");
                $responseMessage = "Land Use Charge Assessment Appeal $verdict successfully.";
                $status = true;
                // save comment
                if ($request->comment) {
                    LandUseChargeAssessmentAppealComment::create([
                        'comment' => $request->comment,
                        'land_use_charge_assessment_appeals_id' => $landUseChargeAssessmentAppeal->id,
                        'taxpayer_id' => $request->taxpayer_id,
                        'user_id' => $user->id,
                    ]);
                }

                DB::commit();
                $taxpayerInfo = StampdutyService::getTaxpayerToEmail($landUseChargeAssessmentAppeal);
                // notify of assessment via email
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $taxpayerInfo['email'],
                    'appeal_verdict',
                    [
                        'name' => $taxpayerInfo['name'],
                        // 'name' => $stampdutyTaxCollector->company_name,
                        'verdict' => $verdict,
                        'comment' => $request->admin_message,
                        'due_date' => Carbon::parse($landUseChargeAssessment->date_generated)->format('F Y'),
                        'link_login' => config('const.appHomeUrl'),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/visit-portal.png'
                    ]
                );

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage .= ' Failed to send notification email.';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage .= ' Email notification sent.';
                }
            }
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Approve Stamp duty Objection'));

        return response()->json($res);
    }

    public static function createAssessmentUpdate(array $data)
    {
    
        return LandUseChargeAssessmentUpdate::create(
            [
                'taxpayer_id' => $data['taxpayer_id'],
                'land_use_charge_assessment_id' => $data['land_use_charge_assessment_id'],
                'land_use_charge_objection_amount' => $data['land_use_charge_objection_amount'],
                'land_use_charge_assessment_amount' => $data['land_use_charge_assessment_amount'],
                'land_use_charge_assessment_objection_date' => $data['land_use_charge_assessment_objection_date'],
                'tax_office_id' => $data['tax_office_id'],
                'created_by_app_id' => $data['created_by_app_id'],
            ]
        );
    }

    public function updateAssessmentIfObjectionApprovalRequiresNewInput(Request $request)
    {
        $transactionAmount=0;
        $hasError = false;
        $responseMessage="";
        $assessmentRecordsData=[];
        $totalTaxBaseAmount =0;
        $assessment = LandUseChargeAssessment::where(['land_use_charge_assessment_id'=>$request->land_use_charge_assessment_id])->first();
        $landInformation = Land::find($assessment->land_id);//the land that owns this assessment
        foreach ($request->assessment_array as $assessments) {
            $assessmentType = LandUseChargeAssessmentType::find($assessments['assessment_type_id']);
            $landUseChargeAssessmentRecords = LandUseChargeAssessmentRecord::where(['id'=>$assessments['id']])->first();
            if($assessmentType->computation_type == self::VARAIBLE){
               
                $userImputedAmount = $assessments['amount'];
                
                $taxBaseAmount = $this->calculateAssessmentAmountForVariableAssessmentType($assessmentType,$userImputedAmount);//amount to be taxed
               
                $assessmentRecordsData['tax_base_amount']  = round($taxBaseAmount,2);
               
                $assessmentRecordsData['transaction_amount'] = round($userImputedAmount,2);
               
               $totalTaxBaseAmount += $taxBaseAmount;
               
               $transactionAmount += $userImputedAmount;
            }//variable ends here
            
            elseif($assessmentType->computation_type == self::DEPENDENT){
                if($assessmentType->land_rate_type == self::PROPERTYTAX || $assessmentType->land_rate_type == self::GROUNDRENT){
                    $userImputedAmount = $assessments['amount'];
                    $taxBaseAmount = self::calculateAssessmentForPROPERTYTAX($landInformation, $assessmentType->id, $userImputedAmount);
                    $assessmentRecordsData['tax_base_amount']  = round($taxBaseAmount,2);
                    $assessmentRecordsData['transaction_amount'] = round($userImputedAmount,2);
                    $totalTaxBaseAmount += $taxBaseAmount;
                    $transactionAmount += $userImputedAmount;
                }
                elseif($assessmentType->land_rate_type == self::CERTIFICATEOFOCCUPANCY){
                    $taxBaseAmount = self::calculateAssessmentForCOfO($landInformation, $assessmentType->id);
                    $assessmentRecordsData['tax_base_amount']  = round($taxBaseAmount,2);
                    $assessmentRecordsData['transaction_amount'] = round($taxBaseAmount,2);
                    $totalTaxBaseAmount += $taxBaseAmount;
                    $transactionAmount += $taxBaseAmount;
              }
            }//Dependent ends here 

           else if($assessmentType->computation_type == self::FIX){
                $taxBaseAmount = $assessmentType->rate;
                $assessmentRecordsData['tax_base_amount']  =round($taxBaseAmount,2);
                $assessmentRecordsData['transaction_amount'] = round($taxBaseAmount,2);
                $totalTaxBaseAmount += $taxBaseAmount;
                $transactionAmount += $taxBaseAmount;
            }
             $landUseChargeAssessmentRecords->update($assessmentRecordsData);
        }//foreach loop ends here

            $amountPaid = 0;
            $totalTransactionAmount = $transactionAmount;
            $balance = $totalTaxBaseAmount - $amountPaid;
        $data = [
            'transaction_amount' => round($totalTransactionAmount,2),
            'amount_to_pay_as_tax' =>round($totalTaxBaseAmount,2),
            'balance' => round($balance,2)
        ];
        $assessment->update($data);
        if($hasError){
            return ['error'=>$responseMessage,'success'=>false, 'amount_to_pay_as_tax'=>0];
            }else{
            return ['error'=>$responseMessage,'success'=>true,'amount_to_pay_as_tax'=>$totalTransactionAmount];
        }
    }

}
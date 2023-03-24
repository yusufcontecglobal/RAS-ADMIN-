<?php

namespace App\Services;

use App\Http\Requests\whtBulkUploadRequest;
use App\Imports\WHTBulkUploadImport;
use App\Models\AssetTaxpayer;
use App\Models\Corporate;
use App\Models\Individual;
use App\Models\WHTAssessment;
use App\Models\WhtAssessmentRecord;
use App\Models\WhtAssessmentUpdate;
use App\Models\WHTPaymentType;
use App\Models\WhtUpload;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class WithHoldingTaxService{

    public const DISCLOSED = 'disclosed';
    public const NON_DISCLOSED = 'non-disclosed';

    public static function whtBulkUpload(whtBulkUploadRequest $request)
      {
        $error = null;
        $responseMessage = '';
        $response = null;
        $responseData = null;
        $rowCount = 0;
        $updatedCount = 0;
        $createdCount = 0;
        $responseData = null;
        $status = false;
        $responseMessage = '';
        $validatedData = null;
        $updateCount =0;
        $collector = null;
        $wht=null;
        $totalTransactions =0;
        $amountPaid =0;
        $existingWHT =null;
        $whtUploads =null;
        $rows = Excel::toArray(new WHTBulkUploadImport, $request->file('wht_file'));
        $user = User::find(auth()->id());
        $request->merge(['tax_office_id'=>$user->tax_office_id]);
        
        if($user->actingForCorporate()){
            $collector = Corporate::find($user->corporate_id);
        }elseif($user->actingForIndividual()){
            $collector = Individual::find($user->individual_id);
        }elseif($user->actingForRevenue()){
            $request->validate(['collector_id'=>['required','string'],'collector_business_id'=>['nullable','exists:businesses,id']]);
            $collector_id = $request->collector_id;
            if(substr($collector_id,0,3) == "IND"){
              $collector = Individual::where(['taxpayer_id'=>$collector_id])->first();
            }elseif(substr($collector_id,0,3) == "CMP"){
                $collector = Corporate::where(['taxpayer_id'=>$collector_id])->first();
            }
        }
        
        if($collector){
            $request->merge(['collector_id'=>$collector->id]);
        }else{// If the taxpayer is not found, then return an error that this collector does not exist
         $responseMessage = "This collector does not exist as a taxpayer in our system";
         $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
         write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WHTController#BulkUploads'));
         return $res;
        }
       
        DB::beginTransaction();
       try{
         $wht_upload_id = TokenGenerator::makeWHTUploadID();
         $wht_assessment_id = TokenGenerator::makeWHTAssessmentID();
         foreach($rows[0] as $row => $data){
             $rowCount++;
            //  if($data[0] == null || $data[1]==null ){ continue;}
             $sn = $data[0];
             $phone = $data[1];
             $tin = $data[2];
             $bvn = $data[3];
             $taxpayerId = $data[4];
             $amount = $data[5];
             $paymentType = $data[6];
             $taxpayerType = $data[7];
             $taxpayerTypeToUpperCase = strtoupper($taxpayerType);

            // if(!in_array($taxpayerTypeToUpperCase,WhtUpload::taxpayerType())){
               if($taxpayerTypeToUpperCase != WhtUpload::INDIVIDUALTAXPAYER && $taxpayerTypeToUpperCase != WhtUpload::CORPORATETAXPAYER){
                return $taxpayerTypeToUpperCase;
                $responseMessage = "The taxpayer type must either be a corporate or an individual";
                $status = false;
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WHTController#BulkUploads'));
                return $res;
            }

             $paymentRate = WHTPaymentType::where('name','LIKE',"%".$paymentType."%")->first();

             $wht = new WhtUpload();
             $uniqueUpload = TokenGenerator::makeWHTUniqueUploadID($sn,$amount,$paymentType,$request->collector_id);
             
             $taxAmount = ($paymentRate->rate * $amount)/100;
             
             $wht->payment_date =  now()->format('Y-m-d');
             $wht->wht_status = WhtUpload::PaymentStatus['pending'];
             $wht->transaction_amount = $amount;
             $wht->wht_payment_type_id = $paymentRate->id;
             $wht->wht_amount_due = $taxAmount;
             $wht->computation_type = self::NON_DISCLOSED;
             $wht->tax_office_id  = $request->tax_office_id;
             $wht->collector_id = $request->collector_id;
             $wht->collector_taxpayer_id = $collector->taxpayer_id;
             $wht->collector_business_id = $request->collector_business_id !=null ? $request->collector_business_id:null;
             $wht->contributor_business_id = $request->contributor_business_id !=null ? $request->contributor_business_id:null;

             $validatedData= Validator::make(self::validateInput($amount,$phone,$tin,$bvn,$paymentRate,$taxAmount,$taxpayerId,$sn), whtBulkUploadRequest::otherRules());

             if($validatedData->fails()){
                $rowCount;
                $status=false;
                // $response=null;
                $responseData=$response;
                // $validationErrors['row_' . $rowCount] = $validatedData->errors();
                $validationErrors['message'] = $validatedData->errors();
                $responseMessage = "At row $rowCount, ";
                $responseMessage .= implode($validatedData->errors()->all());
                // $responseMessage  = $validationErrors['message']. "at row $rowCount";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WHTController#BulkUploads'));
                return $res;
             }

             if($data[0] == null || $data[1]==null ){ continue;}

            $taxpayer =  self::checkTaxpayerType(
                $taxpayerTypeToUpperCase,$bvn,$tin,$phone,$taxpayerId
            );
            if(!$taxpayer){
                $responseData=$response;
                $status=false;
               $responseMessage  = "At row $rowCount, the taxpayer information provided is incorrect ";
               $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
               write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WHTController#BulkUploads'));
               return $res;
            }
            $wht->contributor_id = $taxpayer->id;
            $wht->contributor_taxpayer_id = $taxpayer->taxpayer_id;
            //since we find a taxpayer matching this record, let get business id from this record
            $business = AssetTaxpayer::where(['individual_id'=>$taxpayer->id]) ->orWhere(['corporate_id'=>$taxpayer->id])->first();

            if($business){
                $wht->contributor_business_id = $business->id;
            }

                //  get the unique column that was hashed and compare it with the new hash
            $existingWHT = WhtUpload::where(['wht_unique_identifier'=>$uniqueUpload])->first();
            if($existingWHT){
                $existingWHT->update($wht->toArray());
                $updateCount++;
                $whtUploads = $existingWHT;
            }else{
                $wht->wht_upload_id = $wht_upload_id;
                $wht->wht_unique_identifier = $uniqueUpload;
                $whtUploads = WhtUpload::create($wht->toArray());
                $wht->payment_type = $paymentType;
                self::generateAssessmentRecords($wht->toArray(),$wht_assessment_id,$amountPaid,$taxAmount,$whtUploads->wht_unique_identifier);
                $createdCount++;
            }
                        
                $status = true;
                $responseData  = "success";
                $responseMessage = $createdCount . ' Withholding Tax created, ' . $updatedCount . ' Withholding Tax updated';
                DB::commit();

            if($existingWHT){
                if($uniqueUpload == $existingWHT->wht_unique_identifier){
                continue;
                }
            }
            $amountTotal =  $whtUploads ? $whtUploads->wht_amount_due : 0;
            $totalTransactions += $amountTotal;
        
        }//foreach loop ends here 

        $wht_assessment_unique_id = TokenGenerator::makeWHTUniqueAssessmentID($totalTransactions,$request->collector_id);
        $assessments  = WHTAssessment::all();
        // return $assessments;
        $uinqueIdentifierArray=[];
        $existingAssessments=null;
        if(count($assessments) >0){
            foreach($assessments as $assessment){
                $uinqueIdentifierArray[] = TokenGenerator::makeWHTUniqueAssessmentID($totalTransactions,$request->collector_id,$assessment);
            }
            $existingAssessments = WHTAssessment::where('wht_assessment_unique_id','IN',$uinqueIdentifierArray)->first();
            // return $existingAssessments;
        }else{
        $existingAssessments = WHTAssessment::where(['wht_assessment_unique_id'=>$wht_assessment_unique_id])->first();
        }

        if(!$existingAssessments && $totalTransactions >0){//generate new  assessment if no record already exist
            self::generateAssessment($wht->toArray(),$amountPaid,$totalTransactions,$wht_upload_id,$wht_assessment_id,$wht_assessment_unique_id);
        }
        
        DB::commit();

       }catch (\Maatwebsite\Excel\Validators\ValidationException $e) {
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
        }catch(Throwable $ex){
            DB::rollBack();
            $responseMessage = 'Error has occured.';
                $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData ? $responseData : $response);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WHT Bulk Uploads'));
            return $res;
      }

    public static function validateInput($amount,$phone,$tin,$bvn,$paymentRate,$taxAmount,$taxpayerId,$sn)
    {
        $validData=[];
        $validData['payment_date'] =  Carbon::parse(now());
        $validData['wht_status'] = 'pending';
        $validData['transaction_amount'] = $amount;
        $validData['phone'] = $phone;
        $validData['bvn'] = $bvn;
        $validData['tin'] = $tin;
        $validData['serial_number'] = $sn;
        $validData['wht_payment_type_id'] = $paymentRate->id;
        $validData['wht_amount'] = $taxAmount;
        $validData['contributor_taxpayer_id'] = $taxpayerId;
        $validData['computation_type'] = 'non-disclosed';
        return $validData;
    }

    public static function  checkTaxpayerType($taxpayerTypeToUpperCase,$bvn,$tin,$phone,$taxpayerId){
        $individualTaxpayer = null;
        $corporateTaxpayer =null;
        $query =[];
        if($taxpayerTypeToUpperCase == "INDIVIDUAL"){
            $individualTaxpayer = Individual::where($query);
            if($bvn != null){
                $individualTaxpayer->orWhere(['bvn'=>$bvn]);
            }
            if($tin != null){
                $individualTaxpayer->orWhere(['tin'=>$tin]);
            }
            if($phone != null){
                $individualTaxpayer->orWhere(['phone'=>$phone]);
            }
            if($taxpayerId != null){
                $individualTaxpayer->orWhere(['taxpayer_id'=>$taxpayerId]);
            }

            $individualTaxpayer = $individualTaxpayer->first();
         }
         if($taxpayerTypeToUpperCase == 'CORPORATE'){
            $corporateTaxpayer = Corporate::where($query);
            if($tin != null){
                $corporateTaxpayer->orWhere(['tin'=>$tin]);
            }
            if($phone != null){
                $corporateTaxpayer->orWhere(['phone'=>$phone]);
            }
            if($taxpayerId != null){
                $corporateTaxpayer->orWhere(['taxpayer_id'=>$taxpayerId]);
            }
            $corporateTaxpayer = $corporateTaxpayer->first();
         }
        $taxpayer =  $corporateTaxpayer ? $corporateTaxpayer:($individualTaxpayer? $individualTaxpayer:null);
        return $taxpayer;
    }

    public static function generateAssessment(array $data,$amount_paid,$amount_to_pay,$upload_id,$wht_assessment_id,$wht_assessment_unique_id =null)
    {
      $dateGenerated = now()->format('Y-m-d');
      $generatedFrom = null;
       $user= User::find(auth()->id());

       if($user->actingForRevenue()){
           $generatedFrom = WHTAssessment::GeneratedFrom['admin'];
       }elseif($user->actingForCorporate()){
           $generatedFrom = WHTAssessment::GeneratedFrom['self-service'];
       }elseif($user->actingForIndividual()){
           $generatedFrom = WHTAssessment::GeneratedFrom['individual-ser'];
       }

       $data['generated_from'] = $generatedFrom;
       $data['date_generated'] = $dateGenerated;
       $data['wht_assessment_id'] = $wht_assessment_id;
       $data['amount_to_pay'] = $amount_to_pay;
       $data['amount_paid'] = $amount_paid;
       $data['wht_upload_id'] = $upload_id;
       $data['created_by_app_id'] = $user->application_id;
       $data['balance'] =  $amount_to_pay - $amount_paid;
       $data['wht_assessment_unique_id'] =  $wht_assessment_unique_id;
       //remove the contributor_id and collector_id from the array
       if(array_key_exists('contributor_id',$data) || array_key_exists('contributor_business_id',$data)){
           unset($data['contributor_id']);
           unset($data['contributor_business_id']);
       }
       return WHTAssessment::updateOrCreate(
            ['wht_assessment_unique_id'=>$wht_assessment_unique_id],
            $data
        );
    }
  
    public static function generateAssessmentRecords(array $data, $wht_assessment_id,$amountPaid,$amount_to_pay,$wht_unique_identifier=null)
    {
        /**
         * This is to generate assessment records.
         * @data is the array of input data
         * @wht_assessment_id. this is gotten from the string generated when the assessment is be reated 
         * @amountPaid is the actual amount paid compare to the amount due. at this stage it is always zero till a payment is made
         * @amount_to_paye is the tax amount due
         * $wht_unique_identifier is the a unique column gotten from the combination of the collector_id, the transaction_amount, the serial number in the excel sheet and the payment_type. This is to prevent duplication of records when using the same excell sheet multiple time
         */
        $balance = $amount_to_pay - $amountPaid;
        $assessmentRecords = WhtAssessmentRecord::updateOrCreate(
            ['wht_unique_identifier'=>$wht_unique_identifier],
            [
                'wht_unique_identifier' =>$wht_unique_identifier,
                'collector_id' =>$data['collector_id'],
                'payment_date' =>$data['payment_date'],
                'payment_type' =>$data['payment_type'],
                'computation_type' =>$data['computation_type'],
                'collector_taxpayer_id' =>$data['collector_taxpayer_id'],
                'contributor_taxpayer_id' =>$data['contributor_taxpayer_id'],
                'contributor_id' => $data['contributor_id'],
                'contributor_business_id'=>$data['contributor_business_id'],
                'collector_business_id'=>$data['collector_business_id'],
                'transaction_amount'=>$data['transaction_amount'],
                'wht_assessment_id' => $wht_assessment_id,
                'amount_to_pay' => $amount_to_pay,
                'amount_paid' => $amountPaid,
                'balance' => $balance,
            ]
        );
        return $assessmentRecords;
      }

      public function getCollectorOrContributorBusiness(Request $request)
      {
        
        $taxpayer =null;
        $assetTaxpayer=null;
        $user = User::find(auth()->id());
        $status=false;
        $error=null;
        $responseMessage='';
        $responseData = null;
        $query=[];
        try{

        if(substr($request->taxpayer_id,0,3) == "CMP"){
            $taxpayer = Corporate::where(['taxpayer_id'=>$request->taxpayer_id])->first();
            $query[] =['asset_taxpayer.corporate_id','=',$taxpayer->id];
        }
        elseif(substr($request->taxpayer_id,0,3) == "IND"){
            $taxpayer = Individual::where(['taxpayer_id'=>$request->taxpayer_id])->first();
            $query[] = ['asset_taxpayer.individual_id','=',$taxpayer->id];
        }
        // return $query;
        
        if($taxpayer){
            $assetTaxpayer  = DB::table('asset_taxpayer')
                            ->leftJoin('businesses','businesses.id','asset_taxpayer.business_id')
                            ->where($query)
                            ->whereNotNull('asset_taxpayer.business_id')
                            ->whereNotNull('businesses.id')
                         ->select('businesses.id','businesses.business_id', 'businesses.business_name' )->get();
        }
     if($assetTaxpayer){
         $responseData = $assetTaxpayer;
         $responseMessage = "Taxpayer business found";
         $status=true;
     }else{
         $responseMessage= "No record was found for this $request->taxpayer_id ID";
     }

    }catch(Throwable $ex){
        DB::rollBack();
        $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
    }

       $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Collector or Contributor businesses'));
        return $res;
        }

    
    public function assessmentUpdateList(Request $request){
          $whtAssessmentUpdates=null;
          $request->validate([
              'wht_assessment_id'=>['required','string','exists:wht_assessments,wht_assessment_id'],
              'per_page' => ['nullable','numeric']
        ]);
          $whtAssessmentUpdates = WhtAssessmentUpdate::where(['wht_assessment_id'=>$request->wht_assessment_id])
           ->groupBy('wht_assessment_id');
           if($request->per_page){
             $whtAssessmentUpdates =  $whtAssessmentUpdates->paginate($request->per_page);
           }else{
             $whtAssessmentUpdates=  $whtAssessmentUpdates->get();
           }
           
          return AppHttpUtils::responseStructure('OK', true, $whtAssessmentUpdates);
      }

      public function whtDependencies(Request $request){
          $user = User::find(auth()->id());
          $status=false;
          $error=null;
          $responseMessage='';
          $responseData = null;
          $dependencies =   WHTPaymentType::all('name','id','rate');
          try{
            if($user->actingForIndividual()){
            $collector = Individual::find($user->individual_id);
            }
            if($user->actingForCorporate()){
                $collector = Corporate::find($user->corporate_id);
            }
            if($user->actingForRevenue()){
                $responseData = $dependencies;
            }else{
                $responseData['collector_taxpayer_id'] = $collector->taxpayer_id;
                $responseData['wht_payment_type'] = $dependencies;
            }
            $responseMessage = "result found";
            $status = true;
            }catch(Throwable $ex){
                DB::rollBack();
                $responseMessage = 'Error has occured.';
                    $error = LogUtils::errorLog($ex);
            }

            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Collector  taxpayer ID'));
            return $res;
    }
}

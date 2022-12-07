<?php

namespace App\Http\Controllers;

use App\Imports\MDAsImports;
use App\Models\Corporate;
use App\Models\Individual;
use App\Models\MDAAssessment;
use App\Models\MDAAssessmentAppeal;
use App\Models\MDAComputation;
use App\Models\MDAFrequency;
use App\Models\MDAItemMapping;
use App\Models\MDARevenueHead;
use App\Models\MDARevenueSubHead;
use App\Models\MDARevenueSubheadItem;
use App\Models\MDATypes;
use App\Models\RevenueType;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class MDAsMasterDataController extends Controller
{
    public $adminUser;
    public $tax;
    public function createMDAsTypes():bool
    {
        $MDAs =null;
        $created =false;
        $rows = Excel::toArray(new MDAsImports ,storage_path('files/mda_types.xlsx'));

        foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            
            $mdaRefNo = $row[0];
            $mdaName = $row[1];
            $supervisory_mda_id = isset($row[2])? $row[2]:1;
            $accNumber = $row[3];
            $accName = $row[4];
            $bankName = $row[5];
            $MDAs = MDATypes::updateOrCreate(
            //condition is same as the data to created, so need to pass the second argument
                ['mda_ref_no'=>$mdaRefNo,'mda_name'=>$mdaName],
                [
                    'mda_ref_no'=>$mdaRefNo,
                    'mda_name'=>$mdaName,
                    "supervisory_mda_id"=>$supervisory_mda_id,
                    "account_number" => $accNumber,
                    "account_name" => $accName,
                    "bank_name" => $bankName
                    ]
                );
        } 
        if($MDAs !==null){
            $created=true;
        }
        return $created;
    }
    public function mdaItemsMapping():bool
    {
        $MDAs =null;
        $created =false;
        $rows = Excel::toArray(new MDAsImports ,storage_path('files/mda_item_mapping.xlsx'));

        foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            
            $mda_id = $row[0];
            $subheadItemID = $row[1];
            $taxBaseAmount = $row[2];
            $percentage = $row[3];
            $taxAmount = $row[4];
            $frequencyID = $row[5];
            $computationID = $row[6];
            $revenueTypeId = $row[7];
            $MDAs = MDAItemMapping::updateOrCreate(
            //condition is same as the data to created, so need to pass the second argument
                [
                    'mda_id'=>$mda_id,
                    'subhead_item_id'=>$subheadItemID,
                    "revenue_type_id" => $revenueTypeId
                ],
                [
                    'mda_id'=>$mda_id,
                    'subhead_item_id'=>$subheadItemID,
                    'tax_base_amount' => $taxBaseAmount,
                    'tax_amount' => $taxAmount,
                    'percentage'=>$percentage,
                    'computation_id'=>$computationID,
                    'frequency_id' => $frequencyID,
                    "revenue_type_id" => $revenueTypeId
                ]
                );
        } 
        if($MDAs !==null){
            $created=true;
        }
        return $created;
    }
    
    public function createMDARevenueHeads()
    {
        $MDAsRevenueHead =null;
        $created =false;
        $rows = Excel::toArray(new MDAsImports ,storage_path('files/mda_revenue_head.xlsx'));
    
        foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            
            $revenueHeadCode = $row[0];
            $revenueHeadName = $row[1];
            $MDAsRevenueHead = MDARevenueHead::updateOrCreate(
            //condition is same as the data to created, so need to pass the second argument
                ['mda_revenue_code'=>$revenueHeadCode,'mda_revenue_name'=>$revenueHeadName]
                );
        } 
        if($MDAsRevenueHead !==null){
            $created=true;
        }
        return $created;

    }
    public function createMDARevenueSubHeads()
    {
        $MDAsRevenueSubHead =null;
        $created =false;
        $rows = Excel::toArray(new MDAsImports ,storage_path('files/mda_revenue_sub_head.xlsx'));
    
        foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            
            $revenueHeadID = $row[0];
            $revenueSubHeadCode = $row[1];
            $revenueRuleName = $row[2];
            $MDAsRevenueSubHead = MDARevenueSubHead::updateOrCreate(
            //condition is same as the data to created, so need to pass the second argument
                [
                    'mda_revenue_head_id'=>$revenueHeadID,
                    'mda_revenue_subhead_code'=>$revenueSubHeadCode,
                    'mda_revenue_rule_name'=>$revenueRuleName,
                ]
                );
        } 
        if($MDAsRevenueSubHead !==null){
            $created=true;
        }
        return $created;

    }

    public function createMDAsFrequency()
    {
        $frequencies =['Yearly',"One Off","Monthly","Daily"];
        $frquencyData=null;
        $created =false;

        foreach($frequencies as $frequency){
            
            $frquencyData = MDAFrequency::updateOrCreate(['mda_frequency'=>$frequency]);
        } 
        if($frquencyData !==null){
            $created=true;
        }
        return $created;
    }
   
    public function createMDAsComputationType()
    {
        $compuatations =['Fixed',"Variable","Hybrid","Manual"];
        $compuatationData=null;
        $created =false;

        foreach($compuatations as $compuatation){
            
            $compuatationData = MDAComputation::updateOrCreate(['mda_computation_name'=>$compuatation]);
        } 
        if($compuatationData !==null){
            $created=true;
        }
        return $created;
    }


    public function createMDARevenueSubHeadItems()
    {
        $MDAsRevenueSubHeadItem =null;
        $created =false;
        $rows = Excel::toArray(new MDAsImports ,storage_path('files/mda_revenue_item_subhead.xlsx'));
    
        foreach($rows[0] as $row){
            if($row[1] ==null){//skip empty rows in the excel sheet
                continue;
            }
            
            $revenueSubHeadID = $row[0];
            $revenueSubHeadItemCode = $row[1];
            $revenueSubHeadItemName = $row[2];
            $revenueTypeId = $row[3];
            

            $MDAsRevenueSubHeadItem = MDARevenueSubheadItem::updateOrCreate(
                [
                    'mda_revenue_subhead_item_code'=> $revenueSubHeadItemCode,
                    'mda_revenue_subhead_item_name'=> $revenueSubHeadItemName
                    
                ],
                [
                    'mda_revenue_subhead_item_code'=> $revenueSubHeadItemCode,
                    'mda_revenue_subhead_item_name'=> $revenueSubHeadItemName,
                    'mda_revenue_subhead_id'=>$revenueSubHeadID,
                    'revenue_type_id'=>$revenueTypeId,
                ]
                );
        } 
        if($MDAsRevenueSubHeadItem !==null){
            $created=true;
        }
        return $created;
    }

    public function mdaSetp(Request $request)
    {
        ini_set('max_execution_time', 1800);
        
        $responseMessage='';
        $error=null;
        $status=false;
        $responseData=null;
        try{

            if($this->createMDAsTypes() == true){
                $responseData[] = "success: MDAs Type created successfully";
                $status = true;
            }else{
                $responseData[] = "failure: MDAs Type could not be created";
            }
            
            if($this->createMDARevenueHeads() == true){
                $status = true;
                $responseData[] = "success: MDAs Revenue Heads created successfully";
            }else{
                $responseData[] = "failure: MDAs Revenue Heads could not be created";
            }
            
            if($this->createMDARevenueSubHeads() == true){
                $status = true;
                $responseData[] = "success: MDAs Revenue Subheads created successfully";
            }else{
                $responseData[] = "failure: MDAs Revenue Subheads could not be created";
            }
            if($this->createMDAsFrequency() == true){
                $status = true;
                $responseData[] = "success: MDAs Frequency created successfully";
            }else{
                $responseData[] = "failure: MDAs Frequency could not be created";
            }
            if($this->createMDAsComputationType() == true){
                $status = true;
                $responseData[] = "success: MDAs Computation types created successfully";
            }else{
                $responseData[] = "failure: MDAs Computation types could not be created";
            }

            if($this->createMDARevenueSubHeadItems() == true){
                $status = true;
                $responseData[] = "success: MDAs Revenue Subhead Items created successfully";
            }else{
                $responseData[] = "failure: MDAs Revenue Subhead Items could not be created";
            }
            if($this->mdaItemsMapping() == true){
                $status = true;
                $responseData[] = "success: MDAs Revenue and Subhead Items mapped  successfully";
            }else{
                $responseData[] = "failure: MDAs Revenue and Subhead Items could not be mapped";
            }

        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@mdaSetp'));
        return $res;
    }
    
    public function createAnMDA(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $newMDA =null;
        $request->validate([
            'mda_ref_no' => ['required','string','unique:m_d_a_types,mda_ref_no'],
            'mda_state_code' => ['nullable','string'],
            "mda_name" => ['required','string','unique:m_d_a_types,mda_name'],
            "supervisory_mda_id" => ['required',"integer"]
        ]);
        try{
            $newMDA = new MDATypes();
            $newMDA->mda_name = $request->mda_name;
            $newMDA->mda_state_code = $request->mda_state_code;
            $newMDA->mda_ref_no = $request->mda_ref_no;
            $newMDA->supervisory_mda_id = $request->supervisory_mda_id;
            if($newMDA->save()){
                $status=true;
                $responseMessage="MDA type created successfully";
            }else{
                $responseMessage ="Could not create an MDA type";
            }
            $responseData = $newMDA;
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@createAnMDA'));
        return $res;
    }


    public function createAnMDARevenueHead(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $newMDARevenueHead =null;
        
        $request->validate([
            'mda_revenue_code' => ['required','string','unique:m_d_a_revenue_heads,mda_revenue_code'],
            'mda_revenue_name' => ['required','string'],
        ]);

        try{
            $newMDARevenueHead = $this->createAnMDARevenueHeadData($request);
            if($newMDARevenueHead['status'] == true){
                $status=true;
                $responseMessage="MDA Revenue Head created successfully";
            }else{
                $responseMessage ="Could not create an MDA Revenue Head";
            }
            $responseData = $newMDARevenueHead['data'];
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@createAnMDARevenueHead'));
        return $res;
    }
    
    public function createAnMDARevenueHeadData(Request $request):array
    {
        $status=false;
        $newMDARevenueHead = new MDARevenueHead();
        $newMDARevenueHead->mda_revenue_name = $request->mda_revenue_name;
        $newMDARevenueHead->mda_revenue_code = $request->mda_revenue_code;
        if($newMDARevenueHead->save()){
            $status=true;
        }
        return ['status'=>$status, 'data'=> $newMDARevenueHead];
    }

    public function createAnMDARevenueSubhead(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $newMDARevenueSubHead =null;
       
        $request->validate([
        'mda_revenue_head_id' => ['required','integer','exists:m_d_a_revenue_heads,id'],
            'mda_revenue_subhead_code' => ['required','string','unique:m_d_a_revenue_sub_heads,mda_revenue_subhead_code'],
            'mda_revenue_rule_name' => ['required','string']
        ]);

        try{
            $newMDARevenueSubHead = $this->createAnMDARevenueSubheadData($request);           
            if($newMDARevenueSubHead['status'] == true){
                $status=true;
                $responseMessage="MDA Revenue Subhead created successfully";
            }else{
                $responseMessage ="Could not create an MDA Revenue Subhead";
            }
            $responseData = $newMDARevenueSubHead['data'];
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@createAnMDARevenueSubhead'));
        return $res;
    }

    public function createAnMDARevenueSubheadData(Request $request,$revenueHeadId=null):array
    {
        $status=false;
        $newMDARevenueSubHead = new MDARevenueSubHead();
        if($revenueHeadId !=null){
            $newMDARevenueSubHead->mda_revenue_head_id = $revenueHeadId;
        }
        else{
            $newMDARevenueSubHead->mda_revenue_head_id = $request->mda_revenue_head_id;
        }
        $newMDARevenueSubHead->mda_revenue_subhead_code = $request->mda_revenue_subhead_code;
        $newMDARevenueSubHead->mda_revenue_rule_name = $request->mda_revenue_rule_name;
        if($newMDARevenueSubHead->save()){
            $status=true;
        }
        return ['status'=>$status, 'data'=> $newMDARevenueSubHead];
    }

    public function createAnMDARevenueSubheadAndItems(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $subHeadItem =null;
       
        $request->validate([
            'mda_revenue_subhead_id' => ['required','integer','exists:m_d_a_revenue_sub_heads,id'],
            
            'mda_revenue_subhead_item_code' => ['required','string','unique:m_d_a_revenue_subhead_items,mda_revenue_subhead_item_code'],
                
            'mda_revenue_subhead_item_name' => ['required','string'],
            "revenue_type_id" => ['required',"integer"]
        ]);

        try{
            $subHeadItem = $this->createAnMDARevenueSubheadAndItemsData($request);
           
            if($subHeadItem['status'] == true){
                $status=true;
                $responseMessage="MDA Revenue Subhead Items created successfully";
            }else{
                $responseMessage ="Could not create an MDA Revenue Subhead Items";
            }
            $responseData = $subHeadItem['data'];
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@createAnMDARevenueSubheadAndItems'));
        return $res;
    }

    public function createAnMDARevenueSubheadAndItemsData(Request $request,$subheadId=null):array
    {
        $status = false;
        $subHeadItem = new MDARevenueSubheadItem();
        
        if($subheadId ==null){
            $subHeadItem->mda_revenue_subhead_id = $request->mda_revenue_subhead_id;
        }
        else{
            $subHeadItem->mda_revenue_subhead_id =  $subheadId;
        }
        
        
        $subHeadItem->mda_revenue_subhead_item_code = $request->mda_revenue_subhead_item_code;
        
        $subHeadItem->mda_revenue_subhead_item_name = $request->mda_revenue_subhead_item_name;
        
        $subHeadItem->revenue_type_id = $request->revenue_type_id;
       
        
        if($subHeadItem->save()){
                $status=true;
        }
        return ['status'=>$status, 'data'=> $subHeadItem];
    }

    public function createAndMapNewMDAAndRevenueItem(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;       
        
        $request->validate([
            'mda_revenue_code' => ['required','string','unique:m_d_a_revenue_heads,mda_revenue_code'],
            'mda_revenue_name' => ['required','string'],//head
            
            'mda_revenue_subhead_code' => ['required','string','unique:m_d_a_revenue_sub_heads,mda_revenue_subhead_code'],
            'mda_revenue_rule_name' => ['required','string'],//subhead 
            
            'computation_id' => ['required','integer','exists:m_d_a_computations,id'],
            
            'frequency_id' => ['required','integer','exists:m_d_a_frequencies,id'],
            
            'mda_revenue_subhead_item_code' => ['required','string','unique:m_d_a_revenue_subhead_items,mda_revenue_subhead_item_code'],
                
            'mda_revenue_subhead_item_name' => ['required','string'],
            
            'tax_base_amount' => ['required','numeric','min:0'],
            
            'tax_amount' => ['required','numeric','min:0'],
            
            'percentage' => ['required','numeric','min:0','max:100'],
            'mda_id' => ['required','integer','exists:m_d_a_types,id'],
            "revenue_type_id"=>['required',"integer","exists:revenue_types,id"]
        ]);
        DB::beginTransaction();
        try{
            $mdaID = $request->mda_id;
            $revenueHead = $this->createAnMDARevenueHeadData($request);
            $revenueHeadData = $revenueHead['data'];
            $revenueSubhead = $this->createAnMDARevenueSubheadData($request,$revenueHeadData->id);
            $revenueSubheadData = $revenueSubhead['data'];
            // return $revenueSubheadData;

            $revenueSubheadItem = $this->createAnMDARevenueSubheadAndItemsData($request,$revenueSubheadData->id);

            $revenueSubheadItemData = $revenueSubheadItem['data'];
           
            $mdaToItemMapping = new MDAItemMapping();
            $mdaToItemMapping->mda_id = $mdaID;
            $mdaToItemMapping->subhead_item_id = $revenueSubheadItemData->id;
            $mdaToItemMapping->computation_id = $request->computation_id;
        
            $mdaToItemMapping->frequency_id = $request->frequency_id;

            $mdaToItemMapping->tax_amount = $request->tax_amount;
            $mdaToItemMapping->tax_base_amount = $request->tax_base_amount;

            $mdaToItemMapping->percentage = $request->percentage;

            $mdaToItemMapping->revenue_type_id = $revenueSubheadItemData->revenue_type_id;
            if($mdaToItemMapping->save()){
                DB::commit();
                $status=true;
                $responseMessage = "Data mapped successfully";
            }else{
                DB::rollBack();
                $responseMessage = "Could not map data";
            }
            
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
            DB::rollBack();
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@mapMDAAndSubheadItemOrCreateNewMappedItem'));
        return $res;
    }

    public function mapMDAAndRevenueItem(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;       
        $request->validate([
            'mda_revenue_item_id' => ['required','integer','exists:m_d_a_revenue_subhead_items,id'],
            'mda_id' => ['required','integer','exists:m_d_a_types,id'],
            'computation_id' => ['required','integer','exists:m_d_a_computations,id'],
            
            'frequency_id' => ['required','integer','exists:m_d_a_frequencies,id'],
            
            
            'tax_base_amount' => ['required','numeric','min:0'],
            
            'tax_amount' => ['required','numeric','min:0'],
            
            'percentage' => ['required','numeric','min:0','max:100'],
            // "revenue_type_id" => ['required',"integer","exists:revenue_types,id"]
        ]);

        try{
            $mdaToItemMapping = new MDAItemMapping();
            $revenueType = MDARevenueSubheadItem::find($request->mda_revenue_item_id);
            $mdaToItemMapping->mda_id = $request->mda_id;
            $mdaToItemMapping->subhead_item_id = $request->mda_revenue_item_id;
            $mdaToItemMapping->computation_id = $request->computation_id;
        
            $mdaToItemMapping->frequency_id = $request->frequency_id;

            $mdaToItemMapping->tax_amount = $request->tax_amount;
            $mdaToItemMapping->tax_base_amount = $request->tax_base_amount;

            $mdaToItemMapping->percentage = $request->percentage;

            $mdaToItemMapping->revenue_type_id = $revenueType->revenue_type_id;

            if($mdaToItemMapping->save()){
                $status=true;
                $responseMessage = "Data mapped successfully";
            }else{
                $responseMessage = "Could not map data";
            }

        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@mapMDAAndRevenueItem'));
        return $res;
    }

    public function getMDAs(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        $request->validate(['per_page'=>['nullable','integer']]);
        $mdas = null; 
        $query =[];
        
        try{
            $user = User::find(auth()->id());
            
            if(!$user->hasRole('revenue_super_admin')){
                $query= array_merge($query,['mdaType.status' => MDATypes::ACTIVEITEM]);
            }
            
            $mdas = DB::table("m_d_a_types as mdaType")->where($query)
            ->join("m_d_a_types as supervisory_mda","supervisory_mda.id",'=',"mdaType.supervisory_mda_id")
            ->select(
                'mdaType.mda_ref_no',
                'mdaType.mda_state_code',
                'mdaType.mda_name',
                'mdaType.id',
                'mdaType.supervisory_mda_id',
                'mdaType.status',
                "supervisory_mda.mda_name as supervisory_mda_name"
            )->orderBy('mdaType.updated_at','desc');
            
            if($mdas->count() > 0){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            if($request->per_page){
                $responseData = $mdas->paginate((int) $request->per_page);
            }else{
                $responseData['data'] = $mdas->get();
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getMDAs'));
        return $res;
    }

    public function getAnMDA(Request $request,$id)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
       
        $mda =null;    
        try{
            $mda = DB::table("m_d_a_types")->where(['id'=>$id])->select(
                'mda_ref_no','mda_state_code','mda_name','id'
            )->first();
            
            if($mda){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            $responseData = $mda;
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getAnMDA'));
        return $res;
    }
    public function getAllSubMDAs(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        $request->validate([
            "mda_id"=>['required',"integer","exists:m_d_a_types,id"],
            "per_page" => ['nullable',"integer"]
        ]);
        $mdas =null;
        try{
            $mdaId = $request->mda_id;    
            $mdas = DB::table("m_d_a_types")
            ->where(['supervisory_mda_id'=>$mdaId])
            ->where("m_d_a_types.id","!=",$mdaId)
            ->select(
                'm_d_a_types.mda_ref_no',
                'm_d_a_types.mda_state_code',
                'm_d_a_types.mda_name',
                'm_d_a_types.id',
                'm_d_a_types.supervisory_mda_id',
                'm_d_a_types.status'
            );
            
            if($mdas->count() > 0){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            if($request->per_page){
                $responseData = $mdas->paginate((int) $request->per_page);
            }else{
                $responseData['data'] = $mdas->get();
            }
    
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getAllSubMDAs'));
        return $res;
    }


    public function activateOrDeactiveAnItem(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $request->validate([
            'item_type' => ['required','string',Rule::in(MDATypes::revenueItems())],
            'item_id' => ['required','integer'],
            'item_status' =>['required','string',Rule::in(['active','inactive'])]
        ]);

        try{
            $itemType = $request->item_type;
            $itemId = $request->item_id;
            $itemStatus = $request->item_status;
            $itemToUpdate =null;
            
            if($itemType == MDATypes::MDA){
                $itemToUpdate = MDATypes::where(['id' => $itemId])->first();
                if($itemStatus == MDATypes::INACTIVEITEM &&  count(
                    self::checkIfAnItemIsUsedForAssessmentBeforeDectivating(
                        'm_d_a_assessments',$itemId, 'mda_id'
                    )
                ) > 0
                ){
                    $responseMessage = "This $itemType is associated with an assessment and cannot be made inactive ";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@activateOrDeactiveAnItem'));
                    return $res;  
                }
                $itemToUpdate->status = $itemStatus;
            }
            if($itemType == MDATypes::REVENUEHEAD){
                $itemToUpdate = MDARevenueHead::where(['id' => $itemId])->first();
                $itemToUpdate->status = $itemStatus;
            }
            
            if($itemType == MDATypes::REVENUESUBHEAD){
                $itemToUpdate = MDARevenueSubHead::where(['id' => $itemId])->first();
                $itemToUpdate->status = $itemStatus;
            }
            if($itemType == MDATypes::ITEMANDMDA){
                $itemToUpdate = MDAItemMapping::where(['id' => $itemId])->first();
                $itemToUpdate->status = $itemStatus;
            }

            if($itemType == MDATypes::REVENUESUBHEADITEM){
                $itemToUpdate = MDARevenueSubheadItem::where(['id' => $itemId])->first();
                if($itemStatus == MDATypes::INACTIVEITEM &&  count(
                    self::checkIfAnItemIsUsedForAssessmentBeforeDectivating(
                        'm_d_a_assessment_records',$itemId, 'mda_assessment_type_id'
                    )
                ) > 0
                ){
                    $responseMessage = "This $itemType is associated with an assessment and cannot be made inactive ";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@activateOrDeactiveAnItem'));
                    return $res;  
                }
                $itemToUpdate->status = $itemStatus;
            }

            if($itemType == MDATypes::MDAASSESSMENT){
                $itemToUpdate = MDAAssessment::where(['id' => $itemId])->first();
                if($itemStatus == MDATypes::INACTIVEITEM ){
                    $checkForObjection = MDAAssessmentAppeal::where(['mda_assessment_id'=>$itemToUpdate->id])->first();
                    if($checkForObjection && ($checkForObjection->status == MDAAssessmentAppeal::INVITED_MEETING || $checkForObjection->status == MDAAssessmentAppeal::DEFAULT)){
                       
                        $responseMessage = "This $itemType is associated with an objection and cannot be made inactive ";
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@activateOrDeactiveAnItem'));
                        return $res;  

                    }
                }
                
                $itemToUpdate->active_status = $itemStatus;
            }

            
            if($itemToUpdate->save()){
                $responseMessage = "$itemType updated successfully";
                $status = true;
            }else{
                $responseMessage = "$itemType could not be updated";
                
            }
            $responseData = $itemToUpdate;

        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@activateOrDeactiveAnItem'));
        return $res;
    }
   
    public function updateAnItem(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $request->validate([
            'item_type' => ['required','string',Rule::in(MDATypes::revenueItems())],
            'item_id' => ['required','integer'],
        ]);

        try{
            $itemType = $request->item_type;
            $itemId = $request->item_id;

            $itemToUpdate =null;

            // MDA updates
            if($itemType == MDATypes::MDA){
                $itemToUpdate = MDATypes::where(['id' => $itemId])->first();
                if($request->filled('mda_name')){
                    $itemToUpdate->mda_name = $request->mda_name;
                }
            }
            
            // Revenue head updates
            if($itemType == MDATypes::REVENUEHEAD){
                $itemToUpdate = MDARevenueHead::where(['id' => $itemId])->first();
                if($request->filled('mda_revenue_name')){
                    $itemToUpdate->mda_revenue_name = $request->mda_revenue_name;
                }
            }
            
            // Revevnue Subhead updates 
            if($itemType == MDATypes::REVENUESUBHEAD){
                $itemToUpdate = MDARevenueSubHead::where(['id' => $itemId])->first();
                if($request->filled('mda_revenue_rule_name')){
                    $itemToUpdate->mda_revenue_rule_name = $request->mda_revenue_rule_name;
                }

                if($request->filled('mda_revenue_head_id')){
                    $itemToUpdate->mda_revenue_head_id = $request->mda_revenue_head_id;
                }
            }

            // Revenue Subhaed Items updates
            if($itemType == MDATypes::REVENUESUBHEADITEM){
                $itemToUpdate = MDARevenueSubheadItem::where(['id' => $itemId])->first();
                if($request->filled('mda_revenue_subhead_item_name')){
                    $itemToUpdate->mda_revenue_subhead_item_name= $request->mda_revenue_subhead_item_name;
                }

                if($request->filled('mda_revenue_subhead_id')){
                    $itemToUpdate->mda_revenue_subhead_id= $request->mda_revenue_subhead_id;
                }

                if($request->filled('tax_base_amount')){
                    $itemToUpdate->tax_base_amount= $request->tax_base_amount;
                }

                if($request->filled('tax_amount')){
                    $itemToUpdate->tax_amount= $request->tax_amount;
                }

                if($request->filled('percentage')){
                    $itemToUpdate->percentage= $request->percentage;
                }

                if($request->filled('computation_id')){
                    $itemToUpdate->computation_id= $request->computation_id;
                }
                
                if($request->filled('frequency_id')){
                    $itemToUpdate->frequency_id= $request->frequency_id;
                }
                    
            }

            // Assessment updates will be decided later
            if($itemType == MDATypes::MDAASSESSMENT){
                $itemToUpdate = MDAAssessment::where(['id' => $itemId])->first();
            }

            if($itemToUpdate ==null){
                $responseMessage= "Invalid detaild supplied for $itemType";
            }elseif( $itemToUpdate !=null&& $itemToUpdate->save()){
                $responseMessage = "$itemType updated successfully";
                $status = true;
            }else{
                $responseMessage = "$itemType could not be updated";
                
            }
            $responseData = $itemToUpdate;

        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@updateAnItem'));
        return $res;
    }

    public function getAllRevenueSubheadItemByMDAId(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $request->validate([
            'mda_id' => ['required','integer','exists:m_d_a_types,id'],
            'per_page' => ['nullable','integer']
        ]);
        try{
            $mdaToItemsMappings = DB::table("m_d_a_item_mappings")->where(['mda_id' => $request->mda_id])->pluck('subhead_item_id');
            
            $releatedItemsToMDAId = DB::table('m_d_a_revenue_subhead_items')
                                    ->whereIn('m_d_a_revenue_subhead_items.id',$mdaToItemsMappings)
                                    ->leftJoin('m_d_a_revenue_sub_heads','m_d_a_revenue_sub_heads.id','m_d_a_revenue_subhead_items.mda_revenue_subhead_id')

                                    ->leftJoin('m_d_a_item_mappings','m_d_a_item_mappings.subhead_item_id','m_d_a_revenue_subhead_items.id')

                                    ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')

                                    ->leftJoin('m_d_a_frequencies','m_d_a_frequencies.id','m_d_a_item_mappings.frequency_id')

                                    ->leftJoin('m_d_a_computations','m_d_a_computations.id','m_d_a_item_mappings.computation_id')
                                    
                                    ->select(
                                        'm_d_a_revenue_subhead_items.mda_revenue_subhead_item_code',
                                        'm_d_a_revenue_subhead_items.mda_revenue_subhead_item_name',
                                        'm_d_a_revenue_subhead_items.revenue_type_id',
                                        'm_d_a_item_mappings.tax_base_amount',
                                        'm_d_a_item_mappings.tax_amount',
                                        'm_d_a_item_mappings.percentage',
                                        'm_d_a_item_mappings.subhead_item_id as revenue_item_id',
                                        'm_d_a_item_mappings.frequency_id',
                                        'm_d_a_item_mappings.computation_id',
                                        'm_d_a_item_mappings.status',
                                        'm_d_a_item_mappings.id as subhead_item_id',
                                        'm_d_a_item_mappings.id',
                                        'm_d_a_revenue_sub_heads.mda_revenue_rule_name',
                                        'm_d_a_revenue_sub_heads.mda_revenue_subhead_code',
                                        'm_d_a_revenue_heads.mda_revenue_code',
                                        
                                        'm_d_a_revenue_heads.mda_revenue_name',
                                        
                                        'm_d_a_computations.mda_computation_name as computation_name',
                                        
                                        'm_d_a_frequencies.mda_frequency as frequency_name'
                                    );
            if($request->per_page){
                $responseData = $releatedItemsToMDAId->paginate((int) $request->per_page);
            }
            else{
                $responseData['data'] = $releatedItemsToMDAId->get();
            }

            if($releatedItemsToMDAId->count() > 0){
                $responseMessage = "Data found";
                $status = true;
            }else {$responseMessage = "No data was found";}
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getAllRevenueSubheadItemByMDAId'));
        return $res;
    }

    public function getAllRevenueHeads(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        $request->validate(['per_page'=>['nullable','integer']]);
        $mdas = null; 
        $query =[];
        
        try{
            $user = User::find(auth()->id());
            if(!$user->hasRole('revenue_super_admin')){
                $query= array_merge($query,['status' => MDATypes::ACTIVEITEM]);
            }
            
            $mdas = DB::table("m_d_a_revenue_heads")->where($query)->select(
                'mda_revenue_name','mda_revenue_code','id','status'
            )->orderBy('updated_at','desc');
            
            if($mdas->count() >0){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            if($request->per_page){
                $responseData = $mdas->paginate((int) $request->per_page);
            }else{
                $responseData['data'] = $mdas->get();
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getAllRevenueHeads'));
        return $res;
    }
    
    public function getASingleRevenueHead(Request $request,$id)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        $request->validate(['per_page'=>['nullable','integer']]);
        $mdas = null; 
        
        try{
            $query =['id'=>$id];
            
            $mdas = DB::table("m_d_a_revenue_heads")->where($query)->select(
                'mda_revenue_name','mda_revenue_code','id','status'
                )->first();
                
                $responseData = $mdas;
                
                if($mdas){
                    $status=true;
                    $responseMessage = "Query Ok";
                }else{
                $responseMessage = "No Data was found";
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getASingleRevenueHead'));
        return $res;
    }


    public function getAllRevenueSubheads(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        $request->validate([
            'per_page'=>['nullable','integer'],
            "revenue_head_id" => ['nullable','integer']
        ]);
        $revenueSubHead = null; 
        $query = [];
        try{
            
            if($request->filled('revenue_head_id')){
                $query= array_merge($query,['m_d_a_revenue_sub_heads.mda_revenue_head_id' => $request->revenue_head_id]);
            }

            $user = User::find(auth()->id());
            if(!$user->hasRole('revenue_super_admin')){
                $query= array_merge($query,['m_d_a_revenue_sub_heads.status' => MDATypes::ACTIVEITEM]);
            }
            
            $revenueSubHead = DB::table("m_d_a_revenue_sub_heads")->where($query)
            ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')
            ->select(
                'm_d_a_revenue_heads.mda_revenue_name','m_d_a_revenue_sub_heads.*','m_d_a_revenue_heads.mda_revenue_code')->orderBy('updated_at','desc');
            
            if($revenueSubHead->count() >0){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }

            if($request->per_page){
                $responseData = $revenueSubHead->paginate((int) $request->per_page);
            }else{
                $responseData['data'] = $revenueSubHead->get();
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getAllRevenueSubheads'));
        return $res;
    }
    
    public function getASingleRevenueSubhead(Request $request,$id)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        $request->validate(['per_page'=>['nullable','integer']]);
        $revenueSubHead = null; 
        $query =['m_d_a_revenue_sub_heads.id'=> $id];
        
        try{
            
            $revenueSubHead = DB::table("m_d_a_revenue_sub_heads")->where($query)
            ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')
            ->select(
                'm_d_a_revenue_heads.mda_revenue_name','m_d_a_revenue_sub_heads.*','m_d_a_revenue_heads.mda_revenue_code')->first();
            if($revenueSubHead){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            $responseData = $revenueSubHead;
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getASingleRevenueSubhead'));
        return $res;
    }

    public function getAllRevenueSubheadItems(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        $request->validate([
            'per_page'=>['nullable','integer'],
            "revenue_sub_head_id" => ['nullable','integer']
        ]);
        $revenueSubHeadItems = null; 
        $query =[];
        
        try{
            $user = User::find(auth()->id());
            if(!$user->hasRole('revenue_super_admin')){
                $query= array_merge($query,['m_d_a_revenue_subhead_items.status' => MDATypes::ACTIVEITEM]);
            }
            
            if($request->filled('revenue_sub_head_id')){
                $query= array_merge($query,
                ['m_d_a_revenue_subhead_items.mda_revenue_subhead_id' => $request->revenue_sub_head_id]
                );
            }
        
            
            $revenueSubHeadItems = DB::table("m_d_a_revenue_subhead_items")->where($query)
            ->leftJoin('m_d_a_revenue_sub_heads','m_d_a_revenue_sub_heads.id','m_d_a_revenue_subhead_items.mda_revenue_subhead_id')
            ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')
            ->leftJoin('m_d_a_item_mappings','m_d_a_item_mappings.subhead_item_id','m_d_a_revenue_subhead_items.id')
            ->leftJoin('m_d_a_types','m_d_a_types.id','m_d_a_item_mappings.mda_id')
            ->select(
                'm_d_a_revenue_subhead_items.*',
                'm_d_a_revenue_sub_heads.mda_revenue_subhead_code',
                'm_d_a_revenue_sub_heads.mda_revenue_rule_name',
                'm_d_a_revenue_heads.mda_revenue_name',
                'm_d_a_types.mda_name',
                'm_d_a_revenue_heads.mda_revenue_code')->orderBy('updated_at','desc');
            
            if($revenueSubHeadItems->count() >0){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            if($request->per_page){
                $responseData = $revenueSubHeadItems->paginate((int) $request->per_page);
            }else{
                $responseData['data'] = $revenueSubHeadItems->get();
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getAllRevenueSubheadItems'));
        return $res;
    }
   
    public function getSingleRevenueSubheadItem(Request $request,$id)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        $revenueSubHeadItem = null; 
        $query =['m_d_a_revenue_subhead_items.id'=>$id];
        
        try{
            
            $revenueSubHeadItem = DB::table("m_d_a_revenue_subhead_items")->where($query)
            ->leftJoin('m_d_a_revenue_sub_heads','m_d_a_revenue_sub_heads.id','m_d_a_revenue_subhead_items.mda_revenue_subhead_id')
            ->leftJoin('m_d_a_revenue_heads','m_d_a_revenue_heads.id','m_d_a_revenue_sub_heads.mda_revenue_head_id')
            ->select(
                'm_d_a_revenue_subhead_items.*',
                'm_d_a_revenue_sub_heads.mda_revenue_subhead_code',
                'm_d_a_revenue_sub_heads.mda_revenue_rule_name',
                'm_d_a_revenue_heads.mda_revenue_name',
                'm_d_a_revenue_heads.mda_revenue_code')->first();
            if($revenueSubHeadItem){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            $responseData = $revenueSubHeadItem;
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getSingleRevenueSubheadItem'));
        return $res;
    }

    

    public function getBusinessesForMDAsAssessment(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        $businesses = null; 
        $query =[];
        
        $user = User::find(auth()->id());
        
        if($user->actingForCorporate()){

            $corporateUser = Corporate::find($user->corporate_id);
           
           $request->merge(['business_owner_id'=>$corporateUser->id]);
           $request->merge(['taxpayer_type' => MDATypes::CORPORATETAXPAYER]);
        }
        elseif($user->actingForIndividual()){
            $individualUser = Individual::find($user->individual_id);

            $request->merge(['taxpayer_type' => MDATypes::INDIVIDUALTAXPAYER]);

            $request->merge(['business_owner_id'=>$individualUser->id]);

        }
        
        
        $request->validate([
            'per_page'=>['nullable','integer'],
            'business_owner_id' => ['required','integer'],
            'taxpayer_type' => ['required','string',Rule::in([MDATypes::CORPORATETAXPAYER,MDATypes::INDIVIDUALTAXPAYER])]
        ]);
        
        try{
            if($request->taxpayer_type == MDATypes::CORPORATETAXPAYER){
                $query = array_merge($query,[
                'asset_taxpayer.corporate_id'=>$request->business_owner_id,
                ]);
                $businessOwnerName= "corporates.company_name as  business_owner_name";
                $businessOwnerPhone = "corporates.phone as business_owner_phone";
                $businessOwnerId= "asset_taxpayer.corporate_id as  business_owner_id";
            }elseif($request->taxpayer_type == MDATypes::INDIVIDUALTAXPAYER){
                $query = array_merge($query,[
                    'asset_taxpayer.individual_id'=>$request->business_owner_id,
                ]);
                $businessOwnerId= "asset_taxpayer.individual_id as  business_owner_id";
                $businessOwnerName = "individuals.first_name as business_owner_name";
                $businessOwnerPhone = "individuals.phone as business_owner_phone";
            }
            
            $businesses = DB::table("asset_taxpayer")->where($query)
            ->where(function($q){
                $q->where('asset_taxpayer.business_id','>',0)
                ->whereNotNull('asset_taxpayer.business_id');
            })
            ->leftJoin('businesses','businesses.id','asset_taxpayer.business_id')
            ->leftJoin('corporates','corporates.id','asset_taxpayer.corporate_id')
            ->leftJoin('individuals','individuals.id','asset_taxpayer.individual_id')
            ->select(
                "businesses.id",
                "businesses.business_id",
                "businesses.business_size",
                "businesses.business_operation",
                "businesses.business_name",
                "businesses.contact_name",
                "businesses.phone_number",
                $businessOwnerId,
                $businessOwnerName,
                $businessOwnerPhone
            );
            
            if($request->per_page){
                $businesses = $businesses->paginate((int) $request->per_page);
                $responseData = $businesses;
            }else{
                $businesses = $businesses->get();
                $responseData['data'] = $businesses;
            }
            if(count($businesses) > 0 ){
                $responseMessage = "Data found";
                $status=true;
            }else{
                $responseMessage = "No data was found";
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getBusinessesForMDAsAssessment'));
        return $res;
    }

    public function getMDAsOtherMasterData(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;   
        
        try{
            
            $computationType = MDAComputation::all();
            $frequencies = MDAFrequency::all();
            $revenueType = RevenueType::all(['id','revenue_type as name']);
            
            if(count($computationType)> 0 && count($frequencies) > 0){
                $status=true;
                $responseMessage = "Query Ok";
            }else{$responseMessage = "Invalid query";}
            $responseData = [
                'computation' => $computationType,
                'frequency'=>$frequencies,
                "revenueType" => $revenueType
            ];
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getMDAsOtherMasterData'));
        return $res;
    }

    public static function checkIfAnItemIsUsedForAssessmentBeforeDectivating(
        string $itemTable, int $itemID, string $keyInTheTabe='id')
    {
        return DB::table($itemTable)->where([$keyInTheTabe => $itemID])->get();
        
    }
    
    public function getSupervisoryMda(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $request->validate([
            "per_page"=>['nullable',"integer"]
        ]);  
        
        try{
            
            $supervisoryMdas = DB::table("m_d_a_types")->groupBy("supervisory_mda_id");
            if($supervisoryMdas->count() > 0){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            if($request->per_page){
                $responseData = $supervisoryMdas->paginate((int) $request->per_page);
            }else{
                $responseData['data'] = $supervisoryMdas->get();
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getSupervisoryMda'));
        return $res;
    }

    public function getMDAsForCBS(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error =null;
        $status=false;
        $request->validate([
            "per_page"=>['nullable',"integer"]
        ]);  
        
        try{
            
            $supervisoryMdas = DB::table("m_d_a_types");
            if($supervisoryMdas->count() > 0){
                $status=true;
                $responseMessage = "Query Ok";
            }else{
                $responseMessage = "No Data was found";
            }
            if($request->per_page){
                $responseData = $supervisoryMdas->paginate((int) $request->per_page);
            }else{
                $responseData['data'] = $supervisoryMdas->get();
            }
        }catch(Throwable $e){
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'MDAsMasterDataController@getMDAsForCBS'));
        return $res;
    }
}

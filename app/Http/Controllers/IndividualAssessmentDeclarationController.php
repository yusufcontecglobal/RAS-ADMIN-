<?php

namespace App\Http\Controllers;

use App\Models\DDeduction;
use App\Models\DeclerationRecord;
use App\Models\DIncome;
use App\Models\DRelief;
use App\Models\Individual;
use App\Models\IndividualAssessmentDeclaration;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\LogUtils;
use App\Services\TokenGenerator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
class IndividualAssessmentDeclarationController extends Controller
{

    // public function __construct($deduction)
    // {
    //     $this->deduction = $deduction;
    // }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function getDeclaration(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if ($user->actingForIndividual()) {
            $request->merge([
                'individual_id' => auth()->user()->individual_id
            ]);
        }

        $request->validate([
            'individual_id'  => 'integer|required|exists:individuals,id',
            'year' => ['required','date_format:Y']
        ]);

        try {

            $individual = Individual::where('id', $request->individual_id)->first();
            $individualDeclaration = DIncome::where(['individual_id'=>$request->individual_id,'year' => $request->year])->first();

            // if ($user->actingForRevenue() && ($user->tax_office_id !== $individual->tax_office_id)) {
            //     $responseMessage = "It seams individual does not belong to your tax office.";
            // } else 
            if (!$individualDeclaration) {
                $responseMessage = "Declaration record does not exist.";
            } else {

                $response['income_info'] = DIncome::where(['individual_id'=>$request->individual_id,'year' => $request->year])->first();
                $response['deduction_info'] = DDeduction::where(['individual_id'=>$request->individual_id,'year' => $request->year])->first();
                $response['relief_info'] = DRelief::where(['individual_id'=>$request->individual_id,'year' => $request->year])->first();

                $responseMessage = "Record Fetched successfully.";
                $responseData = $response;
                $status = true;
            }
        } catch (\Throwable $e) {
            $responseMessage =  "An error occurred.";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Individual Assessment Declaration'));

        return response()->json($res);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        if(auth()->user()->role->reference_id === 3) {
            $request->validate([
                'taxpayer_id'       => 'required',
            ]);
            $individual = Individual::where('taxpayer_id', $request->taxpayer_id)->first();
            if ($individual){
                $taxpayerName = $individual->first_name." ".$individual->surname;
            } else{
                $responseMessage = "It seems taxpayer id(".$request->taxpayer_id.") does not belong to the individual.";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Taxpayer Id validate for File Declaration'));
                return response()->json($res);
            }
            $request->merge([
                'individual_id' => $individual->id,
                'created_by' => auth()->user()->id,
            ]);
        }
        if(auth()->user()->role->reference_id === 8) {
            // $individual = Individual::where([''])
            $request->merge([
                'individual_id' => auth()->user()->individual_id,
                'created_by' => auth()->user()->id,
            ]);
        }

        DB::beginTransaction();

        $user = User::find(auth()->id());

        if ($user->actingForIndividual()) {
            $individual = Individual::find($user->individual_id);
            $request->merge([
                'individual_id' => auth()->user()->individual_id,
                'taxpayer_id' => $individual->taxpayer_id
            ]);
        }

        if ($user->actingForRevenue()) {
            $request->merge([
                'individual_id' => $request->individual_id,
            ]);
        }

        
        $declearedID = TokenGenerator::makeDeclerationID();

        $validatedIncomeData = $request->validate([
            'individual_id'                  => 'required|integer|exists:individuals,id',
            'year' => ['required','date_format:Y','after:2017',"before:" .( Carbon::now()->format('Y')) ],
            'incomes'                        => 'required|array',
            'incomes.trade_business_income'  => 'numeric|required|min:0',
            'incomes.employment_income'      => 'numeric|required|min:0',
            'incomes.consultancy_fee'        => 'numeric|required|min:0',
            'incomes.other_income'           => 'numeric|required|min:0',
            'incomes.director_fee'           => 'numeric|required|min:0',
            'incomes.benefit_in_kind'        => 'numeric|required|min:0',
            'incomes.terminal_bonus'         => 'numeric|required|min:0',
            'incomes.contract'               => 'numeric|required|min:0',
            'incomes.allowance'              => 'numeric|required|min:0',
            'incomes.profit_sharing'         => 'numeric|required|min:0',
            'incomes.commission'             => 'numeric|required|min:0',
            'incomes.total_income'           => 'numeric|min:0',
            'incomes.gross_income'           => 'numeric|min:0',
        ]);

        $validatedDeductionData = $request->validate([
            'deductions'                     => 'required|array',
            'deductions.gratuities'          => 'numeric|required|min:0',
            'deductions.bonus'               => 'numeric|required|min:0',
            'deductions.other_deductions'    => 'numeric|required|min:0',
            'deductions.losses'              => 'numeric|required|min:0',
            'deductions.balancing_allowance' => 'numeric|required|min:0',
            'deductions.capital_allowance'   => 'numeric|required|min:0'
        ]);

        $validatedReliefData = $request->validate([
            'reliefs'                        => 'required|array',
            'reliefs.nhis'                   => 'numeric|required|min:0',
            'reliefs.nhf'                    => 'numeric|required|min:0',
            'reliefs.life_assurance'         => 'numeric|required|min:0',
            'reliefs.nps'                    => 'numeric|required|min:0',
        ]);

        try {


            $incomes = [
                'individual_id'       => $request->individual_id,
                'trade_business_income'  => is_null($request['incomes']['trade_business_income']) ? 0 : $request['incomes']['trade_business_income'],
                'employment_income'      => is_null($request['incomes']['employment_income']) ? 0 : $request['incomes']['employment_income'],
                'consultancy_fee'        => is_null($request['incomes']['consultancy_fee']) ? 0 : $request['incomes']['consultancy_fee'],
                'other_income'           => is_null($request['incomes']['other_income']) ? 0 : $request['incomes']['other_income'],
                'director_fee'           => is_null($request['incomes']['director_fee']) ? 0 : $request['incomes']['director_fee'],
                'benefit_in_kind'        => is_null($request['incomes']['benefit_in_kind']) ? 0 : $request['incomes']['benefit_in_kind'],
                'terminal_bonus'         => is_null($request['incomes']['terminal_bonus']) ? 0 : $request['incomes']['terminal_bonus'],
                'contract'               => is_null($request['incomes']['contract']) ? 0 : $request['incomes']['contract'],
                'allowance'              => is_null($request['incomes']['allowance']) ? 0 : $request['incomes']['allowance'],
                'profit_sharing'         => is_null($request['incomes']['profit_sharing']) ? 0 : $request['incomes']['profit_sharing'],
                'commission'             => is_null($request['incomes']['commission']) ? 0 : $request['incomes']['commission'],

                'total_income'           => $request['incomes']['total_income'] ?? 0,
                'gross_income'           => $request['incomes']['gross_income'] ?? 0,


                'interest'               => is_null($request['incomes']['interest']) ? 0 : $request['incomes']['interest'],
                'royalty'                => is_null($request['incomes']['royalty']) ? 0 : $request['incomes']['royalty'],
                'rent'                   => is_null($request['incomes']['rent']) ? 0 : $request['incomes']['rent'],
                'balancing_charge'       => is_null($request['incomes']['balancing_charge']) ? 0 : $request['incomes']['balancing_charge'],
                'created_by'             => $request->created_by,
                'taxpayer_id'            => $request->taxpayer_id ?? "",
                'taxpayer_name'          => $taxpayerName ?? "",
                "year"                   => $request->year,
                'decleration_id'         => $declearedID,
            ];

            $deductions = [
                'gratuities'          => is_null($request['deductions']['gratuities']) ? 0 : $request['deductions']['gratuities'],
                'bonus'               => is_null($request['deductions']['bonus']) ? 0 : $request['deductions']['bonus'],
                'other_deductions'    => is_null($request['deductions']['other_deductions']) ? 0 : $request['deductions']['other_deductions'],
                'losses'              => is_null($request['deductions']['losses']) ? 0 : $request['deductions']['losses'],
                'balancing_allowance' => is_null($request['deductions']['balancing_allowance']) ? 0 : $request['deductions']['balancing_allowance'],
                'capital_allowance'   => is_null($request['deductions']['capital_allowance']) ? 0 : $request['deductions']['capital_allowance'],
                'individual_id'       => $request->individual_id,
                'created_by'          => $request->created_by,
                'taxpayer_id'         => $request->taxpayer_id ?? "",
                'taxpayer_name'       => $taxpayerName ?? "",
                "year"                => $request->year,
                'decleration_id'      => $declearedID
            ];

            $reliefs = [
                'nhis'                   => is_null($request['reliefs']['nhis']) ? 0 : $request['reliefs']['nhis'],
                'nhf'                    => is_null($request['reliefs']['nhf']) ? 0 : $request['reliefs']['nhf'],
                'life_assurance'         => is_null($request['reliefs']['life_assurance']) ? 0 : $request['reliefs']['life_assurance'],
                'nps'                    => is_null($request['reliefs']['nps']) ? 0 : $request['reliefs']['nps'],
                'individual_id'          => $request->individual_id,
                'created_by'             => $request->created_by,
                'taxpayer_id'            => $request->taxpayer_id ?? "",
                'taxpayer_name'          => $taxpayerName ?? "",
                "year"                   => $request->year,
                'decleration_id'         => $declearedID
            ];
            
            
            $individual = Individual::where('id', $request->individual_id)->first();
           
            
            $individualDeclaration = DeclerationRecord::where(['taxpayer_id'=> $request->taxpayer_id,'year'=>$request->year])->first();
           

            if($user->actingForRevenue() && ($user->tax_office_id !== $individual->tax_office_id)) {
                $responseMessage = "It seams individual does not belong to your tax office.";
            } 
            if ($individualDeclaration) {
                $responseMessage = "Declaration record already exist for this year $request->year. Please update it instead.";
            } else {

                $record = AssessmentUtils::verifyIndividualAssessmentRequestTax($request);
                if(!$record['status']) {
                    $responseMessage = $record['message'];
                    $responseData = $record['data'];
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'File Declaration'));
                    return response()->json($res);
                } 
              $dIncome=  DIncome::create($incomes);
               $dDeduction= DDeduction::create($deductions);

                // merge computed values
                $reliefs['cra'] = $record['data']['cra'];

               $dRelief = DRelief::create($reliefs);
              $declearationRecord = [
                   'year' => $request->year,
                   'taxpayer_id' => $individual->taxpayer_id,
                   'decleration_id' => $declearedID,
                    'd_reliefs_id' => $dRelief->id,
                    'd_income_id' => $dIncome->id,
                    'd_deduction_id' => $dDeduction->id,
                    'created_by_app_id' => $user->application_id ,
                    'tax_office_id' => $user->tax_office_id
              ];

              DeclerationRecord::create($declearationRecord);

                DB::commit();
                $responseMessage = "Declaration created successfully.";
                $responseData = "success";
                $status = true;
            }
        } catch (\Throwable $e) {
            DB::rollBack();
            $responseMessage =  "An error occurred.";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create Individual Assessment Declaration'));

        return response()->json($res);
    }

    public function updateDeclaration(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $request->validate(['year'=>['required','date_format:Y']]);

        if(auth()->user()->role->reference_id === 3) { // revenue_editor
            $request->validate([
                'taxpayer_id'       => 'required',
            ]);
            $individual = Individual::where('taxpayer_id', $request->taxpayer_id)->first();
            if ($individual){
                $taxpayerName = $individual->first_name." ".$individual->surname;
            } else{
                $responseMessage = "It seems taxpayer id(".$request->taxpayer_id.") does not belong to the individual.";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Taxpayer Id validate for File Declaration'));
                return response()->json($res);
            }
            $request->merge([
                'individual_id' => $individual->id,
                'created_by' => auth()->user()->id,
            ]);
        }

        if(auth()->user()->role->reference_id === 8) { // individual
            $request->merge([
                'individual_id' => auth()->user()->individual_id,
                'created_by' => auth()->user()->id,
            ]);
        }

        DB::beginTransaction();
        $user = User::find(auth()->id());

        if ($user->actingForIndividual()) { // individual
            $request->merge([
                'individual_id' => auth()->user()->individual_id
            ]);
        }

        if ($user->actingForRevenue()) { // any admin
            $request->merge([
                'individual_id' => $request->individual_id,
            ]);
        }
        
        $validatedIncomeData = $request->validate([
            'individual_id'                  => 'required|integer|exists:individuals,id',
            'year' => ['required','date_format:Y','after:2017',"before:" .( Carbon::now()->format('Y') + 1) ],
            'incomes'                        => 'required|required|array',
            'incomes.trade_business_income'  => 'required|required|min:0',
            'incomes.employment_income'      => 'numeric|required|min:0',
            'incomes.consultancy_fee'        => 'numeric|required|min:0',
            'incomes.other_income'           => 'numeric|required|min:0',
            'incomes.director_fee'           => 'numeric|required|min:0',
            'incomes.benefit_in_kind'        => 'numeric|required|min:0',
            'incomes.terminal_bonus'         => 'numeric|required|min:0',
            'incomes.contract'               => 'numeric|required|min:0',
            'incomes.allowance'              => 'numeric|required|min:0',
            'incomes.profit_sharing'         => 'numeric|required|min:0',
            'incomes.commission'             => 'numeric|required|min:0',
            'incomes.total_income'           => 'numeric|min:0',
            'incomes.gross_income'           => 'numeric|min:0',
        ]);

        $validatedDeductionData = $request->validate([
            'deductions'                     => 'required|required|array',
            'deductions.gratuities'          => 'numeric|required|min:0',
            'deductions.bonus'               => 'numeric|required|min:0',
            'deductions.other_deductions'    => 'numeric|required|min:0',
            'deductions.losses'              => 'numeric|required|min:0',
            'deductions.balancing_allowance' => 'numeric|required|min:0',
            'deductions.capital_allowance'   => 'numeric|required|min:0'
        ]);

        $validatedReliefData = $request->validate([
            'reliefs'                        => 'required|required|array',
            'reliefs.nhis'                   => 'numeric|required|min:0',
            'reliefs.nhf'                    => 'numeric|required|min:0',
            'reliefs.life_assurance'         => 'numeric|required|min:0',
            'reliefs.nps'                    => 'numeric|required|min:0',
        ]);

        try {

            $incomes = [
                'trade_business_income'  => is_null($request['incomes']['trade_business_income']) ? 0 : $request['incomes']['trade_business_income'],
                'employment_income'      => is_null($request['incomes']['employment_income']) ? 0 : $request['incomes']['employment_income'],
                'consultancy_fee'        => is_null($request['incomes']['consultancy_fee']) ? 0 : $request['incomes']['consultancy_fee'],
                'other_income'           => is_null($request['incomes']['other_income']) ? 0 : $request['incomes']['other_income'],
                'director_fee'           => is_null($request['incomes']['director_fee']) ? 0 : $request['incomes']['director_fee'],
                'benefit_in_kind'        => is_null($request['incomes']['benefit_in_kind']) ? 0 : $request['incomes']['benefit_in_kind'],
                'terminal_bonus'         => is_null($request['incomes']['terminal_bonus']) ? 0 : $request['incomes']['terminal_bonus'],
                'contract'               => is_null($request['incomes']['contract']) ? 0 : $request['incomes']['contract'],
                'allowance'              => is_null($request['incomes']['allowance']) ? 0 : $request['incomes']['allowance'],
                'profit_sharing'         => is_null($request['incomes']['profit_sharing']) ? 0 : $request['incomes']['profit_sharing'],
                'commission'             => is_null($request['incomes']['commission']) ? 0 : $request['incomes']['commission'],

                'total_income'           => $request['incomes']['total_income'] ?? 0,
                'gross_income'           => $request['incomes']['gross_income'] ?? 0,

                'interest'               => is_null($request['incomes']['interest']) ? 0 : $request['incomes']['interest'],
                'royalty'                => is_null($request['incomes']['royalty']) ? 0 : $request['incomes']['royalty'],
                'rent'                   => is_null($request['incomes']['rent']) ? 0 : $request['incomes']['rent'],
                'balancing_charge'       => is_null($request['incomes']['balancing_charge']) ? 0 : $request['incomes']['balancing_charge'],
                // 'created_by'             => $request->created_by,
                'taxpayer_id'            => $request->taxpayer_id ?? "",
                'taxpayer_name'          => $taxpayerName ?? ""
            ];

            $deductions = [
                'gratuities'          => is_null($request['deductions']['gratuities']) ? 0 : $request['deductions']['gratuities'],
                'bonus'               => is_null($request['deductions']['bonus']) ? 0 : $request['deductions']['bonus'],
                'other_deductions'    => is_null($request['deductions']['other_deductions']) ? 0 : $request['deductions']['other_deductions'],
                'losses'              => is_null($request['deductions']['losses']) ? 0 : $request['deductions']['losses'],
                'balancing_allowance' => is_null($request['deductions']['balancing_allowance']) ? 0 : $request['deductions']['balancing_allowance'],
                'capital_allowance'   => is_null($request['deductions']['capital_allowance']) ? 0 : $request['deductions']['capital_allowance'],
                // 'created_by'          => $request->created_by,
                'taxpayer_id'         => $request->taxpayer_id ?? "",
                'taxpayer_name'       => $taxpayerName ?? ""
            ];

            $reliefs = [
                'nhis'                   => is_null($request['reliefs']['nhis']) ? 0 : $request['reliefs']['nhis'],
                'nhf'                    => is_null($request['reliefs']['nhf']) ? 0 : $request['reliefs']['nhf'],
                'life_assurance'         => is_null($request['reliefs']['life_assurance']) ? 0 : $request['reliefs']['life_assurance'],
                'nps'                    => is_null($request['reliefs']['nps']) ? 0 : $request['reliefs']['nps'],
                'created_by'             => $request->created_by,
                'taxpayer_id'            => $request->taxpayer_id ?? "",
                'taxpayer_name'          => $taxpayerName ?? ""
            ];

            $individual = Individual::where('id', $request->individual_id)->first();
            $individualDeclaration = DIncome::where('individual_id', $request->individual_id)->first();

            if ($user->actingForRevenue() && ($user->tax_office_id !== $individual->tax_office_id)) {
                $responseMessage = "It seams individual does not belong to your tax office.";
            } else if (!$individualDeclaration) {
                $responseMessage = "Declaration record does not exist.";
            } else {
                $record = AssessmentUtils::verifyIndividualAssessmentRequestTax($request);
                if(!$record['status']) {
                    $responseMessage = $record['message'];
                    $responseData = $record['data'];
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'File Declaration'));
                    return response()->json($res);
                } 


                // merge computed values
                $reliefs['cra'] = $record['data']['cra'];

                DIncome::where(['individual_id'=>$request->individual_id,'year' => $request->year])->update($incomes);
                DDeduction::where(['individual_id'=>$request->individual_id,'year' => $request->year])->update($deductions);
                DRelief::where(['individual_id'=>$request->individual_id,'year' => $request->year])->update($reliefs);

                DB::commit();
                $responseMessage = "Declaration updated successfully.";
                $responseData = "success";
                $status = true;

            }
        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage =  "An error occurred.";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Individual Assessment Declaration'));

        return response()->json($res);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\IndividualAssessmentDeclaration  $individualAssessmentDeclaration
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, IndividualAssessmentDeclaration $individualAssessmentDeclaration)
    {
        //
    }

    public function index(Request $request)
    {
        $responseData =null;
        $responseMessage ='';
        $status = false;
        $error =null;
        $declearedInfomation = null;
        $request->validate([
            'per_page' => ['nullable','integer']
        ]);
        try{
           $user = User::find(auth()->id());
           $query =[];
            
           if($user->actingForRevenue() && (!$user->hasRole("revenue_manage") || !$user->hasRole('revenue_editor'))){
                $query = array_merge($query,['individuals.tax_office_id' => $user->tax_office_id]);
            }
            
            if($user->actingForIndividual()){
               $query = array_merge($query,['individuals.id' => $user->individual_id]);
           }

          $declearedInfomation = DB::table('decleration_records')
            ->leftJoin('individuals','individuals.taxpayer_id','=','decleration_records.taxpayer_id')
            ->leftJoin('d_incomes','d_incomes.decleration_id','=','decleration_records.decleration_id')
            ->where($query)
            ->orderBy('decleration_records.created_at','DESC')
            ->select(
            'decleration_records.*',
            'individuals.title',
            'individuals.surname',
            'individuals.first_name',
            'individuals.id as individual_id',
            'individuals.email',
            DB::raw('d_incomes.trade_business_income + d_incomes.employment_income + d_incomes.consultancy_fee + d_incomes.other_income + d_incomes.director_fee + d_incomes.benefit_in_kind + d_incomes.allowance + d_incomes.rent + d_incomes.terminal_bonus + d_incomes.interest + d_incomes.contract + d_incomes.profit_sharing + d_incomes.commission + d_incomes.total_income + d_incomes.royalty + d_incomes.balancing_charge as amount_declear'),
            'decleration_records.d_reliefs_id as reliefs_id'
        );

          if($request->per_page){
              $declearedInfomation = $declearedInfomation->paginate((int)$request->per_page);
          }else{
              $declearedInfomation = $declearedInfomation->get();
          }

          if($declearedInfomation){
              $responseMessage = "record was found";
              $status = true;
          }else{
              $responseMessage = "No record was found";
          }
          $responseData = $declearedInfomation;

        } catch (Throwable $e) {
            DB::rollBack();
            $responseMessage =  "An error occurred.";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'IndividualAssessmentDeclarationController#index'));

        return response()->json($res);

        }
}

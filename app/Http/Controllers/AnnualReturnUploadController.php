<?php

namespace App\Http\Controllers;

use App\Models\AnnualReturnRecord;
use App\Models\AnnualReturnSchedule;
use App\Models\AnnualReturnScheduleRecord;
use App\Models\AnnualReturnUpload;
use App\Models\Corporate;
use App\Models\Timeline;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\LogUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class AnnualReturnUploadController extends Controller
{
    /**
     * 
     * update a record
     *
     **/
    public function update(Request $request)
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
            'annual_return_upload_taxpayer_id' => 'required|string|exists:annual_return_uploads,taxpayer_id',
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        $colEquals = $request->validate([            
            // 'monthly_income' => 'nullable|numeric|min:0',
            'life_assurance' => 'nullable|numeric|min:0',
            'annual_tax_paid' => 'nullable|numeric|min:0',
            'months' => 'nullable|integer|min:1|max:12',
            // 'date_promoted' => 'nullable|date_format:Y-m-d',

            // other fields
            'surname' => 'nullable|string|max:255',
            'first_name' => 'nullable|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'designation' => 'nullable|string|max:255',
            'nationality' => 'nullable|string|max:255',
            'pension' => 'nullable|numeric',
            'cra' => 'nullable|numeric',
            'nhis' => 'nullable|numeric',
            'nhf' => 'nullable|numeric',
            'basic' => 'required|numeric',
            'rent' => 'nullable|numeric',
            'transport' => 'nullable|numeric',
            'other_income' => 'nullable|numeric',
        ]);

        
        DB::beginTransaction();
        
        try {
            $pension = isset($colEquals['pension'])? $colEquals['pension']:0;
            $rent = isset($colEquals['rent'])? $colEquals['rent']:0;
            $transport = isset($colEquals['transport'])? $colEquals['transport']:0;
            $nhis = isset($colEquals['nhis'])? $colEquals['nhis']:0;
            $nhf = isset($colEquals['nhf'])? $colEquals['nhf']:0;
            $basic = $colEquals['basic'];
            $life_assurance = isset($colEquals['life_assurance'])? $colEquals['life_assurance']:0;
            
            $totalIncome = $basic + $transport + $rent;
            $grossAnnualIncome = $totalIncome - ($life_assurance + $nhis + $nhf + $pension);
            
            $colEquals['total_income'] = $totalIncome;
            $colEquals['annual_gross_income'] = $grossAnnualIncome;

            $annualReturnUpload = AnnualReturnUpload::where([
                'taxpayer_id' => $request->annual_return_upload_taxpayer_id,
                'corporate_id' => $request->corporate_id,
                'business_id'  => $request->business_id
            ])->first();
            $corporate = Corporate::find($request->corporate_id);

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && ($user->tax_office_id != $corporate->tax_office_id)) {
                $responseMessage = 'The selected annual return record does not exist or was already deleted or the selected corporate does not belong to your tax office.';
            } elseif (!$annualReturnUpload) {
                $responseMessage = 'The selected annual return record does not exist or does not to the selected corporate.';
            } else {

                $annualReturnUpload->update($colEquals);
                $scheduleRecord = AnnualReturnScheduleRecord::where([ 
                    'taxpayer_id' => $annualReturnUpload->taxpayer_id,
                    'business_id' => $annualReturnUpload->business_id
                ])->first();

                if($scheduleRecord) {
                    // check that the schedule is open!!!
                    $schedule = AnnualReturnSchedule::where([
                        'id' => $scheduleRecord->annual_return_schedule_id, 
                        'corporate_id' => $corporate->id,
                    ])->first();

                    if($schedule && $schedule->annual_return_assessment_status === 0) {

                        $data = [
                            'monthly_income' => $annualReturnUpload->monthly_income,
                            'annual_gross_income' => $annualReturnUpload->annual_gross_income,
                            'annual_tax_paid' => $annualReturnUpload->annual_tax_paid,
                            'months' => $annualReturnUpload->months,
                            'surname' => $annualReturnUpload->surname,
                            'first_name' => $annualReturnUpload->first_name,
                            'middle_name' => $annualReturnUpload->middle_name,
                            'designation' => $annualReturnUpload->designation,
                            'nationality' => $annualReturnUpload->nationality,
                            'cra' => $annualReturnUpload->cra,
                            'nhis' => $annualReturnUpload->nhis,
                            'nhf' => $annualReturnUpload->nhf,
                            'pension' => $annualReturnUpload->pension,
                            'basic' => $annualReturnUpload->basic,
                            'rent'  => $annualReturnUpload->rent,
                            'transport'  => $annualReturnUpload->transport,
                            'other_income'  => $annualReturnUpload->other_income,
                            'total_income'  => $annualReturnUpload->total_income,
                            'annual_gross_income'  => $annualReturnUpload->annual_gross_income,
                        ];
                        
                        $scheduleRecord->update($data);

                        $responseMessage .= ' Schedule record updated.';
                    }
                }
                
                Timeline::create([
                    'title' => auth()->user()->name . ' updated an annual return record.',
                    'user_id' => auth()->id(),
                    'corporate_id' => $corporate->id,
                    'tax_office_id' => $user->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);

                DB::commit();

                $responseMessage .= ' Annual Return record updated.';
                $status = true;
            }
        } catch (Throwable $e) {
            
            DB::rollBack();

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update Annual Return Record'));

        return response()->json($res);
    }

    /**
     * 
     * delete a record
     *
     **/
    public function destroy(Request $request)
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
            'id' => 'required|integer|exists:annual_return_uploads,id',
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        try {

            $annualReturnUpload = AnnualReturnUpload::where([
                'id' => $request->id,
                'corporate_id' => $request->corporate_id
            ])->first();

            $corporate = Corporate::find($request->corporate_id);

            if (!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && ($user->tax_office_id != $corporate->tax_office_id)) {
                $responseMessage = 'The selected annual return record does not exist or was already deleted or the selected corporate does not belong to your tax office.';
            } elseif (!$annualReturnUpload) {
                $responseMessage = 'The selected annual return record does not exist or does not to the selected corporate.';
            } else {

                $annualReturnUploadTaxpayerId = $annualReturnUpload->taxpayer_id;

                $annualReturnUpload->delete();
                $responseMessage = 'Annual Return Upload deleted.';                    
                
                $scheduleRecord = AnnualReturnScheduleRecord::where([ 
                    'taxpayer_id' => $annualReturnUploadTaxpayerId,
                ])->first();

                if($scheduleRecord) {
                    // check that the schedule is open!!!
                    $schedule = AnnualReturnSchedule::where([
                        'id' => $scheduleRecord->annual_return_schedule_id, 
                        'corporate_id' => $corporate->id,
                    ])->first();

                    if($schedule && $schedule->annual_return_assessment_status === 0) {
                        
                        $scheduleRecord->delete();

                        $responseMessage .= ' Schedule record deleted.';
                    }
                }

                Timeline::create([
                    'title' => auth()->user()->name . ' deleted an annual return record.',
                    'user_id' => auth()->id(),
                    'corporate_id' => $corporate->id,
                    'tax_office_id' => $user->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);

                $status = true;
            }

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Delete Annual Return Record'));

        return response()->json($res);
    }
}

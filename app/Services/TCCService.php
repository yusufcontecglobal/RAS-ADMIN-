<?php

namespace App\Services;

use App\Models\AnnualReturn;
use App\Models\AnnualReturnRecord;
use App\Models\AssetTaxpayer;
use App\Models\AttachmentFromHtml;
use App\Models\DirectAssessment;
use App\Models\Employee;
use App\Models\Individual;
use App\Models\ListOfAttachmentFromHtml;
use App\Models\Role;
use App\Models\TaxpayerRole;
use App\Models\TaxpayerType;
use App\Models\TCCApplication;
use App\Models\TCCApplicationComment;
use App\Models\TccApplicationTaxRecord;
use App\Models\TccApplicationTaxRecordDetail;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use \PDF;
use Throwable;

class TCCService
{
    /**
     * This will return a boolean value if all the conditions are met
     */
    public function checkForEligibility(Request $request, $application_status = false)
    {
        $responseMessage = '';
        $responseData = [];
        $status = false;
        $error = null;
        $query = [];
        $user = User::find(auth()->id());
        $lastYearAssessmentWasGenerated = null;
        $lastTwoYearsAssessmentWasGenerated = null;
        $lastThreeYearsAssessmentWasGenerated = null;

        // Declear Total Tax Due
        $lastYearTotalTaxDue = 0;
        $lastTwoYearsTotalTaxDue = 0;
        $lastThreeYearsTotalTaxDue = 0;

        // Declear Total income also
        $lastYearTotalIncome = 0;
        $lastTwoYearsTotalIncome = 0;
        $lastThreeYearsTotalIncome = 0;

        // Declear Total Tax Paid also
        $lastYearTotalTaxPaid = 0;
        $lastTwoYearsTotalTaxPaid = 0;
        $lastThreeYearsTotalTaxPaid = 0;

        $query = [];
        if ($user->actingForRevenue()) {
            $request->validate(['taxpayer_id' => ['required', 'string', 'exists:individuals,taxpayer_id']]);
        } elseif ($user->actingForIndividual()) {
            $individual = Individual::find($user->individual_id);
            $request->merge(['taxpayer_id' => $individual->taxpayer_id]);
        }

        $query = array_merge($query, ['taxpayer_id' => $request->taxpayer_id]);
        try {
            $taxpayer_id = $request->taxpayer_id;
            $threeYearsAgo = Carbon::now()->subYears(3)->format("Y-m-d");
            $twoYearsAgo = Carbon::now()->subYears(2)->format("Y-m-d");
            $aYearsAgo = Carbon::now()->subYears(1)->format("Y-m-d");

            $threeYearsAgoWithoutDayAndMonth = Carbon::now()->subYears(3)->format("Y");
            $twoYearsAgoWithoutDayAndMonth = Carbon::now()->subYears(2)->format("Y");
            $aYearsAgoWithoutDayAndMonth = Carbon::now()->subYears(1)->format("Y");

            // We will show this information the user if they exists for the said year or show the PAYE or Direct Assessment information
            $lastThreeYearsTaxData = $this->taxData([
                'tax_year' => $threeYearsAgoWithoutDayAndMonth,
                'tcc_application_tax_records.taxpayer_id' => $taxpayer_id
            ]);

            $lastTwoYearsTaxData = $this->taxData([
                'tax_year' => $twoYearsAgoWithoutDayAndMonth,
                'tcc_application_tax_records.taxpayer_id' => $taxpayer_id
            ]);

            $lastYearTaxData = $this->taxData([
                'tax_year' => $aYearsAgoWithoutDayAndMonth,
                'tcc_application_tax_records.taxpayer_id' => $taxpayer_id
            ]);

            // End of years
            $endOfPastThreeYears = Carbon::parse($threeYearsAgo)->endOfYear()->format('Y-m-d');
            $endOfPastTwoYears = Carbon::parse($twoYearsAgo)->endOfYear()->format('Y-m-d');
            $endOfLastYear = Carbon::parse($aYearsAgo)->endOfYear()->format('Y-m-d');

            /*We will first start with the closest year to the year of application and query backwards to get those taxpayers that have paid their taxes for a three years consectively prior to the year of application. This is what the PRD requires
            */
            $lastYearAssessmentWasGenerated = DirectAssessment::where($query)
                ->where('due_date', '=', $endOfLastYear)->first();

            $lastTwoYearsAssessmentWasGenerated =  DirectAssessment::where($query)
                ->where('due_date', '=', $endOfPastTwoYears)->first();

            $lastThreeYearsAssessmentWasGenerated =  DirectAssessment::where($query)
                ->where('due_date', '=', $endOfPastThreeYears)->first();

            $applicant = Individual::where(['taxpayer_id' => $request->taxpayer_id])->first(['taxpayer_id', 'id', 'surname', 'first_name', 'phone', 'email', 'home_address']);


            if (!$applicant) {
                $responseMessage = "No taxpayer exists with this taxpaer ID $request->taxpayer_id provided";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCAssessmentController#checkForEligibility'));
                return $res;
            }

            // $newTaxRecordsForPastYear =
            // If the last three years assessment returns result, it means all the three assessment were generated
            $assessments = [];
            if ($lastThreeYearsAssessmentWasGenerated) {

                $lastThreeYearsTotalIncome += ($lastThreeYearsAssessmentWasGenerated->gross_income + $lastThreeYearsAssessmentWasGenerated->non_taxable_income);

                $lastThreeYearsTotalTaxDue += $lastThreeYearsAssessmentWasGenerated->amount_due;

                $lastThreeYearsTotalTaxPaid += $lastThreeYearsAssessmentWasGenerated->amount_paid;

                // array_push($assessments, $lastThreeYearsAssessmentWasGenerated->toArray());
            }

            if ($lastTwoYearsAssessmentWasGenerated) {
                $lastTwoYearsTotalIncome += ($lastTwoYearsAssessmentWasGenerated->gross_income + $lastTwoYearsAssessmentWasGenerated->non_taxable_income);

                $lastTwoYearsTotalTaxDue += $lastTwoYearsAssessmentWasGenerated->amount_due;

                $lastTwoYearsTotalTaxPaid += $lastTwoYearsAssessmentWasGenerated->amount_paid;

                // array_push($assessments, $lastTwoYearsAssessmentWasGenerated->toArray());
            }

            if ($lastYearAssessmentWasGenerated) {
                $lastYearTotalIncome += ($lastYearAssessmentWasGenerated->gross_income + $lastYearAssessmentWasGenerated->non_taxable_income);

                $lastYearTotalTaxDue += $lastYearAssessmentWasGenerated->amount_due;

                $lastYearTotalTaxPaid += $lastYearAssessmentWasGenerated->amount_paid;

                // array_push($assessments, $lastYearAssessmentWasGenerated->toArray());
            }

            // If this an employee for the said periods add up the PAYE information
            $payeInformation = $this->checkForPAYEEligibility($applicant);

            if ($payeInformation['is_an_employee'] == true && $payeInformation['has_annual_return_uploads'] == true) {
                //Check if the employee Data is not empty
                if (count($payeInformation['PAYE_Data']) > 0) {

                    //  Check for other keys in the object

                    if (count($payeInformation['PAYE_Data']['last_year']) > 0) {

                        foreach ($payeInformation['PAYE_Data']['last_year'] as $lastYearPaye) {
                            $lastYearTotalIncome += $lastYearPaye->total_annual_income;

                            $lastYearTotalTaxDue += $lastYearPaye->expected_annual_tax;

                            $lastYearTotalTaxPaid += $lastYearPaye->annual_tax_paid;
                        }
                    }
                    //  Check for other keys in the object
                    if (count($payeInformation['PAYE_Data']['last_two_years']) > 0) {
                        foreach ($payeInformation['PAYE_Data']['last_two_years'] as $lastTwoYearPaye) {
                            $lastTwoYearsTotalIncome += $lastTwoYearPaye->total_annual_income;

                            $lastTwoYearsTotalTaxDue += $lastTwoYearPaye->expected_annual_tax;

                            $lastTwoYearsTotalTaxPaid += $lastTwoYearPaye->annual_tax_paid;
                        }
                    }

                    //  Check for other keys in the object
                    if (count($payeInformation['PAYE_Data']['last_three_years']) > 0) {
                        foreach ($payeInformation['PAYE_Data']['last_three_years'] as $lastThreeYearPaye) {
                            $lastThreeYearsTotalIncome += $lastThreeYearPaye->total_annual_income;

                            $lastThreeYearsTotalTaxDue += $lastThreeYearPaye->expected_annual_tax;

                            $lastThreeYearsTotalTaxPaid += $lastThreeYearPaye->annual_tax_paid;
                        }
                    }
                }
            }

            $lastYear = Carbon::parse($aYearsAgo)->format('Y');
            $lastTwoYears = Carbon::parse($twoYearsAgo)->format('Y');
            $lastThreeYears = Carbon::parse($threeYearsAgo)->format('Y');

            $lastThreeYearUpdatedTaxPaid = 0;
            $lastThreeYearUpdatedTaxDue = 0;
            $lastThreeYearUpdatedTotalIncome = 0;

            $lastTwoYearUpdatedTaxPaid = 0;
            $lastTwoYearUpdatedTaxDue = 0;
            $lastTwoYearUpdatedTotalIncome = 0;

            $lastYearUpdatedTaxPaid = 0;
            $lastYearUpdatedTaxDue = 0;
            $lastYearUpdatedTotalIncome = 0;
            $lastYearTaxInfomationID = null;
            $lastTwoYearsTaxInfomationID = null;
            $lastThreeYearsTaxInfomationID = null;

            if ($lastThreeYearsTaxData->first() != null) {
                $lastThreeYearsUpdatedTaxData = $lastThreeYearsTaxData->first();
                $lastThreeYearUpdatedTaxDue += $lastThreeYearsUpdatedTaxData->total_tax_due;
                $lastThreeYearUpdatedTaxPaid += $lastThreeYearsUpdatedTaxData->total_tax_paid;
                $lastThreeYearUpdatedTotalIncome += $lastThreeYearsUpdatedTaxData->total_income;
                $lastThreeYearsTaxInfomationID = $lastThreeYearsUpdatedTaxData->id;
            }

            if ($lastTwoYearsTaxData->first() != null) {
                $lastTwoYearsUpdatedTaxData = $lastTwoYearsTaxData->first();
                $lastTwoYearUpdatedTaxDue += $lastTwoYearsUpdatedTaxData->total_tax_due;
                $lastTwoYearUpdatedTaxPaid += $lastTwoYearsUpdatedTaxData->total_tax_paid;
                $lastTwoYearUpdatedTotalIncome += $lastTwoYearsUpdatedTaxData->total_income;
                $lastTwoYearsTaxInfomationID = $lastTwoYearsUpdatedTaxData->id;
            }

            if ($lastYearTaxData->first() != null) {
                $lastYearUpdatedTaxData = $lastYearTaxData->first();
                $lastYearUpdatedTaxDue += $lastYearUpdatedTaxData->total_tax_due;
                $lastYearUpdatedTaxPaid += $lastYearUpdatedTaxData->total_tax_paid;
                $lastYearUpdatedTotalIncome += $lastYearUpdatedTaxData->total_income;
                $lastYearTaxInfomationID = $lastYearUpdatedTaxData->id;
            }
            $incomeSources = $this->getTaxPayerIncomeSources($request, $applicant);
            $businessIncomeSource = $incomeSources['business_income'];
            $employmentIncomeSource = $incomeSources['employment_income'];
            $responseMessage = $incomeSources['message'];
            $status = $incomeSources['status'];

            $responseData = [
                'taxpayer_information' => $applicant,
                'business_income_source' => $businessIncomeSource,
                'employment_income_source' => $employmentIncomeSource,

                'tax_analysis' => [

                    [
                        'year' => $lastYear,

                        'total_income' =>
                        $lastYearUpdatedTotalIncome > 0 ? $lastYearUpdatedTotalIncome :  $lastYearTotalIncome,

                        'total_tax_paid' =>
                        $lastYearUpdatedTaxPaid > 0 ? $lastYearUpdatedTaxPaid : $lastYearTotalTaxPaid,

                        'total_tax_due' =>
                        $lastYearUpdatedTaxDue > 0 ? $lastYearUpdatedTaxDue : $lastYearTotalTaxDue,
                        'id' => $lastYearTaxInfomationID
                    ],

                    [
                        'year' => $lastTwoYears,

                        'total_income' =>
                        $lastTwoYearUpdatedTotalIncome > 0 ? $lastTwoYearUpdatedTotalIncome : $lastTwoYearsTotalIncome,

                        'total_tax_paid' => $lastTwoYearUpdatedTaxPaid > 0 ? $lastTwoYearUpdatedTaxPaid : $lastTwoYearsTotalTaxPaid,

                        'total_tax_due' => $lastTwoYearUpdatedTaxDue > 0 ? $lastTwoYearUpdatedTaxDue : $lastTwoYearsTotalTaxDue,
                        'id' => $lastTwoYearsTaxInfomationID
                    ],
                    [
                        'year' => $lastThreeYears,

                        'total_income' => $lastThreeYearUpdatedTotalIncome > 0 ? $lastThreeYearUpdatedTotalIncome : $lastThreeYearsTotalIncome,

                        'total_tax_paid' => $lastThreeYearUpdatedTaxPaid > 0 ? $lastThreeYearUpdatedTaxPaid : $lastThreeYearsTotalTaxPaid,

                        'total_tax_due' => $lastThreeYearUpdatedTaxDue > 0 ? $lastThreeYearUpdatedTaxDue : $lastThreeYearsTotalTaxDue,
                        'id' => $lastThreeYearsTaxInfomationID
                    ]
                ]
            ];
            // For backend consumption

        } catch (Throwable $ex) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        // For Backend consumption
        if ($application_status == true) {
            return $responseData;
        }


        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCAssessmentController#checkForEligibility'));
        return $res;
    }

    public function checkForPAYEEligibility($taxpayer)
    {

        // First check if this taxpayer was an employee
        $employeeRecords = Employee::where(['taxpayer_id' => $taxpayer->taxpayer_id])->get();
        $payeData = [];

        if (count($employeeRecords) < 1) {
            return [
                "employee_data" => $employeeRecords,
                "is_an_employee" => false,
                "PAYE_Data" => $payeData,
                'has_annual_return_uploads' => false
            ];
        }


        // Continue if there was a record and this time check from the montly_assessment_records
        $employeeRecordInAnnualReturnsAssessmentsRecordsCount = AnnualReturnRecord::where(['taxpayer_id' => $taxpayer->taxpayer_id])->count();

        if ($employeeRecordInAnnualReturnsAssessmentsRecordsCount < 1) {
            if (count($employeeRecords) < 1) {
                $isEmployee = false;
            } else {
                $isEmployee = true;
            }
            return [
                "employee_data" => $employeeRecords,
                "is_an_employee" => $isEmployee,
                "PAYE_Data" => $payeData,
                'has_annual_return_uploads' => false
            ];
        }

        $employeeRecordInAnnualReturnsAssessmentsRecords = AnnualReturnRecord::where(['taxpayer_id' => $taxpayer->taxpayer_id])->first();

        $threeYearsAgo = Carbon::now()->subYears(3)->format("Y-m-d");
        $twoYearsAgo = Carbon::now()->subYears(2)->format("Y-m-d");
        $aYearsAgo = Carbon::now()->subYears(1)->format("Y-m-d");

        // End of years
        $endOfPastThreeYears = Carbon::parse($threeYearsAgo)->endOfYear()->format('Y-m-d');
        $endOfPastTwoYears = Carbon::parse($twoYearsAgo)->endOfYear()->format('Y-m-d');
        $endOfLastYear = Carbon::parse($aYearsAgo)->endOfYear()->format('Y-m-d');

        $lastYearAnnualRetrunUploadIDs = AnnualReturn::where('due_date', $endOfLastYear)->pluck('id');
        $lastTwoYearsAnnualRetrunUploadIDs = AnnualReturn::where('due_date', $endOfPastTwoYears)->pluck('id');
        $lastThreeYearsAnnualReturnUplaodIDs = AnnualReturn::where('due_date', $endOfPastThreeYears)->pluck('id');

        $lastYearAnnualReturnAssessmentRecordForThisTaxpayer = AnnualReturnRecord::where(['taxpayer_id' => $employeeRecordInAnnualReturnsAssessmentsRecords->taxpayer_id])
            ->whereIn('annual_return_id', $lastYearAnnualRetrunUploadIDs)
            ->get();

        $lastTwoYearAnnualReturnAssessmentRecordForThisTaxpayer = AnnualReturnRecord::where(['taxpayer_id' => $employeeRecordInAnnualReturnsAssessmentsRecords->taxpayer_id])
            ->whereIn('annual_return_id', $lastTwoYearsAnnualRetrunUploadIDs)
            ->get();

        $lastThreeYearAnnualReturnAssessmentRecordForThisTaxpayer = AnnualReturnRecord::where(['taxpayer_id' => $employeeRecordInAnnualReturnsAssessmentsRecords->taxpayer_id])
            ->whereIn('annual_return_id', $lastThreeYearsAnnualReturnUplaodIDs)
            ->get();
        // We are using get  instead of first in the above queries because, there is tendency of having the employee working for more than one firm
        return [
            "employee_data" => $employeeRecords,
            "is_an_employee" => true,
            "PAYE_Data" => [
                "last_year" => $lastYearAnnualReturnAssessmentRecordForThisTaxpayer,
                'last_two_years' => $lastTwoYearAnnualReturnAssessmentRecordForThisTaxpayer,
                'last_three_years' => $lastThreeYearAnnualReturnAssessmentRecordForThisTaxpayer
            ],
            'has_annual_return_uploads' => true
        ];
    }

    public function applyForTCC(Request $request)
    {
        $responseMessage = '';
        $responseData = null;
        $status = false;
        $error = null;
        $user = User::find(auth()->id());
        DB::beginTransaction();
        $application_status = TCCApplication::WITHHEADOFSTATION;
        $responseMessage = "Application sent to Head of Station";
        if ($user->actingForRevenue()) {
            if (!$user->hasRole('revenue_editor')) {
                $responseMessage = "Only Revenue Editor or Individual taxpayer can perform this action";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCAssessmentController#applyForTCC'));
                return $res;
            }
            $request->validate(['taxpayer_id' => ['required', 'string', 'exists:individuals,taxpayer_id']]);
        }
        try {

            if ($user->actingForIndividual()) {
                $individual = Individual::find($user->individual_id);
                $request->merge(['taxpayer_id' => $individual->taxpayer_id]);
                $application_status = TCCApplication::WITHTAXOFFICER;
                $responseMessage = "Application sent to Tax Officer";
            }


            $applicantionyear = Carbon::now()->year;
            $taxpayerID = $request->taxpayer_id;
            $applicantionDate = Carbon::now()->format('Y-m-d');

            // Get an already existing application that has an application_status of with_tax_officer
            $existingApplication  = TCCApplication::where([
                'application_year' => $applicantionyear,
                'taxpayer_id' => $request->taxpayer_id,
                'application_status' => TCCApplication::WITHTAXOFFICER
            ])->first();

            $tccInProgress = TCCApplication::where([
                'application_year' => $applicantionyear, 'taxpayer_id' => $taxpayerID
            ])->where(function ($query) {
                $query->where(['application_status' => TCCApplication::WITHHEADOFSTATION])
                    ->orWhere(['application_status' => TCCApplication::WITHEXECUTIVECHAIRMAN]);
            })->first();

            $tccApproved = TCCApplication::where([
                'application_year' => $applicantionyear, 'taxpayer_id' => $taxpayerID
            ])->where(['application_status' => TCCApplication::APPROVED])->first();

            if ($tccInProgress) {
                $responseMessage = "There is an application in progress already. Please check the revenue administration for more detail about this $tccInProgress->tcc_tracking_number tracking number";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCAssessmentController#applyForTCC'));
                return $res;
            }
            if ($tccApproved) {
                $responseMessage = "An application with Tracking Number $tccApproved->tcc_tracking_number has already been approved for this year $applicantionyear ";
                $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCAssessmentController#applyForTCC'));
                return $res;
            }

            $tccTrackingNumber = TokenGenerator::generateTCCTrackingNumber();

            $tccData = [
                "tcc_tracking_number" => $tccTrackingNumber,
                'taxpayer_id' => $taxpayerID,
                'application_year' => $applicantionyear,
                'application_date' => $applicantionDate,
                "tax_office_id" => $user->tax_office_id,
                'application_status' => $application_status
            ];
            $comment = null;

            // Update The record if there was an existing application
            if ($existingApplication) {
                $existingApplication->application_status = $application_status;
                $existingApplication->save();
                $tcc = $existingApplication;
            } else {
                $tcc = TCCApplication::create($tccData);
            }

            // Make sure that this taxpayer is linked to a business either as an employee or in in the form of direct assessmenr



            // Create new tax record(s) if no record exists for a particular tax year
            if ($user->hasRole('revenue_editor')) {
                $taxInformation = $this->checkForEligibility($request, true);
                $checkIfATaxpayerHasBeenProfile = $this->checkIfATaxPayerIsLinkedToAbusiness($taxInformation);

                if ($checkIfATaxpayerHasBeenProfile == null) {
                    $responseMessage = "This taxpayer does not have annual return uploads or linked to any business as either main business owner or branch business owner.";
                    $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCAssessmentController#applyForTCC'));
                    return $res;
                } else {
                    $this->createNewTaxData($taxInformation);
                }
            }

            if ($request->comment) {
                $tccComment =  [
                    'tcc_tracking_number' => $tcc->tcc_tracking_number,
                    'comment' => $request->comment,
                    'revenue_officer_id' => $user->id,
                    'comment_date' => $applicantionDate,
                    "tcc_application_status" => $tcc->application_status
                ];
                $comment = TCCApplicationComment::create($tccComment);
            }

            if ($tcc) {
                DB::commit();
                $responseMessage = $responseMessage;
                $status = true;
            } else {
                $responseMessage = "Could not send TCC application";
                DB::rollBack();
            }

            $tccEmailStatus = TCCService::sendTCCEmail($tcc, true);

            $tcc->emailStatus = $tccEmailStatus;

            $tcc->comment = $comment;
            $responseData = $tcc;
            if (!$user->actingForIndividual()) {
                TimelineService::createTimeLineActivities("Process Tax clearance Certificate");
            }
        } catch (Throwable $ex) {
            DB::rollBack();
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCAssessmentController#applyForTCC'));
        return $res;
    }


    public function applicationStatusUpdate(Request $request)
    {
        $responseMessage = '';
        $responseData = null;
        $status = false;
        $error = null;
        $user = User::find(auth()->id());
        $proceed = true;

        $request->validate([
            'approved' => 'required|bool',
            'tcc_tracking_number' => 'required|string|exists:t_c_c_applications',
            'comment' => 'nullable|string',
        ]);

        try {

            $tccApplication = TCCApplication::where([
                'tcc_tracking_number' => $request->tcc_tracking_number,
                // 'tax_office_id' => $user->tax_office_id
            ])->first();

            $responseMessage = 'TCC application was not found';

            if (!is_null($tccApplication) && $tccApplication->application_status == TCCApplication::APPROVED) {
                $responseMessage = 'TCC application has already been approved.';
                $proceed = false;
            }

            if (!is_null($tccApplication) && $tccApplication->application_status == TCCApplication::DECLINED) {
                $responseMessage = 'TCC application has already been declined.';
                $proceed = false;
            }

            if ($proceed) {
                $tccStatus = $tccApplication->application_status;

                if ($user->hasRole('revenue_manager') && $tccStatus == TCCApplication::WITHHEADOFSTATION) {
                    $tccApplication->application_status = $request->approved ? TCCApplication::WITHEXECUTIVECHAIRMAN : TCCApplication::WITHTAXOFFICER; //return it back to tax officer
                }

                if ($user->hasRole('executive_chairman') && $tccStatus == TCCApplication::WITHEXECUTIVECHAIRMAN) {
                    $tccApplication->application_status = TCCApplication::WITHTAXOFFICER; //return it back to tax officer
                    if ($request->approved) {
                        $tccApplication->application_status = TCCApplication::APPROVED;
                        $tccApplication->tcc_number = $request->application_status == TCCApplication::APPROVED ? TokenGenerator::generateTCCNumber() : null;
                    }
                }

                if ($user->hasRole('revenue_editor') && $tccStatus == TCCApplication::WITHTAXOFFICER) {

                    $tccApplication->application_status = TCCApplication::DECLINED;
                }

                if ($tccApplication->save() && $request->filled('comment')) {

                    $comment = new TccApplicationComment();
                    $comment->tcc_tracking_number = $tccApplication->tcc_tracking_number;
                    $comment->comment = $request->input('comment');
                    $comment->revenue_officer_id = $user->id;
                    $comment->comment_date = now();
                    $comment->tcc_application_status = $tccApplication->application_status;
                    $comment->save();

                    $tccApplication->comments = [$comment];
                }

                unset($tccApplication->tcc_number);
                TimelineService::createTimeLineActivities("Tax Clearance Certificate Update");
                //Notify Appropriate User.
                $tccEmailStatus = TCCService::sendTCCEmail($tccApplication);

                $tccApplication->emailStatus = $tccEmailStatus;
                $status = true;
                $responseData = $tccApplication;
                $tccHolderName = str_replace("_", " " . " ", strtoupper($tccApplication->application_status));
                $newHolderName = substr($tccHolderName, 4);

                $responseMessage = 'TCC application status is now with ' . $newHolderName;
                
                if($tccApplication->application_status == TCCApplication::DECLINED ){
                    $responseMessage = 'TCC application was declined successfully';
                }

                if($tccApplication->application_status == TCCApplication::APPROVED ){
                    $responseMessage = 'TCC application approved successfully';
                }
                
            }
        } catch (Throwable $ex) {

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCAssessmentController#applicationStatusUpdate'));
        return $res;
    }

    public static function sendTCCEmail($tccApplication, $startOfApplication = false)
    {
        $authUser = User::find(auth()->id());
        $taxOfficeID = $authUser->tax_office_id;
        $userToEmail = null;
        $verdict = "Forwarded";
        if ($tccApplication->application_status == TCCApplication::DECLINED || $tccApplication->application_status == TCCApplication::APPROVED) {
            $individual = Individual::where(['taxpayer_id' => $tccApplication->taxpayer_id])->first();
            $userToEmail = User::where(['individual_id' => $individual->id])->first();
            if ($tccApplication->application_status == TCCApplication::DECLINED) {
                $verdict = strtoupper(TCCApplication::DECLINED);
            } elseif ($tccApplication->application_status == TCCApplication::APPROVED) {
                $verdict = strtoupper(TCCApplication::APPROVED);
            }
        }
        //Email will be sent to executive chairman or the tcc applicant depending on the action taken
        elseif ($tccApplication->application_status == TCCApplication::WITHEXECUTIVECHAIRMAN) {
            $role = Role::where(['reference_id' => Role::EXECUTIVE_CHAIRMAN])->first();
            $userToEmail = User::where(['role_id' => $role->id])->first();
        } elseif ($startOfApplication == true) {
            //Send mail to tax officer
            if ($tccApplication->application_status == TCCApplication::WITHTAXOFFICER) {
                $role = Role::where(['reference_id' => Role::REVENU_EDITOR])->first();
            } else { //send mail to head of station
                $role = Role::where(['reference_id' => Role::REVENU_MANAGER])->first();
            }
            $userToEmail = User::where(['role_id' => $role->id, 'tax_office_id' => $taxOfficeID])->first();
        }

        // If there was no user to send emai
        if (!$userToEmail) {
            return [
                'message' => "No valid user to update with the TCC Application status",
                "status" => false,
                "email_sent" => false
            ];
        }

        // Send mail to the appropraite user if user is found
        $sendEmail = EmailUtils::sendEmail(
            config('mail.from.address'),
            $userToEmail->email,
            'tcc_application',
            [
                'name' => $userToEmail->surname . $userToEmail->first_name,
                'verdict' => $verdict,
                'due_date' => Carbon::parse($tccApplication->application_date)->format('Y-m-d'),
                'link_login' => config('const.appHomeUrl'),
                'image_1' => 'images/email/logo.jpg',
                'image_2' => 'images/email/banner.jpg',
                'image_3' => 'images/email/visit-portal.png'
            ]
        );

        $responseMessage = '';
        if (!$sendEmail || !$sendEmail['status']) {
            $responseMessage .= ' Failed to send notification email.';
            if (isset($sendEmail['message'])) {
                $responseMessage  .= $sendEmail['message'];
            }
            $emailStatus = false;
            $status = false;
        } else {
            $responseMessage .= ' Email notification sent.';
            $emailStatus = true;
            $status = true;
        }

        return [
            'message' => $responseMessage,
            "status" => $status,
            "email_sent" => $emailStatus
        ];
    }


    /**
     * This is meant to return all income details of an individual taxpayer for a particular year
     */

    public function getIncomeDetailsForAParticularYear(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $query = [];
        $user = User::find(auth()->id());
        $request->validate([
            'year' => ['required', 'date_format:Y', 'before:' . (Carbon::now()->format('Y'))]
        ]);

        if ($user->actingForRevenue()) {
            $request->validate(['taxpayer_id' => ['required', 'string', 'exists:individuals,taxpayer_id']]);
        } elseif ($user->actingForIndividual()) {
            $individual = Individual::find($user->individual_id);
            $request->merge(['taxpayer_id' => $individual->taxpayer_id]);
        }

        $query = array_merge($query, ['taxpayer_id' => $request->taxpayer_id]);

        try {
            $year = $request->year;
            $editedTaxRecordQuery = [];
            $editedTaxRecordQuery = array_merge($editedTaxRecordQuery, [
                'tax_year' => $year,
                'tcc_application_tax_record_details.taxpayer_id' => $request->taxpayer_id
            ]);

            $editedTaxRecords = $this->taxRecordDetails($editedTaxRecordQuery);


            // $editedTaxRecords = $this->taxRecordDetails($editedTaxRecordQuery);
            $formatedYear = Carbon::createFromDate($year)->format('Y-m-d');
            $endOfTheYear = Carbon::parse($formatedYear)->endOfYear()->format('Y-m-d');

            $assessments = DB::table('direct_assessments')->where($query)->where('due_date', '=', $endOfTheYear)
                ->leftJoin('asset_taxpayer', 'asset_taxpayer.individual_id', '=', 'direct_assessments.individual_id')
                ->leftJoin('businesses', 'businesses.id', '=', 'asset_taxpayer.business_id')
                ->select(
                    DB::raw("gross_income + non_taxable_income as total_income"),
                    "direct_assessments.taxpayer_id",
                    "amount_due as total_tax_due",
                    'amount_paid as total_tax_paid',
                    "businesses.business_name as asset_name",
                    "businesses.business_id as asset_id"
                )
                ->groupBy('direct_assessments.id')->get()->toArray();

            $employeeRecordInAnnualReturnsAssessmentsRecordsCount = AnnualReturnRecord::where(['taxpayer_id' => $request->taxpayer_id])->count();

            $AnnualReturnAssessmentRecordForThisTaxpayer = null;
            if ($employeeRecordInAnnualReturnsAssessmentsRecordsCount > 0) {
                $employeeRecordInAnnualReturnsAssessmentsRecords = AnnualReturnRecord::where(['taxpayer_id' => $request->taxpayer_id])->first();
                $AnnualRetrunUploadIDs = AnnualReturn::where('due_date', $endOfTheYear)->pluck('id');

                $AnnualReturnAssessmentRecordForThisTaxpayer = DB::table('annual_return_assessment_records')->where(['taxpayer_id' => $employeeRecordInAnnualReturnsAssessmentsRecords->taxpayer_id])
                    ->leftJoin('businesses', 'businesses.id', '=', 'annual_return_assessment_records.business_id')
                    ->whereIn('annual_return_id', $AnnualRetrunUploadIDs)
                    ->select(
                        "expected_annual_tax as total_tax_due",
                        "annual_return_assessment_records.taxpayer_id",
                        "annual_tax_paid as total_tax_paid",
                        "total_annual_income as total_income",
                        "businesses.business_name as asset_name",
                        "businesses.business_id as asset_id",
                    )->get()->toArray();
            }

            $resultArray = [];
            $newRecord = false;
            if ($editedTaxRecords->count() > 0) {
                $resultArray = array_merge($resultArray, $editedTaxRecords->get()->toArray());
                $newRecord = true;
            } else {

                if ($assessments != null && count($assessments) > 0) {

                    foreach ($assessments as $assessment) {
                        $assessment->id = null;
                        array_push($resultArray, $assessment);
                    }
                }

                if ($AnnualReturnAssessmentRecordForThisTaxpayer != null && count($AnnualReturnAssessmentRecordForThisTaxpayer) > 0) {

                    foreach ($AnnualReturnAssessmentRecordForThisTaxpayer as $record) {
                        $record->id = null;
                        array_push($resultArray, $record);
                    }
                }
            }

            if (count($resultArray) > 0) {
                $status = true;
                $responseMessage = "Income details found for the year $year";
            } else {
                $responseMessage = "No income details found for the year $year";
            }
            $response = ['data' => $resultArray, 'record_status' => $newRecord];
            $responseData = $response;
        } catch (Throwable $ex) {

            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);;
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCAssessmentController#YearlyIncomeDetails'));
        return $res;
    }

    //
    /**
     *
     * Get applications
     */
    public function applicationLists(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $query = [];

        $withHeadOfStationQuery = [];
        $withExecutiveChairmanQuery = [];
        $withTaxOfficerQuery = [];
        $request->validate(['per_page' => ['nullable', 'integer']]);

        $user = User::find(auth()->id());
        if ($user->actingForRevenue() && (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman'))) {
            $query[] = [['t_c_c_applications.tax_office_id' => $user->tax_office_id]];
        } elseif ($user->actingForIndividual()) {
            $taxpayer = Individual::find($user->individual_id);
            $query[] = [['t_c_c_applications.taxpayer_id' => $taxpayer->taxpayer_id]];
        }

        // Not all applications should be displayed to all revenue officers. We will show them base on the application status

        if ($user->hasRole('revenue_editor')) {
            // If the screen they are on is the application screen for tax officer
            if ($request->application_stage == "start_of_application") {
                $withTaxOfficerQuery = array_merge($withTaxOfficerQuery, [
                    'application_status' => TCCApplication::WITHTAXOFFICER
                ]);
            } else {
                $withHeadOfStationQuery = array_merge($withHeadOfStationQuery, [
                    'application_status' => TCCApplication::WITHHEADOFSTATION
                ]);
                $withExecutiveChairmanQuery = array_merge($withExecutiveChairmanQuery, [
                    'application_status' => TCCApplication::WITHEXECUTIVECHAIRMAN
                ]);
            }
        }

        if ($user->hasRole('revenue_manager')) {
            $withHeadOfStationQuery = array_merge($withHeadOfStationQuery, [
                'application_status' => TCCApplication::WITHHEADOFSTATION
            ]);
        }

        if ($user->hasRole('executive_chairman')) {
            $withExecutiveChairmanQuery = array_merge($withExecutiveChairmanQuery, [
                'application_status' => TCCApplication::WITHEXECUTIVECHAIRMAN
            ]);
        }


        $tccApplications = DB::table('t_c_c_applications')
            ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 't_c_c_applications.taxpayer_id')
            ->where($query)
            ->where($withTaxOfficerQuery)
            ->where('application_status', '!=', TCCApplication::DECLINED)
            ->where('application_status', '!=', TCCApplication::APPROVED)
            ->where(function ($q) use ($withExecutiveChairmanQuery, $withHeadOfStationQuery) {
                $q->where($withExecutiveChairmanQuery)->orWhere($withHeadOfStationQuery);
            })->select(
                't_c_c_applications.id',
                't_c_c_applications.tax_office_id',
                't_c_c_applications.application_status',
                't_c_c_applications.tcc_tracking_number',
                't_c_c_applications.taxpayer_id',
                't_c_c_applications.application_year',
                't_c_c_applications.application_date',
                't_c_c_applications.status',
                't_c_c_applications.created_at',

                'individuals.id as individual_taxpayer_id',
                'individuals.first_name',
                'individuals.surname',
            );

        if ($request->per_page) {
            $tccApplications = $tccApplications->latest()->paginate((int)$request->per_page);
            $responseData = $tccApplications;
        } else {
            $tccApplications = $tccApplications->latest()->get();
            $responseData = [];
            $responseData['data'] = $tccApplications;
        }

        if ($tccApplications && $tccApplications->count() > 0) {
            $responseMessage = 'TCC Applications found.';
            $status = true;
        } else {
            $responseMessage = 'No TCC Applications found.';
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCApplicationController@applicationLists'));

        return response()->json($res);
    }

    public function approvedOrDeclinedApplications(Request $request)
    {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        $query = [];
        $statusQuery = [];
        $request->validate([
            'per_page' => ['nullable', 'integer'],
            'status' => ['required', 'string', Rule::in(TCCApplication::STATUSES)]
        ]);

        $user = User::find(auth()->id());
        if ($user->actingForRevenue() && !$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
            $query[] = [['t_c_c_applications.tax_office_id' => $user->tax_office_id]];
        } elseif ($user->actingForIndividual()) {
            $taxpayer = Individual::find($user->individual_id);
            $query[] = [['t_c_c_applications.taxpayer_id' => $taxpayer->taxpayer_id]];
        }
        // Check for which application status the fronent wants to show and return the records accordingly
        if ($request->status == TCCApplication::APPROVED) { //We will show only those apllication that have approved status
            $statusQuery = array_merge($statusQuery, ['application_status' => TCCApplication::APPROVED]);
        }

        if ($request->status == TCCApplication::DECLINED) { //We will show only those apllication that have declined status
            $statusQuery = array_merge($statusQuery, ['application_status' => TCCApplication::DECLINED]);
        }

        $tccApplications = DB::table('t_c_c_applications')
            ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 't_c_c_applications.taxpayer_id')
            ->where($query)
            ->where($statusQuery)
            ->select(
                't_c_c_applications.id',
                't_c_c_applications.tax_office_id',
                't_c_c_applications.application_status',
                't_c_c_applications.tcc_tracking_number',
                't_c_c_applications.taxpayer_id',
                't_c_c_applications.application_year',
                't_c_c_applications.application_date',
                't_c_c_applications.status',
                't_c_c_applications.created_at',
                't_c_c_applications.updated_at',

                'individuals.id as individual_taxpayer_id',
                'individuals.first_name',
                'individuals.surname',
            );

        if ($request->per_page) {
            $tccApplications = $tccApplications->latest()->paginate((int)$request->per_page);
            $responseData = $tccApplications;
        } else {
            $tccApplications = $tccApplications->latest()->get();
            $responseData = [];
            $responseData['data'] = $tccApplications;
        }

        if ($tccApplications && $tccApplications->count() > 0) {
            $responseMessage = 'TCC Applications found.';
            $status = true;
        } else {
            $responseMessage = 'No TCC Applications found.';
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCApplicationController@applicationLists'));

        return response()->json($res);
    }

    public function applicationDetails(Request $request, $id)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;

        try {

            $user = User::find(auth()->id());
            $query = [['t_c_c_applications.id', '=', $id]];

            if ($user->actingForRevenue() && (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman'))) {
                $query[] = [['t_c_c_applications.tax_office_id' => $user->tax_office_id]];
            } elseif ($user->actingForIndividual()) {
                $taxpayer = Individual::find($user->individual_id);
                $query[] = [['t_c_c_applications.taxpayer_id' => $taxpayer->taxpayer_id]];
            }

            $responseData = DB::table('t_c_c_applications')
                ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 't_c_c_applications.taxpayer_id')
                ->where($query)
                ->select(
                    't_c_c_applications.id',
                    't_c_c_applications.tax_office_id',
                    't_c_c_applications.application_status',
                    't_c_c_applications.tcc_tracking_number',
                    't_c_c_applications.taxpayer_id',
                    't_c_c_applications.application_year',
                    't_c_c_applications.application_date',
                    't_c_c_applications.status',
                    't_c_c_applications.created_at',

                    'individuals.id as individual_taxpayer_id',
                    'individuals.first_name',
                    'individuals.surname',
                )->first();

            if (!$responseData) {
                $responseMessage = 'TCC Application not found.';
            } else {
                $responseMessage = 'TCC Application found.';
                $status = true;
                $responseData->comments = $this->getTCCcomments($responseData);
            }
        } catch (\Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCApplicationController@applicationDetails'));

        return response()->json($res);
    }

    public function getTCCcomments($tccApplication)
    {
        $comments = null;
        $authUser = User::find(auth()->id());

        if ($tccApplication->application_status == TCCApplication::DECLINED || $tccApplication->application_status == TCCApplication::APPROVED) {
            $comments = DB::table('t_c_c_application_comments')->where([
                'tcc_tracking_number' => $tccApplication->tcc_tracking_number
            ])->latest()->get();
        }

        if ($authUser->hasRole('revenue_editor')) {
            // if ($tccApplication->application_status == TCCApplication::WITHHEADOFSTATION) {
            $comments = DB::table('t_c_c_application_comments')->where([
                'tcc_tracking_number' => $tccApplication->tcc_tracking_number,
                // 'revenue_officer_id' => $authUser->id,
                'tcc_application_status' => TCCApplication::WITHHEADOFSTATION
            ])->latest()->get();
            // }
        }
        if ($authUser->hasRole('revenue_manager')) {
            // if ($tccApplication->application_status == TCCApplication::WITHEXECUTIVECHAIRMAN) {
            $comments = DB::table('t_c_c_application_comments')->where([
                'tcc_tracking_number' => $tccApplication->tcc_tracking_number,
                // 'revenue_officer_id' => $authUser->id,
                'tcc_application_status' => TCCApplication::WITHHEADOFSTATION
            ])->latest()->get();
            // }
        }

        if ($authUser->hasRole('executive_chairman')) {
            // if ($tccApplication->application_status == TCCApplication::WITHEXECUTIVECHAIRMAN) {
            $comments = DB::table('t_c_c_application_comments')->where([
                'tcc_tracking_number' => $tccApplication->tcc_tracking_number,
                // 'revenue_officer_id' => $authUser->id,
                'tcc_application_status' => TCCApplication::WITHEXECUTIVECHAIRMAN
            ])->latest()->get();
            // }
        }
        return $comments;
    }

    public function downloadCertificate(Request $request)
    {

        $status = false;
        $message = '';
        $fileUrl = null;
        $error = null;

        $request->validate([
            'tcc_tracking_number' => ['required', 'string', 'exists:t_c_c_applications']
        ]);

        try {

            $user = User::find(auth()->id());

            $query = [
                ['t_c_c_applications.tcc_tracking_number', '=', $request->tcc_tracking_number],
                ['t_c_c_applications.application_status', '=', TCCApplication::APPROVED],
            ];

            if ($user->actingForRevenue()) {
                $query[] = ['t_c_c_applications.tax_office_id', '=', $user->tax_office_id];
            } elseif ($user->actingForIndividual()) {
                $taxpayer = Individual::find($user->individual_id);
                $query[] = ['t_c_c_applications.taxpayer_id', '=', $taxpayer->taxpayer_id];
            }

            $application = TCCApplication::where($query)->first();

            $certData = $this->generateTCCertificate($application);

            $fileUrl = $certData['file_url'];
            $status = $certData['status'];
            $message = $certData['message'];
        } catch (Throwable $e) {
            $message = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $responseData = [
            'file_url' => $fileUrl,
            'status' => $status,
            'message' => $message,
            // 'tcc_application' => $application,
        ];

        write_log(LogUtils::getLogData($request, $error ? $error : $responseData, 'TCCApplicationController@downloadCertificate'));

        return response()->json($responseData);
    }

    public function generateTCCertificate($application)
    {
        $status = false;
        $message = 'TCC Application not found or application has not been approved.';
        $fileUrl = null;

        if ($application) {

            $data = self::getTCCertificateData($application);

            $fileName = $application->taxpayer_id . '_tcc_certificate.pdf';
            $directory = public_path('/pdf/' . $fileName);
            $fileUrl = url('/') . '/pdf/' . $fileName;

            $message = 'Unable to generate tax clearance certificate.';
            if (PDF::loadView('file_templates.tcc_certificate_template', $data)->save($directory)) {
                $message = 'Tax clearance certificate generated successfully.';
                $status = true;
            };
        }

        return [
            'status' => $status,
            'message' => $message,
            'file_url' => $fileUrl,
        ];
    }

    public function emailCertificate(Request $request)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;
        $sendEmail = null;

        $request->validate([
            'tcc_tracking_number' => ['required', 'string', 'exists:t_c_c_applications']
        ]);

        try {

            $user = User::find(auth()->id());
            $query = [
                ['t_c_c_applications.tcc_tracking_number', '=', $request->tcc_tracking_number],
                ['t_c_c_applications.application_status', '=', TCCApplication::APPROVED],
            ];

            if ($user->actingForRevenue()) {
                $query[] = ['t_c_c_applications.tax_office_id', '=', $user->tax_office_id];
            }

            $application = TCCApplication::where($query)->first();

            if (!is_null($application)) {
                $sendEmail = self::sendTCCertificateEmail($application);

                $responseMessage = 'Email sent.';
                $status = true;
                if (!$sendEmail || !$sendEmail['status']) {
                    $status = false;
                    $responseMessage = 'Failed to send tax clearance certificate email.';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                }
            } else {
                $status = false;
                $responseMessage = "TCC Application not found.";
            }
        } catch (\Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'TCCApplicationController@emailCertificate'));

        return response()->json($res);
    }

    public static function taxRecords(array $query)
    {

        return  DB::table('tcc_application_tax_records')
            ->leftJoin('individuals', 'individuals.taxpayer_id', '=', 'tcc_application_tax_records.taxpayer_id')
            ->where($query)
            ->select(
                'tcc_application_tax_records.id',
                'tcc_application_tax_records.total_income',
                'tcc_application_tax_records.total_tax_due',
                'tcc_application_tax_records.total_tax_paid',
                'tcc_application_tax_records.taxpayer_id',
                'tcc_application_tax_records.tax_year',
                'tcc_application_tax_records.created_at',

                'individuals.id as individual_taxpayer_id',
                'individuals.first_name',
                'individuals.surname',
            );
    }
    public static function taxData(array $query)
    {

        return  DB::table('tcc_application_tax_records')
            ->where($query)
            ->select(
                'tcc_application_tax_records.total_income',
                'tcc_application_tax_records.total_tax_due',
                'tcc_application_tax_records.total_tax_paid',
                'tcc_application_tax_records.taxpayer_id',
                'tcc_application_tax_records.id',
            );
    }
    public static function taxRecordDetails(array $query)
    {

        return  DB::table('tcc_application_tax_record_details')
            ->leftJoin('businesses', 'businesses.business_id', '=', 'tcc_application_tax_record_details.business_id')
            ->where($query)
            ->select(
                'tcc_application_tax_record_details.id',
                'tcc_application_tax_record_details.total_income',
                'tcc_application_tax_record_details.total_tax_due',
                'tcc_application_tax_record_details.total_tax_paid',
                'tcc_application_tax_record_details.taxpayer_id',
                'businesses.business_name as asset_name',
                'businesses.business_id as asset_id'
            );
    }

    public function getTaxPayerIncomeSources($request, $applicant)
    {
        $status = false;
        $responseMessage = "No data was found for your query";
        // Get the taxpayer source of income from the employees and asset_taxpayer table
        $employmentIncomeSource = DB::table('annual_return_assessment_records')
            ->where('annual_return_assessment_records.taxpayer_id', $request->taxpayer_id)
            ->leftJoin('businesses', 'businesses.id', 'annual_return_assessment_records.business_id')
            ->leftJoin('employees', 'employees.id', 'annual_return_assessment_records.employee_id')
            ->select(
                'businesses.business_name',
                'businesses.id',
                'businesses.business_id',
                'businesses.business_address',
                'employees.designation as role_name'
            )->get();

        ################### Business Income Source ###################################
        $taxpayerType = TaxpayerType::where(['name' => TaxpayerType::INDIVIDUAL])->first(['id']);
        $mainBusinessOwner = TaxpayerRole::where([
            'name' => TaxpayerRole::INDIVIDUALBUSINESSOWNER,
            "taxpayer_type_id" => $taxpayerType->id
        ])->first();
        $branchBusinessOwner = TaxpayerRole::where([
            'name' => TaxpayerRole::INDIVIDUALBRANCHBUSINESSOWNER,
            "taxpayer_type_id" => $taxpayerType->id
        ])->first();

        $businessIncomeSource = DB::table('asset_taxpayer')
            ->leftJoin('businesses', 'businesses.id', '=', 'asset_taxpayer.business_id')
            ->leftJoin('taxpayer_roles', 'taxpayer_roles.id', '=', 'asset_taxpayer.taxpayer_role_id')
            ->where(['individual_id' => $applicant->id])
            ->where(function ($query) use ($mainBusinessOwner, $branchBusinessOwner) {
                $query->where('asset_taxpayer.taxpayer_role_id', '=', $mainBusinessOwner->id)
                    ->orWhere('asset_taxpayer.taxpayer_role_id', '=', $branchBusinessOwner->id);
            })
            ->select(
                'businesses.business_name',
                'businesses.id',
                'businesses.business_address',
                'taxpayer_roles.name as role_name',
                'businesses.business_id'
            )->get();

        if ($businessIncomeSource or $employmentIncomeSource) {
            $responseMessage = "Data found for your query";
            $status = true;
        }

        return [
            'business_income' => $businessIncomeSource,
            'employment_income' => $employmentIncomeSource,
            'status' => $status,
            'message' => $responseMessage
        ];
    }

    public function createNewTaxData(array $taxRecord)
    {
        $taxpayerInformation = $taxRecord['taxpayer_information'];
        $businessRecords =  count($taxRecord['business_income_source']) > 0 ? $taxRecord['business_income_source'] : null;

        $employmentInformation = count($taxRecord['employment_income_source']) > 0 ? $taxRecord['employment_income_source'] : null;

        $businessOrEmployementRecords = $businessRecords ? $businessRecords : $employmentInformation;

        foreach ($taxRecord['tax_analysis'] as $record) {

            if ($record['id'] == null) {

                $newTaxrecord = TccApplicationTaxRecord::create([
                    'total_income' => $record['total_income'],
                    "tax_year" => $record['year'],
                    "total_tax_due" => $record['total_tax_due'],
                    "total_tax_paid" => $record['total_tax_paid'],
                    'taxpayer_id' => $taxpayerInformation->taxpayer_id
                ]);

                TccApplicationTaxRecordDetail::create([
                    'total_income' => $record['total_income'],
                    "tax_year" => $record['year'],
                    "total_tax_due" => $record['total_tax_due'],
                    "total_tax_paid" => $record['total_tax_paid'],
                    'taxpayer_id' => $taxpayerInformation->taxpayer_id,
                    'business_id' => $businessOrEmployementRecords != null ? $businessOrEmployementRecords[0]->business_id : null,
                    'tcc_application_tax_record_id' => $newTaxrecord->id
                ]);
            }
        }
        return;
    }

    public  function checkIfATaxPayerIsLinkedToAbusiness($taxRecord)
    {

        $businessRecords =  count($taxRecord['business_income_source']) > 0 ? $taxRecord['business_income_source'] : null;

        $employmentInformation = count($taxRecord['employment_income_source']) > 0 ? $taxRecord['employment_income_source'] : null;

        $businessOrEmployementRecords = $businessRecords ? $businessRecords : $employmentInformation;
        return $businessOrEmployementRecords;
    }

    public static function sendTCCertificateEmail($tccApplication)
    {
        $userToEmail = null;
        $sendEmail = null;

        if ($tccApplication) {
            $individual = Individual::where(['taxpayer_id' => $tccApplication->taxpayer_id])->first();
            if ($individual) {
                $userToEmail = User::where(['individual_id' => $individual->id])->first();
            }
        }

        if ($userToEmail) {

            $data = self::getTCCertificateData($tccApplication);

            $listOfAttachmentFromHtml = new ListOfAttachmentFromHtml();

            $html = view('file_templates.tcc_certificate_template', $data)->render();

            $listOfAttachmentFromHtml->appendAttachment(new AttachmentFromHtml(
                $html,
                'tax_clearance_certificate_' . $tccApplication->taxpayer_id . '.pdf',
                'application/pdf'
            ));

            $sendEmail = EmailUtils::sendEmail(
                config('mail.from.address'),
                $userToEmail->email,
                'tax_clearance_certificate', //update template when amana provide one.
                [
                    'name' => $userToEmail->name,
                    'link_login' => config('const.appHomeUrl'),
                    'image_1' => 'images/email/logo.jpg',
                    'image_2' => 'images/email/banner.jpg',
                    'image_3' => 'images/email/visit-portal.png'
                ],
                $listOfAttachmentFromHtml
            );
        }

        return $sendEmail;
    }

    public static function getTCCertificateData($tccApplication)
    {
        $taxpayer_info = null;
        $tax_records = [];
        $income_sources = [];
        $head_of_station_info = null;

        if ($tccApplication) {

            $taxpayer = Individual::where('taxpayer_id', $tccApplication->taxpayer_id)->first();
            $taxRecords = TccApplicationTaxRecord::where('taxpayer_id', $tccApplication->taxpayer_id)->orderBy('tax_year', 'desc')->get()->take(3);

            $tccService = new TCCService();
            $request = request();
            $request->merge(['taxpayer_id' => $taxpayer->taxpayer_id]);
            $income_sources = $tccService->getTaxPayerIncomeSources($request, $taxpayer);

            $taxpayer_info = $taxpayer;
            $tax_records = $taxRecords;

            $head_of_station_info = User::where([
                'tax_office_id' => $tccApplication->tax_office_id,
                'role_id' => Role::USER_ROLES['revenue_manager'],
            ])->first();
        }

        return [
            'application' => $tccApplication,
            'taxpayer_info' => $taxpayer_info,
            'tax_records' => $tax_records,
            'income_sources' => $income_sources,
            'head_of_station_info' => $head_of_station_info,
        ];
    }
}

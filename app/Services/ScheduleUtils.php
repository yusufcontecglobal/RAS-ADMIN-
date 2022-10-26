<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentRecord;
use App\Models\Corporate;
use App\Models\DASchedule;
use App\Models\DirectAssessment;
use App\Models\Employee;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleRecord;
use App\Models\Timeline;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

final class ScheduleUtils {

    /**
     * 
     * Automativally generate assessment.
     */
    public static function autoGeneratePayeScheduleAndAssessment() {

        $role = Role::where('name', 'system')->first();
        if(!$role) {
            // dump('autoGeneratePayeScheduleAndAssessment: system role not found');
            return false;
        }

        $user = User::where('role_id', $role->id)->first();
        if(!$user) {
            // dump('autoGeneratePayeScheduleAndAssessment: system user not found');
            return false;
        }
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // get the due date
        $firstDayofPreviousMonth = Carbon::now()->startOfMonth()->subMonth()->toDateString();
        $lastDayofPreviousMonth = Carbon::now()->subMonth()->endOfMonth()->toDateString();
        $dueDate = $lastDayofPreviousMonth;

        // get the corporates IDs
        $ids = DB::table('monthly_assessments')
            ->whereDate('due_date', '>=', $firstDayofPreviousMonth)
            ->whereDate('due_date', '<=', $lastDayofPreviousMonth)
            ->pluck('corporate_id')
            ->toArray();

        $corporateIds = DB::table('corporates')
            ->whereNotIn('id', $ids)
            ->pluck('id')
            ->toArray();

        $responseData = $corporateIds;

        if(count($corporateIds) < 1) {
            $responseMessage = count($corporateIds) . ' corporates IDs supplied.';

            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto Generate Assessment'));

            // dump('autoGeneratePayeScheduleAndAssessment: no corporateIds');

            return true;
        }

        // dump(['corporateIds: ' => $corporateIds]);

        ///////////////////////////////////////////////////////

        $scheduleCount = 0;
        $assessmentCount = 0;

        foreach ($corporateIds as $corporateId) {

            $schedule = null;
            $scheduleRecords = [];
            $assessment = null;

            // get corporate this action is to be taken for
            $corporate = Corporate::find($corporateId);
            if(!$corporate) {
                continue;
            }
            
            try {

                /*------------------- create schedule -------------------- */

                $schedule = Schedule::where([
                    'due_date' => $dueDate,
                    'corporate_id' => $corporateId,
                ])->first();

                // schedule not exists?
                if (!$schedule) { 
                    // get employees
                    $employees = Employee::where('corporate_id', $corporateId)->get();
                    if (!$employees || $employees->count() < 1) {
                        $responseMessage = 'No employees found for corporate \'' . $corporate->company_name;
                        // dump(['msg:' => $responseMessage]);
                        continue; 
                    }

                    $forwardTo = Role::TO_EDITOR;

                    $data = [
                        'due_date' => $dueDate,
                        'date_forwarded' => now(),
                        'forwarded_to' => $forwardTo,
                        'user_id' => $user->id,
                        'corporate_id' => $corporateId,
                        'created_by_app_id' => $user->application_id
                    ];

                    $schedule = new Schedule($data); 
                    $schedule->save();

                    $scheduleCount++;

                    // update schedule records
                    foreach ($employees as $employee) {
                        $scheduleRecordItem = [
                            // identifiers
                            'employee_id' => $employee->id,
                            'schedule_id' => $schedule->id,

                            // money
                            'gross_income' => $employee->gross_income,
                            'total_income' => $employee->total_income,
                            'life_assurance' => $employee->life_assurance,

                            'pension' => $employee->pension,
                            'cra' => $employee->cra,
                            'nhis' => $employee->nhis,
                            'nhf' => $employee->nhf,
                        ];

                        $scheduleRecord = ScheduleRecord::create($scheduleRecordItem);

                        // for creating assessment
                        $scheduleRecords[] = $scheduleRecord;
                    }

                } else {
                    $scheduleRecords = $schedule->scheduleRecords;
                }

                /*------------------- create assessment -------------------- */

                $assessment = Assessment::where([
                    'due_date' => $dueDate,
                    'corporate_id' => $corporateId,
                ])->first();

                // assessment not exist?
                if(!$assessment) {
                    $assessmentId = TokenGenerator::makeAssessmentId();
                    $data = [
                        'corporate_id' => $corporateId,
                        'user_id' => $user->id,
                        'due_date' => $dueDate,
                        'assessment_id' => $assessmentId,
                        'monthly_schedule_id' => $schedule->id,
                    ];

                    $assessment = Assessment::create($data); 
                    $assessmentCount++;

                    $monthlyTaxDue = 0;

                    // create assessment records
                    foreach ($scheduleRecords as $scheduleRecord) {

                        $assessmentUtils = new AssessmentUtils($scheduleRecord);

                        $due = $assessmentUtils->getMontlyTaxDue();
                        $monthlyTaxDue += $due;

                        $assessmentRecordItem = [
                            // identifiers
                            'employee_id' => $scheduleRecord->employee_id,
                            'assessment_id' => $assessment->id,

                            // money
                            'gross_income' => $scheduleRecord->gross_income,

                            // calculated values
                            'nontaxable_income' => $assessmentUtils->getNonTaxableIncome(),
                            'taxable_income' => $assessmentUtils->getTaxableIncome(),
                            'monthly_tax_due' => $due,
                        ];

                        AssessmentRecord::create($assessmentRecordItem);
                    }

                    // update assessment
                    $assessment->monthly_tax_due = $monthlyTaxDue;
                    $assessment->save();

                    // update schedule status
                    $schedule->assessment_status = 1;
                    $schedule->save();
                }

                // all good, commit transaction

            } catch (Throwable $e) {

                // dump([
                //     '*** autoGeneratePayeScheduleAndAssessment e:' => $e->getMessage(),
                //     '*** autoGeneratePayeScheduleAndAssessment e:' => $e->getTraceAsString(),
                // ]); // @TODO

                $responseMessage = 'Error has occured.';
                $error = LogUtils::errorLog($e);
            }
        }

        $responseMessage = $scheduleCount . ' Schedules created. ' . $assessmentCount . ' Assessments created.';
        $status = true;

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto Create Assessment'));

        dump('autoGeneratePayeScheduleAndAssessment: ' . $responseMessage);

        return $status;

    }

    /**
     * 
     * updates schedule record (employee), for an open schedule
     */
    public static function updateScheduleRecord(Employee $employee) {

        try {

            $schedule = null;
            $scheduleRecord = ScheduleRecord::where('employee_id', $employee->id)
                ->first();

            if($scheduleRecord) {

                // add employee record to schedule
               $schedule = Schedule::where([
                    'id' => $scheduleRecord->schedule_id,
                    'corporate_id' => $employee->corporate_id,
                    'assessment_status' => 0,
                ])->first();

            } else {

                // add employee record to schedule
                $schedule = Schedule::where([
                    'corporate_id' => $employee->corporate_id,
                    'assessment_status' => 0,
                ])->first();
            }

            if($schedule) {

                $data = [
                    'gross_income' => $employee->gross_income,
                    'total_income' => $employee->total_income,
                    'life_assurance' => $employee->life_assurance,
                    'pension' => $employee->pension,
                    'cra' => $employee->cra,
                    'nhis' => $employee->nhis,
                    'nhf' => $employee->nhf,
                ];

                if($scheduleRecord) {
                    $scheduleRecord->update($data);
                } else {

                    $data['schedule_id'] = $schedule->id;
                    $data['employee_id'] = $employee->id;

                    $scheduleRecord = ScheduleRecord::create($data);
                }

                return true;
            }

            return false;

        } catch(Throwable $e) {
            return false;
        }
    }

    /**
     * 
     * Automativally generate assessment.
     */
    public static function autoCreateDirectAssessment() {

        $role = Role::where('name', 'system')->first();
        if(!$role) return false;
        
        $user = User::where('role_id', $role->id)->first();
        if(!$user) return false;
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        
        // set the due date
        $lastYearStart = Carbon::now()->subYear()->startOfYear();
        $lastYearEnd = Carbon::now()->subYear()->endOfYear();

        $jan27th = Carbon::now()->startOfYear()->addDays(26);
        $jan31st = Carbon::now()->startOfYear()->addDays(30);
        $today = Carbon::now();
        
        if($today->lt($jan27th)) {
            $responseMessage = 'Date not up to the jan 27th.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto generate direct asssessment'));

            // dump($responseMessage);
        
            return true;
        }
        
        if($today->gt($jan31st)) {
            $responseMessage = 'Date greater than the jan 31st.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto generate direct asssessment'));
        
            // dump($responseMessage);

            return true;
        }
                
        // get ids of assessments already generated for this month
        $ids = DirectAssessment::where([
            ['due_date', '>=', $lastYearStart],
            ['due_date', '<=', $lastYearEnd]
        ])->pluck('id')->toArray();

        // get individuals that have not generated assessment
        $individuals = Individual::whereIntegerNotInRaw('id', $ids)->where(function($query) use ($lastYearStart) {
            $query->where('reminder_sent_at', '<', $lastYearStart);
            $query->orWhere('reminder_sent_at', '=', null);
        })->get();

        if($individuals->count() < 1) {
            $responseMessage = $individuals->count() . ' Individual IDs supplied.';
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(new Request(), $error ? $error : $res, 'Auto generate direct asssessment'));
        
            // dump($responseMessage);

            return true;
        }
        
        //////////////////////////////////////////////////////////////
        
        // try {
        
            $assessmentsCount = 0;
            $responseData = [];
                
            // send reminder to individuals
            $assessmentsCount = ScheduleUtils::generateDirectAssessment($user, $individuals, Carbon::parse($jan27th)->endOfYear()->format('Y-m-d'));
        
            $responseMessage = $assessmentsCount . ' Assessments generated.';
            $status = true;
        
        // } catch (Throwable $e) {
        //     $responseMessage = 'Error has occured.';
        //     $error = LogUtils::errorLog($e);
        // }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'Auto generate direct asssessment'));
        
        return $status;
    }

    public static function generateDirectAssessment(User $user, $individuals, $dueDate): int {

        // dump(['Individuals Count: ' => $individuals->count()]);

        $countCreated = 0;

        foreach($individuals as $individual) {

            // dump(['Individual ID: ' => $individual->id]);

            try {

                // get records for this assessment
                $dARecordData = AssessmentUtils::getDaRecordData($individual); 

                // dump([$dARecordData['status'], $dARecordData['message']]);
            
                if(!$dARecordData['status']) {
                    return false;
                }

                // DARecord instance exists via 'data' key, for success status
                if(!$dARecordData['data']) {
                    return false;
                }

                // DARecord instance exists via 'data' key, for success status
                $dARecord = $dARecordData['data'];

                // create assessment
                //----------------------------

                $validatedData['assessment_id'] = TokenGenerator::makeAssessmentId();
                $validatedData['individual_id'] = $individual->id;
                $validatedData['taxpayer_id'] = $individual->taxpayer_id;
                $validatedData['created_by'] = $user->id;
                $validatedData['created_by_app_id'] = $user->application_id;
                $validatedData['taxpayer_id'] = $individual->taxpayer_id;

                // get calculated values for the assessment
                $record = AssessmentUtils::getDirectAssessmentComputedData($dARecord);

                if(!$record['status']) {
                    return false;
                }

                // merge gross_income, taxable_income, non_taxable_income and amount_due
                $validatedData = array_merge($validatedData, $record['data']);

                $assessment = DirectAssessment::create($validatedData);
                $schedule = DASchedule::where([
                    'individual_id' => $individual->id,
                    'due_date' => $dueDate,
                ])->first();

                // update schedule if any
                if($schedule) {
                    if($schedule) {
                        $schedule->assessment_status = 1;
                        $schedule->save();
                    }
                }

                // set dependency column for DARecord and save
                $dARecord->direct_assessment_id = $assessment->id;
                $dARecord->save();

                $timelineData = [
                    'title' => $user->name . ' generated a direct assessment.',
                    'individual_id' => $individual->id,
                    'user_id' => $user->id,
                    'tax_office_id' => $user->tax_office_id,
                    'role_id' => $user->role_id,
                    'application_id' => $user->application_id,
                ];

                Timeline::create($timelineData);

                $countCreated++;

            } catch (Throwable $e) {

            }
        }

        return $countCreated;
    }
}
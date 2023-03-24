<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentRecord;
use App\Models\Corporate;
use App\Models\DARecord;
use App\Models\DASchedule;
use App\Models\DDeduction;
use App\Models\DIncome;
use App\Models\DirectAssessment;
use App\Models\DirectAssessmentUpdate;
use App\Models\DRelief;
use App\Models\Employee;
use App\Models\Individual;
use App\Models\IScheduleRecord;
use App\Models\ListOfAttachmentFromHtml;
use App\Models\Schedule;
use App\Models\ScheduleRecord;
use App\Models\TaxCalculator;
use App\Models\WHTAssessment;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 *
 * Handles assessment/tax calculations
 */
final class AssessmentUtils
{
    private $scheduleRecord;
    private $nonTaxableIncome;
    private $taxableIncome;
    private $totalIncome;

    public function __construct(IScheduleRecord $scheduleRecord)
    {
        if (
            !is_numeric($scheduleRecord->gross_income) ||
            !is_numeric($scheduleRecord->cra) ||
            !is_numeric($scheduleRecord->pension) ||
            !is_numeric($scheduleRecord->nhis) ||
            !is_numeric($scheduleRecord->nhf) ||
            !is_numeric($scheduleRecord->total_income)
        ) {
            throw new Exception("IScheduleRecord: Invalid properties", 1);
        }

        $this->scheduleRecord = $scheduleRecord;
        $this->totalIncome = $scheduleRecord->total_income;

        $this->nonTaxableIncome = $this->scheduleRecord->cra +
            $this->scheduleRecord->pension +
            $this->scheduleRecord->nhis +
            $this->scheduleRecord->nhf +
            $this->scheduleRecord->life_assurance;

        $this->taxableIncome = $this->scheduleRecord->total_income - $this->nonTaxableIncome;
    }

    public function getNonTaxableIncome()
    {
        return $this->nonTaxableIncome;
    }

    public function getTaxableIncome()
    {
        return $this->taxableIncome;
    }

    public function getAnnualTaxDue()
    {
        $due = $this->monthlyTaxDue($this->taxableIncome) * 12;
        return $due;
    }

    public function getMontlyTaxDue()
    {
        $due = $this->monthlyTaxDue($this->taxableIncome);

        if ($due <= $this->totalIncome * 0.01) {
            $due = $this->totalIncome * 0.01;
        }

        return number_format((float) $due, 2, '.', '');
    }

    public static function getMonthlyTaxDueForAnnualReturns($taxableIncome)
    {
        return number_format((float) self::monthlyTaxDue($taxableIncome),2,'.','');
    }

    /**
     * PAYE tax on monthly baiss
     */
    private static function monthlyTaxDue($taxableIncome)
    {
        $amountDue = 0;

        // first 25000 at 7%
        $stepMaxAmount = 25000;
        $stepFactor = 0.07;
        $amountDue += $taxableIncome < $stepMaxAmount ? $taxableIncome * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncome = $taxableIncome - $stepMaxAmount;
        if ($taxableIncome <= 0) return $amountDue;

        // next 25000 at 11%
        $stepMaxAmount = 25000;
        $stepFactor = 0.11;
        $amountDue += $taxableIncome < $stepMaxAmount ? $taxableIncome * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncome = $taxableIncome - $stepMaxAmount;
        if ($taxableIncome <= 0) return $amountDue;

        // next 41666.67 at 15%
        $stepMaxAmount = 41666.67;
        $stepFactor = 0.15;
        $amountDue += $taxableIncome < $stepMaxAmount ? $taxableIncome * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncome = $taxableIncome - $stepMaxAmount;
        if ($taxableIncome <= 0) return $amountDue;

        // next 41666.67 at 19%
        $stepMaxAmount = 41666.67;
        $stepFactor = 0.19;
        $amountDue += $taxableIncome < $stepMaxAmount ? $taxableIncome * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncome = $taxableIncome - $stepMaxAmount;
        if ($taxableIncome <= 0) return $amountDue;

        // next 133333.33 at 21%
        $stepMaxAmount = 133333.33;
        $stepFactor = 0.21;
        $amountDue += $taxableIncome < $stepMaxAmount ? $taxableIncome * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncome = $taxableIncome - $stepMaxAmount;
        if ($taxableIncome <= 0) return $amountDue;

        // above 266666.66 at 24%
        $stepFactor = 0.24;
        $amountDue += $taxableIncome * $stepFactor;

        return $amountDue;
    }

    public static function verifyIndividualAssessmentRequestTax($request)
    {
        $grossIncome = AssessmentUtils::grossIncome(
            $request->incomes['trade_business_income'],
            $request->reliefs['nps'],
            $request->reliefs['nhis'],
            $request->reliefs['nhf'],
            $request->reliefs['life_assurance']
        );

        // cra is now a computed value
        $cra = AssessmentUtils::cra($grossIncome, true);

        $nonTaxableIncome = $request->reliefs['nps'] +
            $request->deductions['gratuities'] +
            $request->deductions['bonus'] +
            $request->deductions['other_deductions'] +
            $request->deductions['losses'] +
            $request->deductions['balancing_allowance'] +
            $request->deductions['capital_allowance'] +
            $cra +
            $request->reliefs['nhis'] +
            $request->reliefs['nhf'] +
            $request->reliefs['life_assurance'];

        $totalIncome =  $request->incomes['trade_business_income'] +
            $request->incomes['employment_income'] +
            $request->incomes['consultancy_fee'] +
            $request->incomes['other_income'] +
            $request->incomes['director_fee'] +
            $request->incomes['benefit_in_kind'] +
            $request->incomes['terminal_bonus'] +
            $request->incomes['contract'] +
            $request->incomes['allowance'] +
            $request->incomes['profit_sharing'] +
            $request->incomes['commission'] +
            $request->incomes['interest'] +
            $request->incomes['royalty'] +
            $request->incomes['rent'] +
            $request->incomes['balancing_charge'];

        $taxableIncome = $totalIncome - $nonTaxableIncome;

        if ($taxableIncome < 0) {
            return [
                'status' => false,
                'message' => 'Taxable Income (Grosss Income - Non-taxable Income) must not be less than zero.',
                'data' => null,
            ];
        }

        return [
            'status' => true,
            'message' => 'OK',
            'data' => [
                'gross_income' => $grossIncome,
                'cra' => $cra,
                'non_taxable_income' => $nonTaxableIncome,
                'taxable_income' => $taxableIncome,
                'amount_due' => AssessmentUtils::getAnnualDATaxDue($taxableIncome),
            ],
        ];
    }

    /**
     * compute and get assessment values
     */
    public static function getDirectAssessmentComputedData(
        DARecord $dARecord,
        string $assessmentType = DirectAssessment::TYPE_NORMAL,
        $estimatedTotalIncome = null,
        $appealUpdate = null
    ) {

        $taxableIncome = 0;
        $nonTaxableIncome = 0;
        $totalIncome = 0;
        $grossIncome = 0;
        $cra = 0;

        if ($estimatedTotalIncome && $estimatedTotalIncome > 0 || $appealUpdate) {
            $totalIncome = $estimatedTotalIncome;
            $grossIncome = $estimatedTotalIncome;

            $craV1 = $grossIncome * 0.2 + 200000;
            $craV2 = $grossIncome * 0.21;
            $cra = $craV1 > $craV2 ? $craV1 : $craV2;

            $taxableIncome = $totalIncome - $cra;
        } elseif (strtolower(trim($assessmentType)) === strtolower(DirectAssessment::TYPE_BEST_OF_JUDGEMENT)) {
            $totalIncome = $dARecord->trade_business_income;
            $grossIncome = $dARecord->trade_business_income;

            $craV1 = $grossIncome * 0.2 + 200000;
            $craV2 = $grossIncome * 0.21;
            $cra = $craV1 > $craV2 ? $craV1 : $craV2;

            $taxableIncome = $dARecord->total_income - $cra;
        } else {
            $totalIncome = AssessmentUtils::totalDaIncomeFromDaRecord($dARecord);

            $grossIncome = AssessmentUtils::grossIncome(
                $totalIncome,
                $dARecord->nps,
                $dARecord->nhis,
                $dARecord->nhf,
                $dARecord->life_assurance
            );

            $nonTaxableIncome = AssessmentUtils::nonTaxableIncome(
                $dARecord->cra,
                $dARecord->nps,
                $dARecord->nhis,
                $dARecord->pension,
                $dARecord->life_assurance
            );

            $taxableIncome = $dARecord->total_income - $nonTaxableIncome;
            $cra = $dARecord->cra;
        }

        if ($taxableIncome < 0) {

            $taxableIncomeErrMsg = '(trade-business + employment + consultancy-fee + other-income + director-fees + benefit-of-kind + terminal-bonus + contract + income-allowance + profit-sharing + commission + balancing-charge + royalty) - (pension-scheme + gratuities + bonus + other-deductions + losses + balancing-allowance + capital-allowance + cra + personal-relief-allowance + personal-allowance + nhis + nhf + life-assurance + ordinary-share) must not be less than zero.';

            return [
                'status' => false,
                'message' => 'Gross income must not be less than non-taxable income. That is: ' . $taxableIncomeErrMsg,
                'data' => null,
            ];
        }

        return [
            'status' => true,
            'message' => 'OK',
            'data' => [
                'gross_income' => $grossIncome,
                'non_taxable_income' => $nonTaxableIncome,
                'taxable_income' => $taxableIncome,
                'amount_due' => AssessmentUtils::getAnnualDATaxDue($taxableIncome),
                'cra' => $cra,
                'total_income' => $totalIncome,
            ],
        ];
    }

    public static function getAssesmentUpdate(DirectAssessment $assessment, Individual $individual, DARecord $dARecord)
    {
        // if updated previosuly, keep using the original self_assessed_income and self_assessed_tax
        $selfAssessedIncome = null;
        $selfAssessedTax = null;
        $existingUpdate = DirectAssessmentUpdate::where('direct_assessment_id', $assessment->id)->first();
        if ($existingUpdate) {
            $selfAssessedIncome = $existingUpdate->self_assessed_income;
            $selfAssessedTax = $existingUpdate->self_assessed_tax;
        }
        $directAssessmentUpdate = new DirectAssessmentUpdate([
            'direct_assessment_id'          => $assessment->id,
            'individual_id'                 => $individual->id,
            'tax_office_id'                 => $individual->tax_office_id,
            'self_assessed_income'          => $selfAssessedIncome ?? $dARecord->total_income,
            'self_assessed_tax'             => $selfAssessedTax ?? $assessment->amount_due,
            'amount_paid'                   => $assessment->amount_paid,
            'is_boj'                        => true,
        ]);

        return $directAssessmentUpdate;
    }

    public static function totalDaIncomeFromDaRecord(DARecord $dARecord)
    {

        return  $dARecord->trade_business_income +
            $dARecord->employment +
            $dARecord->consultancy_fee +
            $dARecord->other_income +
            $dARecord->director_fees +
            $dARecord->benefit_of_kind +
            $dARecord->terminal_bonus +
            $dARecord->contract +
            $dARecord->allowance +
            $dARecord->profit_sharing +
            $dARecord->commission +
            $dARecord->interest +
            $dARecord->royalty +
            $dARecord->rent +
            $dARecord->balancing_charge;
    }
    /** This is for direct assesement calculation and this is also annaully base */
    public static function getAnnualDATaxDue($taxableIncomeBalance, $amountDue = 0)
    {
        // first 300,000 at 7%
        $stepMaxAmount = 300000;
        $stepFactor = 0.07;
        $amountDue += $taxableIncomeBalance < $stepMaxAmount ? $taxableIncomeBalance * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncomeBalance = $taxableIncomeBalance - $stepMaxAmount;
        if ($taxableIncomeBalance <= 0) return $amountDue;

        // next 300,000 at 11%
        $stepMaxAmount = 300000;
        $stepFactor = 0.11;
        $amountDue += $taxableIncomeBalance < $stepMaxAmount ? $taxableIncomeBalance * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncomeBalance = $taxableIncomeBalance - $stepMaxAmount;
        if ($taxableIncomeBalance <= 0) return $amountDue;

        // next 500,000 at 15%
        $stepMaxAmount = 500000;
        $stepFactor = 0.15;
        $amountDue += $taxableIncomeBalance < $stepMaxAmount ? $taxableIncomeBalance * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncomeBalance = $taxableIncomeBalance - $stepMaxAmount;
        if ($taxableIncomeBalance <= 0) return $amountDue;

        // next 500,000 at 19%
        $stepMaxAmount = 500000;
        $stepFactor = 0.19;
        $amountDue += $taxableIncomeBalance < $stepMaxAmount ? $taxableIncomeBalance * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncomeBalance = $taxableIncomeBalance - $stepMaxAmount;
        if ($taxableIncomeBalance <= 0) return $amountDue;

        // next 1,600,000 at 21%
        $stepMaxAmount = 1600000;
        $stepFactor = 0.21;
        $amountDue += $taxableIncomeBalance < $stepMaxAmount ? $taxableIncomeBalance * $stepFactor : $stepMaxAmount * $stepFactor;
        $taxableIncomeBalance = $taxableIncomeBalance - $stepMaxAmount;
        if ($taxableIncomeBalance <= 0) return $amountDue;

        // above 3,200,000 at 24%
        $stepFactor = 0.24;
        $amountDue += $taxableIncomeBalance * $stepFactor;
        return $amountDue;
    }

    public static function getDaRecordData(Individual $individual): array
    {

        $data = [
            'taxpayer_id' => $individual->taxpayer_id,
        ];

        // get DIncome
        $dIncome = DIncome::where('individual_id', $individual->id)->first();

        if ($dIncome) {
            $data['trade_business_income'] = $dIncome->trade_business_income;
            $data['employment_income'] = $dIncome->employment_income;
            $data['consultancy_fee'] = $dIncome->consultancy_fee;
            $data['other_income'] = $dIncome->other_income;
            $data['director_fee'] = $dIncome->director_fee;

            $data['benefit_in_kind'] = $dIncome->benefit_in_kind;
            $data['terminal_bonus'] = $dIncome->terminal_bonus;
            $data['contract'] = $dIncome->contract;
            $data['allowance'] = $dIncome->allowance;
            $data['profit_sharing'] = $dIncome->profit_sharing;

            $data['commission'] = $dIncome->commission;
            // $data['dividend'] = $dIncome->dividend;
            $data['interest'] = $dIncome->interest;
            $data['royalty'] = $dIncome->royalty;
            $data['rent'] = $dIncome->rent;

            $data['balancing_charge'] = $dIncome->balancing_charge;

            $data['total_income'] = $dIncome->total_income;
            $data['gross_income'] = $dIncome->gross_income;
        }

        // get DDeduction
        $dDeduction = DDeduction::where('individual_id', $individual->id)->first();
        if ($dDeduction) {
            $data['gratuities'] = $dDeduction->gratuities;
            $data['bonus'] = $dDeduction->bonus;
            $data['other_deductions'] = $dDeduction->other_deductions;
            $data['losses'] = $dDeduction->losses;
            $data['balancing_allowance'] = $dDeduction->balancing_allowance;

            $data['capital_allowance'] = $dDeduction->capital_allowance;
        }

        // get DRelief
        $dRelief = DRelief::where('individual_id', $individual->id)->first();
        if ($dRelief) {
            $data['cra'] = $dRelief->cra;
            // $data['pra'] = $dRelief->pra;
            $data['nhis'] = $dRelief->nhis;
            $data['nhf'] = $dRelief->nhf;
            $data['life_assurance'] = $dRelief->life_assurance;

            $data['nps'] = $dRelief->nps;
            // $data['personal_allowance'] = $dRelief->personal_allowance;
            $data['ordinary_share_holding'] = $dRelief->ordinary_share_holding;
        }

        $message = '';
        if (!$dIncome) $message .= 'No Income data found.';
        if (!$dDeduction) $message .= ' No Deductions data found.';
        if (!$dRelief) $message .= ' No Reliefs data found.';

        if ($message !== '') {
            return [
                'status' => false,
                'message' => $message,
                'data' => null,
            ];
        }

        $data = new DARecord($data);

        return [
            'status' => true,
            'message' => 'OK.',
            'data' => $data,
        ];
    }

    public static function grossIncome($totalIncome, $pension, $nhis, $nhf, $lifeAssurance)

    {
        //        print_r($totalIncome - ($pension + $nhis + $nhf + $lifeAssurance));
        return ($totalIncome - ($pension + $nhis + $nhf + $lifeAssurance));
    }

    public static function nonTaxableIncome($cra, $pension, $nhis, $nhf, $lifeAssurance)
    {
        return ($cra + $pension + $nhis + $nhf + $lifeAssurance);
    }

    public static function taxableIncome($totalIncome, $nonTaxableIncome)
    {
        return $totalIncome - $nonTaxableIncome;
    }

    /**
     * the CRA is the higher values between the two calculations
     */
    public static function cra($grossIncome, bool $forDirectAssessment = false)
    {

        if ($forDirectAssessment) {
            $cra1 = ($grossIncome * 0.2) + 200000;
            $cra2 = ($grossIncome * 0.21);
        } else {
            $cra1 = ($grossIncome * 0.2) + 16666.667;
            $cra2 = ($grossIncome * 0.21);
        }

        return $cra1 > $cra2 ? $cra1 : $cra2;
    }

    public static function getGeneralAssessmentEmailAttachHtml(WHTAssessment $assessment,$taxpayer)
    {
        if (!$taxpayer){ return null;}else{

        $taxpayer_name = $taxpayer['Name'];
        $address =$taxpayer['Address'];
        $taxpayer_id = $taxpayer['TaxpayerID'];
        $phone = $taxpayer['Phone'];
        $amountDue = $assessment['AmountDue'];
        $amountToPay = $assessment['AmountToPay'];

        $html = "<table border='0' width='100%' cellpadding='10' style='background: #f0f0f0;'><tr><td width='40%'><img src='" . public_path('images/email/logo.jpg') . "' width='100%'></td><td width='60%' align='right' style='font-size: 18px;'><strong>REVENUE AUTOMATION SYSTEM</strong><br> <span style='font-size: 12px;'>2. Lafia Zonal Office, Kasuwa Tomatoes, Lafia</span></td></tr></table> <br><table width='100%' border='0' ><tr><td align='center' colspan='2' style='font-size: 18px;'> <strong>Taxpayer Information</strong></td></tr></table> <br><br><table width='100%' border='0' style='border-collapse: collapse;'><tr><td><table width='100%' border='1' style='border-collapse: collapse; font-size: 10px;' cellpadding='6'><tr><td>Taxpayer Name</td><td> $taxpayer_name </td></tr><tr><td>Date Generated</td><td> " . Carbon::parse($assessment->created_at)->format('F Y') . "</td></tr><tr><td>Address</td><td>$address</td></tr></table></td><td><table width='100%' border='1' style='border-collapse: collapse; font-size: 10px;' cellpadding='6'><tr><td>Taxpayer ID</td><td>$taxpayer_id</td></tr><tr><td>Amount to Pay(NGN)</td><td>$amountToPay</td></tr><tr><td>Phone Number</td><td>$phone</td></tr></table></td></tr></table> <br><br><table border='0' cellpadding='0' width='100%' ><tr><td align='center' style='font-size: 18px;'><strong>" . Carbon::parse($assessment->date_generated)->format('F Y') . " PAYE Tax Analysis</strong></td></tr></table><table border='0' width='100%' style='border: 1px solid #eee;'><tr style='background-color: #eee;font-size: 10px;'><td>Sn.</td><td>Taxpayer ID</td><td>First Name</td><td>Surname</td>";
        }
        $html .= "<tr style='background-color: #fff;font-size: 12px;'><td colspan='13'>&nbsp;</td></tr><tr style='background-color: #fff;font-size: 12px;'><td colspan='12' align='right'><strong>Total (NGN)</strong></td><td colspan='12' ><strong>$amountDue</strong></td></tr></table>";

        return $html;
    }
    public static function getAssessmentEmailAttachHtml($assessment,$taxDue,$dueDate,$isForMonthlyAssessment=false)
    {
        $corporate = Corporate::find($assessment->corporate_id);
        if (!$corporate) return null;

        $html = "<table border='0' width='100%' cellpadding='10' style='background: #f0f0f0;'><tr><td width='40%'><img src='" . public_path('images/email/logo.jpg') . "' width='100%'></td><td width='60%' align='right' style='font-size: 18px;'><strong>REVENUE AUTOMATION SYSTEM</strong><br> <span style='font-size: 12px;'>2. Lafia Zonal Office, Kasuwa Tomatoes, Lafia</span></td></tr></table> <br><table width='100%' border='0' ><tr><td align='center' colspan='2' style='font-size: 18px;'> <strong>Taxpayer Information</strong></td></tr></table> <br><br><table width='100%' border='0' style='border-collapse: collapse;'><tr><td><table width='100%' border='1' style='border-collapse: collapse; font-size: 10px;' cellpadding='6'><tr><td>Taxpayer Name</td><td>$corporate->company_name</td></tr><tr><td>Date Generated</td><td> " . Carbon::parse($assessment->created_at)->format('F Y') . "</td></tr><tr><td>Address</td><td>$corporate->contact_address</td></tr></table></td><td><table width='100%' border='1' style='border-collapse: collapse; font-size: 10px;' cellpadding='6'><tr><td>Taxpayer ID</td><td>$corporate->taxpayer_id</td></tr><tr><td>Amount to Pay(NGN)</td><td>$taxDue</td></tr><tr><td>Phone Number</td><td>$corporate->phone</td></tr></table></td></tr></table> <br><br><table border='0' cellpadding='0' width='100%' ><tr><td align='center' style='font-size: 18px;'><strong>" . Carbon::parse($dueDate)->format('F Y') . " PAYE Tax Analysis</strong></td></tr></table><table border='0' width='100%' style='border: 1px solid #eee;'><tr style='background-color: #eee;font-size: 10px;'><td>Sn.</td><td>Taxpayer ID</td><td>First Name</td><td>Surname</td><td>Gross Income(NGN)</td><td>CRA(NGN)</td><td>Pension(NGN)</td><td>NHF(NGN)</td><td>NHIS(NGN)</td><td>Total Non-Taxable Income(NGN)</td><td>Total Taxable Income(NGN)</td><td>Annual Tax Due(NGN)</td><td>Total Monthly Tax(NGN)</td></tr>";

        $monthlySchedule=null;
        if($isForMonthlyAssessment ==true){
            $monthlySchedule = Schedule::find($assessment->monthly_schedule_id);
        }
        
        //Prevent trying to assess id of non object error
        $assessmentRecords=null;
        if($monthlySchedule){

            $assessmentRecords = DB::table('monthly_schedule_records')
                ->leftJoin('monthly_assessment_records', 'monthly_assessment_records.employee_id', 'monthly_schedule_records.employee_id')
                ->leftJoin('employees', 'employees.id', 'monthly_assessment_records.employee_id')
                ->where('monthly_schedule_records.schedule_id', $monthlySchedule->id)
                ->where('monthly_assessment_records.assessment_id', $assessment->id)
                ->select(
                    'monthly_assessment_records.*',
                    'employees.id as employee_id',
                    'employees.first_name',
                    'employees.last_name',
                    'employees.taxpayer_id',
                    'monthly_schedule_records.nhis',
                    'monthly_schedule_records.nhf',
                    'monthly_schedule_records.pension',
                    'monthly_schedule_records.cra',
                    'monthly_schedule_records.life_assurance',
                    'monthly_schedule_records.total_income',
                )
                ->groupBy('monthly_schedule_records.id')
                ->get();
        }


        if ($assessmentRecords) {
            $i = 0;

            foreach ($assessmentRecords as $assessmentRecord) {

                $i++;

                $annualTax = $assessmentRecord->monthly_tax_due * 12;

                $html .= "<tr style='background-color: #fff;font-size: 12px;'><td>$i</td><td>$assessmentRecord->taxpayer_id</td><td>$assessmentRecord->first_name</td><td>$assessmentRecord->last_name</td><td>$assessmentRecord->gross_income</td><td>$assessmentRecord->cra</td><td>$assessmentRecord->pension</td><td>$assessmentRecord->nhf</td><td>$assessmentRecord->nhis</td><td>$assessmentRecord->nontaxable_income</td><td>$assessmentRecord->taxable_income</td><td>$annualTax</td><td>$assessmentRecord->monthly_tax_due</td></tr>";
            }
        }

        $html .= "<tr style='background-color: #fff;font-size: 12px;'><td colspan='13'>&nbsp;</td></tr><tr style='background-color: #fff;font-size: 12px;'><td colspan='12' align='right'><strong>Total (NGN)</strong></td><td colspan='12' ><strong>$taxDue</strong></td></tr></table>";

        return $html;
    }

    public static function getDirectAssessmentEmailAttachHtml($assessment)
    {

        $individual = Individual::find($assessment->individual_id);
        if (!$individual) return null;

        $html = "<table border='0' width='100%' cellpadding='10' style='background: #f0f0f0;'><tr><td width='40%'><img src='" . public_path('images/email/logo.jpg') . "' width='100%'></td><td width='60%' align='right' style='font-size: 18px;'><strong>REVENUE AUTOMATION SYSTEM</strong><br> <span style='font-size: 12px;'>2. Lafia Zonal Office, Kasuwa Tomatoes, Lafia</span></td></tr></table> <br><table width='100%' border='0' ><tr><td align='center' colspan='2' style='font-size: 18px;'> <strong>Taxpayer Information</strong></td></tr></table> <br><br><table width='100%' border='0' style='border-collapse: collapse;'><tr><td><table width='100%' border='1' style='border-collapse: collapse; font-size: 10px;' cellpadding='6'><tr><td>Taxpayer Name</td><td>$individual->first_name $individual->surname</td></tr><tr><td>Date Generated</td><td> " . Carbon::parse($assessment->created_at)->format('F Y') . "</td></tr><tr><td>Address</td><td>$individual->home_address</td></tr></table></td><td><table width='100%' border='1' style='border-collapse: collapse; font-size: 10px;' cellpadding='6'><tr><td>Taxpayer ID</td><td>$individual->taxpayer_id</td></tr><tr><td>Amount to Pay(NGN)</td><td>$assessment->amount_due</td></tr><tr><td>Phone Number</td><td>$individual->phone</td></tr></table></td></tr></table> <br><br><table border='0' cellpadding='0' width='100%' ><tr><td align='center' style='font-size: 18px;'><strong>" . Carbon::parse($assessment->due_date)->format('Y') . " Direct Assessment Tax Analysis</strong></td></tr></table><table border='0' width='100%' style='border: 1px solid #eee;'><tr style='background-color: #eee;font-size: 10px;'><td>Gross Income(NGN)</td><td>Non-Taxable Income(NGN)</td><td>Taxable Income(NGN)</td><td>Total Tax(NGN)</td></tr>";
        $html .= "<tr style='background-color: #fff;font-size: 12px;'><td>$assessment->gross_income</td><td>$assessment->non_taxable_income</td><td>$assessment->taxable_income</td><td>$assessment->amount_due</td></tr>";
        $html .= "<tr style='background-color: #fff;font-size: 12px;'><td colspan='4'>&nbsp;</td></tr><tr style='background-color: #fff;font-size: 12px;'><td colspan='4' align='right'><strong>Total (NGN)</strong></td><td colspan='4' ><strong>$assessment->amount_due</strong></td></tr></table>";

        return $html;
    }

    public static function getIndividualPayeTax(Individual $individual, $dateStart = null, $dateEnd = null): float
    {

        $query = [
            ['taxpayer_id', '=', $individual->taxpayer_id]
        ];
        if ($dateStart && $dateEnd) {
            $query = array_merge($query, [
                ['created_at', '>=', $dateStart],
                ['created_at', '<=', $dateEnd],
            ]);
        }

        $employee = Employee::where($query)->first();
        if (!$employee) {
            return 0;
        }

        $assessmentAmount = DB::table('monthly_assessment_records')
            ->leftJoin('monthly_assessments', 'monthly_assessments.id', 'monthly_assessment_records.assessment_id')
            ->where('monthly_assessments.payment_status', 1)
            ->sum('monthly_assessment_records.monthly_tax_due');

        return $assessmentAmount;
    }

    public static function getTaxpayer(string $taxpayer_id)
    {
        $taxpayerIdPrefix = substr($taxpayer_id, 0, 3);
        $taxpayer = null;

        if ($taxpayerIdPrefix == "IND") {
            $taxpayer = Individual::where('taxpayer_id', $taxpayer_id)->first();
        } elseif ($taxpayerIdPrefix == "CMP") {
            $taxpayer = Corporate::where('taxpayer_id', $taxpayer_id)->first();
        }

        return $taxpayer;
    }
}

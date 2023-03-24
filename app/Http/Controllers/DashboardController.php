<?php

namespace App\Http\Controllers;

use App\Models\AnnualReturn;
use App\Models\Application;
use App\Models\Assessment;
use App\Models\Corporate;
use App\Models\DAAppeal;
use App\Models\DirectAssessment;
use App\Models\Employee;
use App\Models\FileProjection;
use App\Models\FileProjectionData;
use App\Models\Individual;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Reassessment;
use App\Models\Schedule;
use App\Models\Timeline;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\FormatUtils;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;
use App\Models\AssetTaxpayer;

class DashboardController extends Controller
{

    /**
    * get data for the dashnoard home of tax office user
    */
    public function taxOfficeHome(Request $request) {
        $responseData = [];
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if(!$user->hasRole('revenue_super_admin')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
        ]);

        $corporateColEquals = $request->validate([
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'id' => 'nullable|integer',
        ]);
        
        if($request->corporate_id) {
            $corporateColEquals = array_merge($corporateColEquals, [
                'id' => 'nullable|integer',
            ]);
        }

        $individualColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
        ]);
        if($request->individual_id) {
            $individualColEquals = array_merge($individualColEquals, [
                'id' => 'nullable|integer',
            ]);
        }

        try {
 
            // filter query
            $corporateQuery = [];
            $individualQuery = [];

            foreach ($corporateColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($individualColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $individualQuery = array_merge($individualQuery, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }

            /* ---------------------------------
             get data
            ------------------------------------ */

            $appIdCorporate = Application::where('unique_name', Application::UNIQUE_NAME_CORPORATE)->first()->id;
            $appIdAdmin =  Application::where('unique_name', Application::UNIQUE_NAME_ADMIN)->first()->id;
            $appIdIndividual = Application::where('unique_name', Application::UNIQUE_NAME_INDIVIDUAL)->first()->id;

            // taxpayers
            // -------------------------------------------------------------------------
            $corporatesCount = DB::table('corporates')->where($corporateQuery)->count();
            $individualsCount = DB::table('individuals')->where($individualQuery)->count();
            $responseData['count_taxpayers'] = $corporatesCount + $individualsCount;

            $regSelfService = Corporate::where('created_by_app_id', $appIdCorporate)
                                        ->where($corporateQuery)
                                        ->count() +
                              Individual::where('created_by_app_id', $appIdIndividual)
                                        ->where($individualQuery)
                                        ->count();
            $regAdmin = Corporate::where('created_by_app_id', $appIdAdmin)
                                 ->where($corporateQuery)
                                 ->count() + 
                        Individual::where('created_by_app_id', $appIdAdmin)
                                 ->where($individualQuery)
                                 ->count();

            // taxpayer types
            // -------------------------------------------------------------------------
            $responseData['taxpayer_types'] = [
                'corporate_taxpayers' => [
                    'count' => $corporatesCount,
                    'title' => 'Corporate Taxpayers'
                ],
                'individual_taxpayers' => [
                    'count' => $individualsCount,
                    'title' => 'Individual Taxpayers'
                ],
                'self_service_portal' => [
                    'count' => $regSelfService,
                    'title' => 'Registered on Self-Service Portal'
                ],
                'admin_portal' => [
                    'count' => $regAdmin,
                    'title' => 'Registered on Admin Portal'
                ],
            ];
            // -------------------------------------------------------------------------

            // invoices
            // -------------------------------------------------------------------------
            $responseData['count_paid_invoices'] = DB::table('invoices')
                ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
                ->where('payment_status', 1)
                ->where(function($query) use ($corporateQuery, $individualQuery) {
                    $query->where($corporateQuery)
                        ->orWhere($individualQuery);
                })
                ->count();

            $responseData['count_unpaid_invoices'] = DB::table('invoices')
                ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
                ->where('payment_status', 0)
                ->where(function($query) use ($corporateQuery, $individualQuery) {
                    $query->where($corporateQuery)
                        ->orWhere($individualQuery);
                })
                ->count();

            $totalAmountPaid = DB::table('invoices')
                ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
                ->where('payment_status', 1)
                ->where(function($query) use ($corporateQuery, $individualQuery) {
                    $query->where($corporateQuery)
                        ->orWhere($individualQuery);
                })
                ->sum('amount_paid');
            
            $responseData['total_payment'] = round($totalAmountPaid, 2);
            
            // annual returns
            // -------------------------------------------------------------------------
            $responseData['sum_annual_returns'] = DB::table('annual_return_assessments')
                ->leftJoin('corporates', 'corporates.id', '=', 'annual_return_assessments.corporate_id')
                ->where($corporateQuery)
                ->sum('annual_tax_due');
            
            $responseData['sum_annual_returns'] = round($responseData['sum_annual_returns'], 2);

            // annual projections
            // -------------------------------------------------------------------------
            $responseData['sum_annual_projections'] = DB::table('file_projections')
                ->leftJoin('corporates', 'corporates.id', '=', 'file_projections.corporate_id')
                ->where($corporateQuery)
                ->sum('tax_due');

            $responseData['sum_annual_projections'] = round($responseData['sum_annual_projections'], 2);

            // payment channels
            // -------------------------------------------------------------------------
            $responseData['most_used_payment_channels'] = DB::table('payments')
                ->leftJoin('corporates', 'corporates.id', '=', 'payments.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'payments.individual_id')
                ->where(function($query) use ($corporateQuery, $individualQuery) {
                    $query->where($corporateQuery)
                        ->orWhere($individualQuery);
                })
                ->select('channel', DB::raw('ROUND(sum(amount_paid),2) as total'))
                ->groupBy('channel')
                ->orderBy('total', 'desc')
                ->get();

            // recent taxpayers
            // -------------------------------------------------------------------------
            $recentTaxpayersCorporatesQuery = DB::table('corporates')
                ->where($corporateQuery)
                ->select('company_name', 'corporates.id', 'corporates.created_at');

            $responseData['recent_taxpayers'] = DB::table('individuals')
                ->where($individualQuery)
                ->select('individuals.first_name', 'individuals.id', 'individuals.created_at')
                ->union($recentTaxpayersCorporatesQuery)
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get();

            $responseMessage = 'OK.';
            $status = true;
            
        } catch (Throwable $e) {
            // $responseData = null;
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get dashboard data'));

        return response()->json($res);
    }

    /**
    * get data for the dashnoard home of tax office user
    */
    public function taxpayerTypes(Request $request) {
        $responseData = [];
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if($user->hasRole('revenue_super_admin')) {

        } else {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
            
        }

        // validations
        $request->validate([
            'corporate_id' => 'nullable|integer|exists:corporates,id',
        ]);

        $corporateColEquals = $request->validate([
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'id' => 'nullable|integer',
        ]);
        if($request->corporate_id) {
            $corporateColEquals = array_merge($corporateColEquals, [
                'id' => 'nullable|integer',
            ]);
        }

        $individualColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
        ]);

        try {
 
            // filter query
            $corporateQuery = [];
            $individualQuery = [];

            foreach ($corporateColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($individualColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $individualQuery = array_merge($individualQuery, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }

            /* get data
            ------------------------------------ */

            $appIdCorporate = 1;
            $appIdAdmin = 2;
            $appIdIndividual = 3;

            $corporatesCount = DB::table('corporates')->where($corporateQuery)->count();
            $individualsCount = DB::table('individuals')->where($individualQuery)->count();

            $responseData['count_taxpayers'] = $corporatesCount + $individualsCount;

            $regSelfService = Corporate::where('created_by_app_id', $appIdCorporate)->where($corporateQuery)->count() + Individual::where('created_by_app_id', $appIdIndividual)->where($individualQuery)->count();

            $regAdmin = Corporate::where('created_by_app_id', $appIdAdmin)->where($corporateQuery)->count() + Individual::where('created_by_app_id', $appIdAdmin)->where($individualQuery)->count();

            $responseData['taxpayer_types'] = [
                'corporate_taxpayers' => [
                    'count' => $corporatesCount,
                    'title' => 'Corporate Taxpayers'
                ],
                'individual_taxpayers' => [
                    'count' => $individualsCount,
                    'title' => 'Individual Taxpayers'
                ],
                'self_service_portal' => [
                    'count' => $regSelfService,
                    'title' => 'Registered on Self-Service Portal'
                ],
                'admin_portal' => [
                    'count' => $regAdmin,
                    'title' => 'Registered on Admin Portal'
                ],
            ];

            $responseData['most_used_payment_channels'] = DB::table('payments')
                ->leftJoin('corporates', 'corporates.id', '=', 'payments.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'payments.individual_id')
                ->where(function($query) use ($corporateQuery, $individualQuery) {
                    $query->where($corporateQuery)
                        ->orWhere($individualQuery);
                })
                ->select('channel', DB::raw('ROUND(sum(amount_paid),2) as total'))
                ->groupBy('channel')
                ->orderBy('total', 'desc')
                ->get();

            $recentTaxpayersCorporatesQuery = DB::table('corporates')
                ->where($corporateQuery)
                ->select('company_name', 'corporates.id', 'corporates.created_at');

            $responseData['recent_taxpayers'] = DB::table('individuals')
                ->where($individualQuery)
                ->select('individuals.first_name', 'individuals.id', 'individuals.created_at')
                ->union($recentTaxpayersCorporatesQuery)
                ->orderBy('created_at', 'desc')
                ->take(10)
                ->get();

            $responseMessage = 'OK.';
            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get taxpayer types'));

        return response()->json($res);
    }

    /**
     * 
     * get the most active taxpayers
     */
    public function mostActiveTaxpayers(Request $request) {
        $responseData = [];
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if($user->hasRole('revenue_super_admin')) {
            $corporateIds = Corporate::pluck('id')->toArray();
            $individualIds = Individual::pluck('id')->toArray();
        } else {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
            $corporateIds = Corporate::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
            $individualIds = Individual::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
        }

        // validations
        $corporateColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
        ]);

        try {

            // relationship to corporates fields
            $corporateQuery = [];
            foreach ($corporateColEquals as $safeTableCol => $userInput) {

                if($userInput === null) continue;

                $corporateQuery = array_merge($corporateQuery, [
                    [$safeTableCol, '=', $userInput],
                ]);
            }

            // corporate ids
            if(count($corporateQuery) > 0) {
                $corporateIds = Corporate::where($corporateQuery)->pluck('id')->toArray();
            }

             // most active 
             $data = DB::table('users')
                ->leftJoin('corporates', 'corporates.id', '=', 'users.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'users.individual_id')
                ->whereNotNull('users.login_count')
                ->where(function($query) use ($corporateIds, $individualIds) {
                    $query->whereIn('users.corporate_id', $corporateIds)
                          ->orWhereIn('users.individual_id', $individualIds);
                })
                ->select(
                    'corporates.id as corporate_id',
                    'individuals.id as individual_id',
                    'users.login_count as score',
                    'corporates.company_name',
                    'corporates.taxpayer_id',
                    'individuals.first_name',
                    'individuals.taxpayer_id as individual_taxpayer_id'
                )
                ->orderBy('score', 'desc')
                ->take(10)
                ->get();

            $responseData['data'] = [];
            foreach($data as $datum) {
                $responseData['data'][] = [
                    'name' => $datum->company_name ? $datum->company_name : $datum->first_name,
                    'score' => $datum->score,
                    'taxpayer_id' => $datum->taxpayer_id ? $datum->taxpayer_id : $datum->individual_taxpayer_id,
                    'corporate_id' => $datum->corporate_id,
                    'individual_id' => $datum->individual_id,
                ];
            }

            $responseMessage = 'OK.';
            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get payment channels'));

        return response()->json($res);
    }

    /**
     * 
     * get payment channels usage information
     */
    public function paymentChannels(Request $request) {
        $responseData = [];
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for this user, get only information for their organization
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } else {
            if($user->hasRole('revenue_super_admin')) {
                
            } else {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
            }
        }

        // validations
        $request->validate([
            'month' => 'required|date_format:Y-m|before:now',
            'corporate_id' => 'nullable|integer|exists:corporates,id',
        ]);

        $corporateColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
            'id' => 'nullable|integer',
        ]);
        if($request->corporate_id) {
            $corporateColEquals = array_merge($corporateColEquals, [
                'id' => 'nullable|integer',
            ]);
        }
        $individualColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
        ]);

        try {
    
            $corporateQuery = [];
            $individualQuery = [];

            foreach ($corporateColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $corporateQuery = array_merge($corporateQuery, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($individualColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $individualQuery = array_merge($individualQuery, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }

            // date filter
            $monthStart = Carbon::parse($request->month)->startOfMonth()->format('Y-m-d');
            $monthEnd = Carbon::parse($request->month)->endOfMonth()->format('Y-m-d');
            $monthQuery = [
                ['payments.updated_at', '>=', $monthStart],
                ['payments.updated_at', '<=', $monthEnd],
            ];

            // payment channels
            $responseData['payment_channels'] = DB::table('payments')
                ->leftJoin('corporates', 'corporates.id', '=', 'payments.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'payments.individual_id')
                ->where($monthQuery)
                ->where(function($query) use ($corporateQuery, $individualQuery) {
                    $query->where($corporateQuery)
                          ->orWhere($individualQuery);
                })
                ->select(
                    'channel', 
                    DB::raw('ROUND(sum(amount_paid),2) as total'),
                    DB::raw('MONTH(payments.updated_at) as month'))
                ->groupBy('channel')
                ->orderBy('total', 'desc')
                ->get();

            $responseMessage = 'OK.';
            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get payment channels'));

        return response()->json($res);
    }

    /**
    * get data for the dashnoard home of tax office user
    */
    public function taxPaid(Request $request) {

        $responseData = [];
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for this user, get only information for their organization
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } elseif($user->actingForIndividual()) {
            $request->merge([
                'individual_id' => $user->individual_id
            ]);
        } else {
            if($user->hasRole('revenue_super_admin')) {

            } else {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
            }
        }

        // validations
        $request->validate([
            'year' => 'required|digits:4|integer|min:1900|max:'.(date('Y')+1),
            'get_monthly_tax_for' => 'nullable|string',
        ]);

        $commonColEquqls = $request->validate([

        ]);

        $corporateColEquals = $request->validate([
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'id' => 'nullable|integer',
        ]);
        if($request->corporate_id) {
            $corporateColEquals = array_merge($corporateColEquals, [
                'id' => 'nullable|integer',
            ]);
        }

        $individualsColEquqls = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'corporate_id' => 'nullable|integer|exists:corporates,id',
        ]);

        try { 

            // filter by corporate properties
            $corporateQueryFilter = [
                ['invoices.corporate_id', '>', 0],
            ];
            $individualQueryFilter = [
                ['invoices.individual_id', '>', 0],
            ];
            $commonQuery = [];
            $query = [];

            foreach ($corporateColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $corporateQueryFilter = array_merge($corporateQueryFilter, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }
            foreach ($individualsColEquqls as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $individualQueryFilter = array_merge($individualQueryFilter, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }
            foreach ($commonColEquqls as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $commonQuery = array_merge($commonQuery, [
                    ['invoices.' . $safeTableCol, '=', $userInput],
                ]);
            }

            /* get data
            ------------------------------------ */

            if($request->get_monthly_tax_for == 'paye') {
                $query = $corporateQueryFilter;
                $amountCollectedGroupBy = 'corporates.tax_office_id';
            } elseif($request->get_monthly_tax_for == 'direct_assessment') {
                $query = $individualQueryFilter;
                $amountCollectedGroupBy = 'individuals.tax_office_id';
            } else {
                $query = $commonQuery;
                $amountCollectedGroupBy = 'corporates.tax_office_id';
            }

            // Filter by date. Put dates in valid format
            $yearStart = new Carbon('first day of January ' . $request->year);
            $yearEnd = new Carbon('last day of December ' . $request->year);
            
            $invoiceDateQuery = [
                ['invoices.updated_at', '>=', $yearStart],
                ['invoices.updated_at', '<=', $yearEnd],
            ];

            $responseData['amount_collected'] = DB::table('invoices')
                ->leftJoin('payments', 'invoice_id', '=', 'invoices.id')
                ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
                ->where($query)
                ->where($invoiceDateQuery)
                ->where('payment_status', 1)->select(
                DB::raw('ROUND(sum(invoices.amount_paid),2) as total'),
                DB::raw('count(distinct corporates.id) as taxpayers_count'),
                'corporates.tax_office_id',
                'individuals.tax_office_id as individual_tax_office_id',
                'corporates.industry_sector_id'
            )
            ->groupBy($amountCollectedGroupBy)
            ->get();

            // monthly taxes
            $monthlyTax = DB::table('invoices')
            ->leftJoin('payments', 'invoice_id', '=', 'invoices.id')
            ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
            ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
            ->where($query)
            ->where($invoiceDateQuery)
            ->where('payment_status', 1)->select(
                    DB::raw('MONTH(invoices.updated_at) as month'), 
                    DB::raw('ROUND(sum(invoices.amount_paid),2) as total')
                )
                ->groupBy(DB::raw('MONTH(invoices.updated_at)'))
                ->get();

            $months = [
                1,
                2,
                3,
                4,
                5,
                6,
                7,
                8,
                9,
                10,
                11,
                12
            ];

            $monthlyTaxArray = [];

            for ($i = 0; $i < count($months); $i++) {
                $monthNum = $i + 1;
                $monthlyTaxArray[$monthNum] = [
                    'month' => $monthNum,
                    'total' => 0,
                ];
            }

            foreach ($monthlyTax as $value) {                
                $monthlyTaxArray[$value->month] = [
                    'month' => $value->month,
                    'total' => $monthlyTaxArray[$value->month]['total'] + $value->total, // important
                ];
            }

            $responseData['monthly_tax'] = [];
            foreach ($monthlyTaxArray as $val) {
                $responseData['monthly_tax'][] = $val;
            }
            
            $responseData['reassessments_tax'] = DB::table('invoices')
                ->leftJoin('reassessments', 'reassessments.id', '=', 'invoices.reassessment_id')
                ->leftJoin('payments', 'invoice_id', '=', 'invoices.id')
                ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
                ->where($query)
                ->where($invoiceDateQuery)
                ->whereNotNull('invoices.reassessment_id')
                ->where('invoices.payment_status', 1)
                ->select(
                    DB::raw('YEAR(reassessments.created_at) as year_created'), 
                    DB::raw('ROUND(sum(invoices.amount_paid),2) as total')
                )
                ->groupBy(DB::raw('MONTH(reassessments.created_at)'))
                ->get();
            
            $responseMessage = 'OK.';
            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get tax paid'));

        return response()->json($res);
    }

    /**
     * 
     * get revenue streams usage information
     */
    public function revenueStreams(Request $request) {
        $responseData = [];
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if($user->hasRole('revenue_super_admin')) {
            $corporateIds = Corporate::pluck('id')->toArray();
            $individualIds = Individual::pluck('id')->toArray();
        } else {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
            $corporateIds = Corporate::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
            $individualIds = Individual::where('tax_office_id', $user->tax_office_id)->pluck('id')->toArray();
        }

        // validations
        $request->validate([
            'month' => 'nullable|date_format:Y-m|before:now',
        ]);

        $corporateColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
        'id' => 'nullable|integer',
        ]);
        if($request->corporate_id) {
            $corporateColEquals = array_merge($corporateColEquals, [
                'id' => 'nullable|integer',
            ]);
        }

        $individualsColEquqls = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'corporate_id' => 'nullable|integer|exists:corporates,id',
        ]);

        try {

            // filter by corporate properties
            $corporateQueryFilter = [
                ['invoices.corporate_id', '>', 0],
            ];
            $individualQueryFilter = [
                ['invoices.individual_id', '>', 0],
            ];

            foreach ($corporateColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $corporateQueryFilter = array_merge($corporateQueryFilter, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }
            foreach ($individualsColEquqls as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $individualQueryFilter = array_merge($individualQueryFilter, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }

            /* get data
            ------------------------------------ */

            // Filter by date. Put dates in valid format
            $monthQuery = [];
            if($request->month) {
                $monthStart = Carbon::parse($request->month)->startOfMonth()->format('Y-m-d');
                $monthEnd = Carbon::parse($request->month)->endOfMonth()->addDays(1)->format('Y-m-d');
                $monthQuery = [
                    ['invoices.updated_at', '>=', $monthStart],
                    ['invoices.updated_at', '<', $monthEnd],
                ];
            }
            
            // revenue streams

            $payeData = DB::table('invoices')
                ->leftJoin('payments', 'payments.invoice_id', '=', 'invoices.id')
                ->where('invoices.payment_status', 1)
                ->where($monthQuery)
                ->whereIn('invoices.corporate_id', $corporateIds)
                ->whereNotNull('invoices.assessment_id')
                ->select(
                    DB::raw('ROUND(sum(invoices.amount_paid),2) as total'), 
                    DB::raw('count(distinct invoices.id) as invoices_count'))
                ->get();
            
            $directAssessmentData = DB::table('invoices')
                ->leftJoin('payments', 'payments.invoice_id', '=', 'invoices.id')
                ->where('invoices.payment_status', 1)
                ->where($monthQuery)
                ->whereIn('invoices.individual_id', $individualIds)
                ->whereNotNull('invoices.direct_assessment_id')
                ->select(
                    DB::raw('ROUND(sum(invoices.amount_paid),2) as total'), 
                    DB::raw('count(distinct invoices.id) as invoices_count'))
                ->get();
            
            // put values in 2dp
            foreach($payeData as $payeDatum) {
                $payeDatum->total = FormatUtils::numDecimal(floatval($payeDatum->total), 2);
            }

            foreach($directAssessmentData as $payeDatum) {
                $payeDatum->total = FormatUtils::numDecimal(floatval($payeDatum->total), 2);
            }
            
            $responseData = [
                'paye' => $payeData,
                'direct_assessment' => $directAssessmentData,
            ];

            $responseMessage = 'OK.';
            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get revenue streams'));

        return response()->json($res);
    }

    /**
     * 
     * get revenue streams usage information
     */
    public function revenueStreamsYearly(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for this user type, get only information for their organization
        if($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } elseif(!$user->hasRole('revenue_super_admin')) {
           $request->merge([
               'tax_office_id' => $user->tax_office_id,
           ]);
        }
        
        // validations
        $request->validate([
            'year' => 'required|digits:4|integer|min:1900|max:'.(date('Y')+1),
        ]);

        try {

            // Filter by date. Put dates in valid format
            $yearStart = new Carbon('first day of January ' . $request->year);
            $yearEnd = new Carbon('last day of December ' . $request->year);
            $yearQuery = [
                ['invoices.updated_at', '>=', $yearStart],
                ['invoices.updated_at', '<=', $yearEnd],
            ];

            $query = [];
            if($request->tax_office_id) {
                $query[] = ['tax_offices.id', '=', $request->tax_office_id];
            }

            // revenue streams
            $paye = DB::table('invoices')
                ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                ->leftJoin('tax_offices', 'corporates.tax_office_id', '=', 'tax_offices.id')
                ->where($query)
                ->where($yearQuery)
                ->where([['invoices.payment_status', '=', 1], ['corporates.id', '>', 0]])
                ->select(
                    DB::raw('MONTH(invoices.created_at) as month'), 
                    DB::raw('ROUND(sum(invoices.amount_paid),2) as total'))
                ->groupBy(DB::raw('MONTH(invoices.created_at)'))
                ->get();

            $directAssessment = DB::table('invoices')
                ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
                ->leftJoin('tax_offices', 'individuals.tax_office_id', '=', 'tax_offices.id')
                ->where($query)
                ->where($yearQuery)
                ->where([['invoices.payment_status', '=', 1], ['individuals.id', '>', 0]])
                ->select(
                    DB::raw('MONTH(invoices.created_at) as month'), 
                    DB::raw('ROUND(sum(invoices.amount_paid),2) as total'))
                ->groupBy(DB::raw('MONTH(invoices.created_at)'))
                ->get();
            
            $responseData['revenue_streams'] = [
                'paye'              => $paye,
                'directAssessment'  => $directAssessment,
            ];

            $responseMessage = 'OK.';
            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get revenue streams'));

        return response()->json($res);
    }

    /**
     * 
     * get revenue streams usage information
     */
    public function revenueStreamsByTaxOffice(Request $request) {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for this user type, get only information for their organization
        if($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } elseif(!$user->hasRole('revenue_super_admin')) {
           $request->merge([
               'tax_office_id' => $user->tax_office_id,
           ]);
        }
        
        // validations
        $request->validate([
            'month' => 'nullable|date_format:Y-m|before:now',
        ]);

        try {

            $query = [];
            if($request->tax_office_id) {
                $query[] = ['tax_offices.id', '=', $request->tax_office_id];
            }

            // Filter by date. Put dates in valid format
            $monthQuery = [];
            if($request->month) {
                $monthStart = Carbon::parse($request->month)->startOfMonth()->format('Y-m-d');
                $monthEnd = Carbon::parse($request->month)->endOfMonth()->format('Y-m-d');
                $monthQuery = [
                    ['invoices.updated_at', '>=', $monthStart],
                    ['invoices.updated_at', '<=', $monthEnd],
                ];
            }
            
            // revenue streams
            $data = DB::table('invoices')
                ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
                ->leftJoin('tax_offices', function ($join) {
                    $join->on('corporates.tax_office_id', '=', 'tax_offices.id')
                         ->orOn('individuals.tax_office_id', '=', 'tax_offices.id');
                })
                ->where($query)
                ->where($monthQuery)
                ->where([['payment_status', '=', 1]])
                ->select(
                    DB::raw('ROUND(sum(amount_paid),2) as total'), 
                    'tax_offices.id as tax_office_id', 
                    'tax_offices.name')
                ->groupBy('tax_offices.id')
                ->get();
            
            $responseData = [
                'data'              => $data,
            ];

            $responseMessage = 'OK.';
            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get revenue streams'));

        return response()->json($res);
    }

    /**
     * 
     * get payment channels usage information
     */
    public function userAgent(Request $request) {
        $responseData = [];
        $error = null;
        $status = false;
        $responseMessage = '';

        // validations
        $validatedLikesData = $request->validate([
            'device_type' => 'nullable|string|max:255',
            'device_name' => 'nullable|string|max:255',
            'browser' => 'nullable|string|max:255',
            'platform' => 'nullable|string|max:255',
        ]);

        try {

            // relationship to corporates fields
            $filter = [];
            foreach ($validatedLikesData as $safeTableCol => $userInput) {

                if($userInput === null) continue;

                $filter = array_merge($filter, [ 
                    ['user_agents.' . $safeTableCol, 'LIKE', '%' . $userInput . '%'],
                ]);
            }

            // payment channels
            $responseData['data'] = DB::table('user_agents')
                ->select('device_type', 
                    DB::raw('count(distinct id) as count'), 'device_name', 'browser', 
                    'platform', 'is_robot', 'user_id', DB::raw('MONTH(created_at) as month'))
                ->where($filter)
                ->groupBy('device_type')
                ->orderBy('count', 'desc')
                ->take(10)
                ->get();


            $responseMessage = 'OK.';
            $status = true;
            
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get payment channels'));

        return response()->json($res);
    }

    /**
     * get data for the dashnoard home of self service portal user
     */
    public function payeSelfServiceHome(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        if($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        try {
            
            $responseData = [];

            $responseData['assessmentCount'] = Assessment::where('corporate_id', $request->corporate_id)->count();
            
            $responseData['unpaidInvoices'] = Invoice::where([
                'corporate_id' => $request->corporate_id,
                'payment_status' => 0,
            ])->sum('amount_due');
            
            $responseData['penaltyCount'] = Reassessment::where('corporate_id', $request->corporate_id)->count();
            
            $responseData['totalTaxPaid'] = Assessment::where([
                'corporate_id' => $request->corporate_id,
                'payment_status' => 1,
            ])->sum('monthly_tax_due');

            $corporatesBusinessIds = AssetTaxpayer::where('corporate_id', $user->corporate_id)->pluck('id')->toArray();
            $responseData['employeeCount'] = Employee::whereIn('business_id', $corporatesBusinessIds)->count();
            
            $responseData['monthlyTaxes'] = Assessment::where([
                'corporate_id' => $request->corporate_id,
                'payment_status' => 1,
            ])->select('due_date', 'monthly_tax_due')->get();

            $responseData['unpaidInvoices'] = round($responseData['unpaidInvoices'], 2);
            $responseData['totalTaxPaid'] = round($responseData['totalTaxPaid'], 2);
            $responseData['employeeCount'] = $responseData['employeeCount'] ?? 'N/A';
            $responseData['timelines'] = Timeline::where('corporate_id', $request->corporate_id)->latest()->take(10)->get();

            $status = true;
            $responseMessage = 'OK';

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get dashboard home'));

        return response()->json($res);
    }

    

    /**
     * get pendalties for PAYE dashnoard
     */
    public function penalties(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        if($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
            ]);
        }

        $request->validate([
            'corporate_id' => 'required|integer|exists:corporates,id',
        ]);

        try {
            $responseData = Reassessment::where('corporate_id', $request->corporate_id)->get();
            
            $status = true;
            $responseMessage = 'OK';

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get dashboard home'));

        return response()->json($res);
    }

    /**
     * get reminders
     * 
     */
    public function reminders(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        $corporateIds = []; 

        $user = User::find(auth()->id());

        if($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        } else {
            if(!$user->hasRole('revenue_super_admin')) {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id,
                ]);
             }
        }

        $corporateColEquals = $request->validate([
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
        ]);

        $request->validate([
            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
            'corporate_id' => 'nullable|integer|exists:corporates,id',
        ]);

        $colEquals = $request->validate([
        ]);

        $colLike = $request->validate([  
        ]);


        try {

            $corporate = null;

            if($request->corporate_id) {
                $corporate = Corporate::find($request->corporate_id);
            }

            if(!$user->hasRole('revenue_super_admin') && $user->actingForRevenue() && $corporate && $user->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = 'The selected corporate does not belong to your tax office.';
            } else {

                $query = [];
               

                foreach($colEquals as $safeTableCol => $userInput) {

                    if($userInput === null) continue;

                    $query = array_merge($query, [
                        [$safeTableCol, '=', $userInput]
                    ]);
                }

                foreach($colLike as $safeTableCol => $userInput) {

                    if($userInput === null) continue;
                    
                    $query = array_merge($query, [
                        [$safeTableCol, 'LIKE', '%' . $userInput . '%',]
                    ]);
                }

                // Corporate based query
                $corporateQuery = [];

                if ($request->corporate_id) {
                    $corporateQuery = array_merge($corporateQuery, [
                        ['id', '=', $request->corporate_id]
                    ]);
                }

                foreach($corporateColEquals as $safeTableCol => $userInput) {

                    if($userInput === null) continue;

                    $corporateQuery = array_merge($corporateQuery, [
                        [$safeTableCol, '=', $userInput]
                    ]);
                }
                
                if (count($corporateQuery) > 0) {
                    $corporateIds = Corporate::where($corporateQuery)->pluck('id')->toArray();
                } else {
                    $corporateIds = Corporate::pluck('id')->toArray();
                }

                $reminders = [];

                $now = Carbon::now();

                // monthly assessment
                $assessmentDeadlineDateString = date('Y') . '-' .  date('m') . '-23';
                $assessmentDeadline = Carbon::createFromFormat('Y-m-d', $assessmentDeadlineDateString); 
                $assessmentStartDate = new Carbon('first day of this month');
                $assessmentEndDate = new Carbon('last day of this month');
                $assessmentDateQuery = [
                    ['created_at', '>=', $assessmentStartDate],
                    ['created_at', '<=', $assessmentEndDate],
                ];
                $monthlyAssessment = null;
                if($now->greaterThanOrEqualTo($assessmentDeadline)) {
                    
                    $monthlyAssessment = Assessment::whereIn('corporate_id', $corporateIds)->where($assessmentDateQuery)->first();
                    $monthlyAssessmentCount = Assessment::whereIn('corporate_id', $corporateIds)->count();

                    if($monthlyAssessmentCount > 0 && !$monthlyAssessment) {
                        $reminders[] = [
                            'title' => 'Generate PAYE assessment due ' . $assessmentDeadline->diffForHumans(),
                            'date' => $assessmentDeadline->diffForHumans(),
                            'reminder_type' => 'monthly_remittance',
                        ];
                    }
                }

                // annual return
                $annualReturnDeadlineDateString = date('Y') . '-01-28';
                $annualReturnDeadline = Carbon::createFromFormat('Y-m-d', $annualReturnDeadlineDateString); 
                $annualReturnStartDate = new Carbon('first day of January now');
                $annualReturnEndDate = new Carbon('last day of December now');
                $annualReturnDateQuery = [
                    ['created_at', '>=', $annualReturnStartDate],
                    ['created_at', '<=', $annualReturnEndDate],
                ];
                $annualReturn = null;
                if($now->greaterThanOrEqualTo($annualReturnDeadline)) {

                    $annualReturn = AnnualReturn::whereIn('corporate_id', $corporateIds)->where($annualReturnDateQuery)->first();
                    $annualReturnCount = AnnualReturn::whereIn('corporate_id', $corporateIds)->count();

                    if($annualReturnCount > 0 && !$annualReturn) {
                        $reminders[] = [
                            'title' => 'Annual return due since ' . $annualReturnDeadline->diffForHumans(),
                            'date' => $annualReturnDeadline->diffForHumans(),
                            'reminder_type' => 'annual_return',
                        ];
                    }
                }

                // annual projection
                $annualProjectionDeadlineDateString = date('Y') . '-03-28';
                $annualProjectionDeadline = Carbon::createFromFormat('Y-m-d', $annualProjectionDeadlineDateString); 
                $annualProjectionStartDate = new Carbon('first day of March now');
                $annualProjectionEndDate = new Carbon('last day of December now');
                $annualProjectionDateQuery = [
                    ['created_at', '>=', $annualProjectionStartDate],
                    ['created_at', '<=', $annualProjectionEndDate],
                ];
                if($now->greaterThanOrEqualTo($annualProjectionDeadlineDateString)) {

                    $annualProjection = FileProjection::whereIn('corporate_id', $corporateIds)->where($annualProjectionDateQuery)->first();
                    $annualProjectionCount = FileProjection::whereIn('corporate_id', $corporateIds)->count();

                    if($annualProjectionCount > 0 && !$annualProjection) {
                        $reminders[] = [
                            'title' => 'Annual projection due since ' . $annualProjectionDeadline->diffForHumans(),
                            'date' => $annualProjectionDeadline->diffForHumans(),
                            'reminder_type' => 'annual_projection',
                        ];
                    }
                }

                // payments
                $invoices = Invoice::whereIn('corporate_id', $corporateIds)->where([['payment_status', '!=', '1']])->latest()->take(5)->get();
                $invoicesCount = Invoice::whereIn('corporate_id', $corporateIds)->count();
                
                if($invoicesCount && $invoices && $invoices->count() > 0) {
                    foreach($invoices as $invoice) {
                        $reminders[] = [
                            'id' => $invoice->id,
                            'title' => 'Unpaid invoice NO. ' . $invoice->invoice_number,
                            'date' => $invoice->created_at->diffForHumans(),
                            'invoice_number' => $invoice->invoice_number,
                            'reminder_type' => 'pending_payment',
                        ];
                    }
                }

                if (count($reminders) > 0) {
                    $responseMessage = 'Reminders found';
                    $responseData = $reminders;
                } else {
                    $responseMessage = 'No reminders found';
                }

                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Reminders'));

        return response()->json($res);
    }


    /**
     * get reminders for individual taxpayer
     */
    public function remindersIndividual(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if($user->individual) {
            $request->merge([
                'individual_id' => $user->individual->id,
            ]);    
        }

        $request->validate([
            'individual_id' => 'required|integer|exists:individuals,id',

            'per_page' => 'nullable|integer',
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end' => 'nullable|date_format:Y-m-d',
        ]);

        $colEquals = $request->validate([
        ]);

        $colLike = $request->validate([  
        ]);

        try {

            $individual = Individual::find($request->individual_id);

            $query = [];
            

            foreach($colEquals as $safeTableCol => $userInput) {

                if($userInput === null) continue;

                $query = array_merge($query, [
                    [$safeTableCol, '=', $userInput]
                ]);
            }

            foreach($colLike as $safeTableCol => $userInput) {

                if($userInput === null) continue;
                
                $query = array_merge($query, [
                    [$safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }
           
            $reminders = [];
            $now = Carbon::now();

            // annual return
            $directAssessmentStartDate = new Carbon('first day of January now');
            $directAssessmentEndDate = new Carbon('last day of December now');
            $directAssessmentDateQuery = [
                ['d_a_appeals.created_at', '>=', $directAssessmentStartDate],
                ['d_a_appeals.created_at', '<=', $directAssessmentEndDate],
            ];

            $pendingAppealsCount = DB::table('d_a_appeals')
                ->leftJoin('direct_assessments', 'direct_assessments.id', '=', 'd_a_appeals.direct_assessment_id')
                ->where([
                ['d_a_appeals.individual_id', '=', $individual->id],
                ['d_a_appeals.status', '!=', 0], // verdict passed

                ['direct_assessments.payment_status', '!=', 1], // not paid
            ])->where($directAssessmentDateQuery)->count('d_a_appeals.id');
            
            if($pendingAppealsCount > 0) {
                $reminders[] = [
                    'title' => 'You have ' . $pendingAppealsCount . ' appeals waiting for your action.',
                    'date' => null,
                    'reminder_type' => 'direct_assessment_appeals',
                ];
            }

            // payments
            $invoices = Invoice::where([
                ['payment_status', '!=', '1'],
                ['individual_id', '=', $individual->id],
            ])->latest()->take(5)->get();
            
            if($invoices->count() > 0) {
                foreach($invoices as $invoice) {
                    $reminders[] = [
                        'id' => $invoice->id,
                        'title' => 'Unpaid invoice NO. ' . $invoice->invoice_number,
                        'date' => $invoice->created_at->diffForHumans(),
                        'invoice_number' => $invoice->invoice_number,
                        'reminder_type' => 'pending_payment',
                    ];
                }
            }

            if (count($reminders) > 0) {
                $responseMessage = 'Reminders found';
                $responseData = $reminders;
            } else {
                $responseMessage = 'No reminders found';
            }

            $status = true;

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Individual Taxpayers Reminders'));

        return response()->json($res);
    }

    /**
    * get data for the dashnoard home of self service portal user
    */
    public function revenueDaily(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for this user type, get only information for their organization
        if($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } elseif(!$user->hasRole('revenue_super_admin')) {
           $request->merge([
               'tax_office_id' => $user->tax_office_id,
           ]);
        }

        // validations
        $request->validate([
            'start_date' => 'nullable|date_format:Y-m-d|before:now',
            'end_date' => 'nullable|date_format:Y-m-d|before:now',
            'corporate_id' => 'nullable|integer|exists:corporates,id',
        ]);

        $corporateColEquals = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'industry_sector_id' => 'nullable|integer|exists:industry_sectors,id',
            'id' => 'nullable|integer',
        ]);
        if($request->corporate_id) {
            $corporateColEquals = array_merge($corporateColEquals, [
                'id' => 'nullable|integer',
            ]);
        }

        $individualsColEquqls = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'individual_id' => 'nullable|integer|exists:individuals,id',
        ]);
        
        try {
            // query filters
            $corporateQueryFilter = [];
            $individualQueryFilter = [];
            $query = [];
            if($request->tax_office_id) {
                $query[] = ['tax_offices.id', '=', $request->tax_office_id];
            }

            foreach ($corporateColEquals as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $corporateQueryFilter = array_merge($corporateQueryFilter, [
                    ['corporates.' . $safeTableCol, '=', $userInput],
                ]);
            }
            foreach ($individualsColEquqls as $safeTableCol => $userInput) {
                if($userInput === null) continue;
                $individualQueryFilter = array_merge($individualQueryFilter, [
                    ['individuals.' . $safeTableCol, '=', $userInput],
                ]);
            }

            // date filter
            $dateQuery = [];
            if($request->start_date && $request->end_date) {
                $dateStart = Carbon::parse($request->start_date)->startOfDay()->format('Y-m-d H:m:s');
                $dateEnd = Carbon::parse($request->end_date)->endOfDay()->format('Y-m-d H:m:s');
                $dateQuery = [
                    ['invoices.updated_at', '>=', $dateStart],
                    ['invoices.updated_at', '<=', $dateEnd],
                ];
            }

            if($request->get_monthly_tax_for == 'paye') {
                $query = $corporateQueryFilter;
                $amountCollectedGroupBy = 'industry_sectors.id';
            } elseif($request->get_monthly_tax_for == 'direct_assessment') {
                $query = $individualQueryFilter;
                $amountCollectedGroupBy = 'individuals.tax_office_id';
            } else {
                $amountCollectedGroupBy = 'tax_offices.id';
            }

            // get data
            $responseData = DB::table('invoices')
                    ->leftJoin('payments', 'payments.invoice_id', '=', 'invoices.id')
                    ->leftJoin('corporates', 'corporates.id', '=', 'invoices.corporate_id')
                    ->leftJoin('individuals', 'individuals.id', '=', 'invoices.individual_id')
                    ->leftJoin('tax_offices', function ($join) {
                        $join->on('corporates.tax_office_id', '=', 'tax_offices.id')
                             ->orOn('individuals.tax_office_id', '=', 'tax_offices.id');
                    })
                    ->leftJoin('industry_sectors', 'industry_sectors.id', '=', 'corporates.industry_sector_id')
                    ->where($query)
                    ->where($dateQuery)
                    ->where('invoices.payment_status', 1)
                    ->select(
                        DB::raw('sum(invoices.amount_due) as amount'), 
                        'tax_offices.name as tax_office_name', 
                        'industry_sectors.name as industry_sector_name')
                    ->groupBy($amountCollectedGroupBy)
                    ->get();
            
            $status = true;
            $responseMessage = 'Query OK.';

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Invoices'));

        return response()->json($res);
    }
    
    /**
     * To retrieve the data on year bases of individual tax paid for settled records
     * @param Request $request
     */
    public function yearlyTaxPaid(Request $request) {
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        try{
            
            // get data
            $responseData = DB::table('direct_assessments')
                    ->leftJoin('invoices', 'invoices.individual_id', '=', 'direct_assessments.individual_id')
                    ->where('invoices.individual_id', $user->individual_id)
                    ->where('invoices.payment_status', 1)
                    ->whereColumn('direct_assessments.id', 'invoices.direct_assessment_id')
                    ->select(
                            DB::raw('YEAR(direct_assessments.due_date) as year'),
                            'invoices.amount_paid as amount'
                            )
                    
                    ->get();
            $status = true;
            $responseMessage = 'Query OK.';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }
        
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Dashboard Yearly Taxpaid'));

        return response()->json($res);
    }

    /**
     * get data forr individual taxpayer dashboard
     */
    public function individualDashboard(Request $request) {
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        $individual = $user->individual;
        
        try {
            
            $responseData = [];

            $responseData['assessmentCount'] = DirectAssessment::where([
                ['status', '!=', '1'],
                ['individual_id', '=', $individual->id],
            ])->count();
            
            $responseData['unpaidInvoices'] = Invoice::where([
                'individual_id' => $individual->id,
                'payment_status' => 0,
            ])->sum('amount_due');

            $responseData['paidInvoices'] = Invoice::where([
                'individual_id' => $individual->id,
                'payment_status' => 1,
            ])->sum('amount_due');
                   
            $responseData['totalTaxPaid'] = DirectAssessment::where([
                'individual_id' => $individual->id,
                'payment_status' => 1,
            ])->sum('amount_due');

            $responseData['unpaidInvoices'] = round($responseData['unpaidInvoices'], 2);
            $responseData['paidInvoices'] = round($responseData['paidInvoices'], 2);
            $responseData['totalTaxPaid'] = round($responseData['totalTaxPaid'], 2);
            $responseData['timelines'] = Timeline::where('user_id', $user->id)->latest()->take(10)->get();

            $status = true;
            $responseMessage = 'OK';

        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $responseData = null;
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get individual dashboard data'));

        return response()->json($res);
    }
}

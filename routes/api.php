<?php

use App\Http\Controllers\MDAAssessmentController;
use App\Http\Controllers\MDAsMasterDataController;
use App\Http\Controllers\PaymentController;
use App\Models\Individual;
use App\Models\Test;
use App\Services\AppHttpUtils;
use App\Services\AssessmentUtils;
use App\Services\AuthUitls;
use App\Services\JTBService;
use App\Services\LogUtils;
use App\Services\SmsUtils;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::get('/test_test', function () {
    return "This should work";
});
Route::get('payment_form', "PaymentController@simulatePaymentData");
Route::post('/send-sms', function (Request $request) {

    $sendSMS = SmsUtils::dispatch([
        'mobile_number' => '08039162139',
        'template_name' => 'login_otp_notification',
        'message_body_substitues' =>  [
            'otp' => '1234567890',
            'url' => 'https://www.example.com',
        ],
    ]);
    // $sendSMS = SmsUtils::sendSms( '08039162139',
    // 'login_otp_notification',
    // [
    //     'otp' => '1234567890',
    //     'url' => 'https://www.example.com',
    // ]);

    return [
        'status' => true,
        'message' => 'Dispatched',
        'data' => $sendSMS,
    ];

    // return $sendSMS;
});

Route::post('/jtb-individualtinvalidation', function (Request $request) {
    // This method will be enabled later
    // return JTBService::individualTINVerification($request->tin);
    $res = AppHttpUtils::responseStructure("", true, null);
        write_log(LogUtils::getLogData($request, null ? null : $res, 'MDAAssessmentController@forwardObjection'));
        return $res;
});

Route::post('/jtb-nonindividualtinvalidation', function (Request $request) {
    // This method will be enabled later
    // return JTBService::nonindividualTINVerification($request->tin);
    $res = AppHttpUtils::responseStructure("", true, null);
    write_log(LogUtils::getLogData($request, null ? null : $res, 'MDAAssessmentController@forwardObjection'));
    return $res;
});

############################################
Route::post('/jtb-individualGeneration', "JTBTINGenerationController@generateIndividualTIN");

Route::post('/jtb-non-individualGeneration', "JTBTINGenerationController@generateNonIndividualTIN");

Route::post('/jtb-update-individual-bio-data', "JTBTINGenerationController@updateIndividualBioData");
##########################################################

Route::get('d', 'BuildingDepenciesController@insertBuildingDependencies');

Route::group(['middleware' => 'auth:api'], function () {
    if (App::environment('local')) {
        Route::group(['middleware' => ['role:revenue_super_admin']], function () {
            // manual test payment event
            Route::get('hmac-secret', function (Request $request) {
                $request->validate([
                    'revenue_head' => 'required|integer',
                    'InvoiceNumber' => 'required|string',
                    'PaymentRef' => 'required|string',
                    'AmountPaid' => 'required|numeric',
                    'RequestReference' => 'required|string',
                ]);

                $mac = AuthUitls::descyptCbsHmacSecret(
                    $request->InvoiceNumber,
                    $request->PaymentRef,
                    $request->AmountPaid,
                    $request->RequestReference
                );

                return [
                    'mac' => $mac,

                ];
            });

            // manual test SMS
            Route::post('sms/test', function (Request $request) {
                // $result = ManualTestUtils::sentTestSms($request->mobile_number);
                // return response()->json([
                //     'result' => $result,
                // ]);
            })->middleware('auth:api');
        });
    }
});

/*
|--------------------------------------------------------------------------
| START Auth-Required routes
|--------------------------------------------------------------------------
*/
Route::group([
    'middleware' => 'auth:api'
], function () {
    Route::group(['middleware' => ['role:revenue_super_admin']], function () {
        Route::delete('users/delete/{id}', 'UserController@deleteRevenueManager');
        Route::post('tasks/execute', 'ScheduledTaskController@execute');
        Route::post('tasks/list', 'ScheduledTaskController@index');
        Route::get('tasks/{id}', 'ScheduledTaskController@show');

        Route::post('make-client', 'MachineAuthController@makeClient');
        Route::get('setup', 'ConfigController@setUp');
        Route::get('land-use-charge-master-data', 'ConfigController@createLandUseChargeAssessmentDependencies');
        Route::get('other-setup', 'ConfigController@setupForOtherMasterData');
        Route::get('taxpayer-role-setup', 'ConfigController@createTaxpayerRoles');
        Route::get('lgas-setup', 'LGATownWardController@store');
        Route::get('setup-postal-codes', 'ConfigController@setUpPostalCodes');
        Route::get('setup-business-premises-master-data', 'ConfigController@createBusinessPremiseData');
        Route::get('setup-business-premises', 'ConfigController@createBusinessTownType');
        Route::get('setup-sectors', 'IndustrySectorController@storeIndusrySectorData');
        Route::post('config/create-email-template', 'DefaultEmailController@makeEmailTemplates');
        Route::get('create-roles', 'ConfigController@createRoles');
        Route::prefix('mda_setup')->group(function () {
            Route::get('/', [MDAsMasterDataController::class, 'mdaSetp']);
            Route::post('/create_an_mda', [MDAsMasterDataController::class, 'createAnMDA']);
            Route::post('/create_mda_revenue_head', [MDAsMasterDataController::class, 'createAnMDARevenueHead']);
            Route::post('/create_mda_revenue_subhead', [MDAsMasterDataController::class, 'createAnMDARevenueSubhead']);
            Route::post('/create_mda_revenue_subhead_item', [MDAsMasterDataController::class, 'createAnMDARevenueSubheadAndItems']);
            Route::post('/map_or_create_mda_item', [MDAsMasterDataController::class, 'createAndMapNewMDAAndRevenueItem']);

            Route::post('/map_mda_and_item', [MDAsMasterDataController::class, 'mapMDAAndRevenueItem']);
            Route::post('/activate_or_deactivate_item', [MDAsMasterDataController::class, 'activateOrDeactiveAnItem']);

            Route::post('/update_an_item', [MDAsMasterDataController::class, 'updateAnItem']);
        });
    });

    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor']], function () {
        Route::post('inactive-individual', 'AssetController@getDeactivatedTaxpayer');
    });

    // START:revenue_super_admin
    Route::post('sector', 'BusinessLocationController@storeBusinessLocation');
    // END:revenue_super_admin

    // START: MDA Reports
    Route::group(['middleware' => ['role:revenue_manager.revenue_super_admin.executive_director.executive_chairman']], function () {
        Route::prefix('mda-report')->group(function () {
            Route::get('/', 'MDAReportsController@index');
            Route::get('/mda-list', 'MDAReportsController@getMdaList');
            Route::get('/payment-status-list', 'MDAReportsController@getPaymentStatusList');
            Route::post('/by-mda', 'MDAReportsController@reportByMDA');
            Route::post('/by-mda/detail/{id}', 'MDAReportsController@showSingleMda');

            Route::post('/by-assessment-collection',  'MDAReportsController@reportByAssessmentCollection');
            Route::post('/by-assessment-collection/detail/{id}',  'MDAReportsController@showSingleCollection');

            Route::post('/by-mda-assessment', 'MDAReportsController@reportByMdaAssessment');
            Route::post('/by-mda-assessment/head/detail/{id}', 'MDAReportsController@showSingleMdaAssessment');
            Route::post('/by-mda-assessment/subhead/detail/{mda_id}/{mda_head_id}', 'MDAReportsController@showSingleMdaAssessmentSubhead');
            Route::post('/by-mda-assessment/item/detail/{mda_id}/{mda_head_id}/{mda_subhead_id}', 'MDAReportsController@showSingleMdaAssessmentSubheadItems');
            Route::post('/by-mda-assessment/transactions/{mda_id}/{mda_head_id}/{mda_subhead_id}/{item_id}', 'MDAReportsController@showSingleMdaAssessmentSubheadTransactions');
        });
    });
    // END: MDA Reports


    // START:revenue_manager
    Route::group(['middleware' => ['role:revenue_manager']], function () {
        Route::post('direct-assessment-appeals/verdict', 'DAAppealController@passVerdict');
        Route::post('direct-assessments/create', 'DirectAssessmentController@adminCreateAssessment');

        Route::post('tax-certificates-create', 'TaxCertificateController@store');
        Route::post('annual-return-assessments-approve', 'AnnualReturnController@approve');
        Route::post('reassessment-appeals-approve', 'ReassessmentAppealController@approve');

        // Announcement
        Route::post('announcements', 'AnnouncementController@store');
        Route::post('announcements/update', 'AnnouncementController@update');

        Route::post('direct-assessments/approval', 'DirectAssessmentController@approvalHandler');

        Route::post('direct-assessment-boj', 'DirectAssessmentController@createBojAssessment');
        Route::post('reassessment-invite', 'ReassessmentAppealController@invite');
        Route::post('direct-assessment-invite', 'DAAppealController@invite');
    });
    // END revenue_manager

    // START revenue_editor
    Route::group(['middleware' => ['role:revenue_editor.corporate_editor']], function () {
        Route::post('corporates/import', 'CorporateController@import');

        Route::post('individuals/create', 'IndividualController@create');
        Route::post('individuals/import', 'IndividualController@importIndividualTaxpayers');
    });
    // END revenue_editor

    // START corporate_manager.corporate_editor.corporate_viewer
    Route::group(['middleware' => ['role:corporate_manager.corporate_editor.corporate_viewer']], function () {
        Route::post('dashboard', 'DashboardController@payeSelfServiceHome');
    });
    // END corporate_manager.corporate_editor.corporate_viewer

    // START individual_user
    Route::group(['middleware' => ['role:individual_user']], function () {
        Route::post('dashboard-individual', 'DashboardController@individualDashboard');
        Route::post('reminders/individual', 'DashboardController@remindersIndividual');
    });
    // END individual_user

    // START revenue_super_admin.revenue_manager.revenue_editor.individual_user
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.individual_user']], function () {
        Route::post('direct-assessments-list', 'DirectAssessmentController@index');
        Route::get('direct-assessments/{id}', 'DirectAssessmentController@show');
        Route::get('direct-assessments-types', 'DirectAssessmentController@assessmentTypes');

        Route::post('direct-assessment-appeals/list', 'DAAppealController@index');
        Route::get('direct-assessment-appeals/{id}/show', 'DAAppealController@show');

        Route::post('invoices-list/individuals', 'InvoiceController@getIndividualTaxpayerInvoices');
        Route::post('declearation-lists', 'IndividualAssessmentDeclarationController@index');
        Route::post('individuals-list', 'IndividualController@index');
        // Route::post('individuals-list', 'IndividualAssessmentDeclarationController@index');
        Route::get('individuals/{id}/show', 'IndividualController@show');
        Route::post('individual/paye-amount', 'IndividualController@payeTaxAmount');

        Route::post('direct-assessment-schedules/list', 'DAScheduleController@index');
        Route::get('direct-assessment-schedules/{id}', 'DAScheduleController@show');

        Route::post('transactions-list/individual', 'PaymentController@transactionsIndividuals');
    });
    // END revenue_super_admin.revenue_manager.revenue_editor.individual_user

    // START revenue_editor.individual_user
    Route::group(['middleware' => ['role:revenue_editor.revenue_manager.individual_user']], function () {
        Route::post('direct-assessments', 'DirectAssessmentController@store');
        Route::post('direct-assessment-update', 'DirectAssessmentController@update');
        Route::post('direct-assessment-appeals', 'DAAppealController@store');
        Route::post('create-declaration', 'IndividualAssessmentDeclarationController@store');
        Route::post('get-declaration-data', 'IndividualAssessmentDeclarationController@index');
        Route::post('individuals-update', 'IndividualController@update');
    });
    // END revenue_editor.individual_user

    // START ALL_ROLES
    Route::post('users/update', 'UserController@update');
    Route::get('editors-check', 'CorporateController@editors');

    Route::post('taxes-paid', 'DashboardController@taxPaid');
    Route::post('reminders', 'DashboardController@reminders');
    Route::post('invoices-paid-unpaid', 'InvoiceController@paidUnpaidInvoices');

    Route::post('paye-payments', 'InvoiceController@payePayments');
    Route::post('penalties', 'DashboardController@penalties');
    // END ALL_ROLES

    // START revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman']], function () {
        Route::post('tax-certificates', 'TaxCertificateController@index');
        Route::get('tax-certificates/{id}', 'TaxCertificateController@show');

        // dashboard - tax office admins portal
        Route::post('dashboard-admin', 'DashboardController@taxOfficeHome');
        Route::post('taxpayer-types', 'DashboardController@taxpayerTypes');
        Route::post('payment-channels', 'DashboardController@paymentChannels');

        Route::post('revenue-streams', 'DashboardController@revenueStreams');
        Route::post('revenue-streams-yearly', 'DashboardController@revenueStreamsYearly');
        Route::post('revenue-streams-tax-office', 'DashboardController@revenueStreamsByTaxOffice');

        Route::post('user-agent', 'DashboardController@userAgent');
        Route::post('revenue-daily', 'DashboardController@revenueDaily');
        Route::post('active-taxpayers', 'DashboardController@mostActiveTaxpayers');

        Route::get('recent-corporates', 'CorporateController@getRecentCorporates');

        Route::post('corporates-list', 'CorporateController@index');
        Route::post('corporates-business-list', 'CorporateController@businessList');
        Route::post('child-corporates', 'CorporateController@childCorporates');

        Route::post('reminder', 'ReminderController@index');
        Route::get('reminder/{id}', 'ReminderController@show');
        Route::post('reminder/resend-reminder-email/{reminder_id}', 'ReminderController@resendReminderEmail');

        Route::post('transactions/wht-list', 'PaymentController@WHTTransactionHistoryList');
        Route::post('transactions/list', 'PaymentController@transactionHistoryList');
        Route::post('individuals/paye-payments', 'PaymentController@individualPayePayments');
        Route::post('direct-assessments/list', 'DirectAssessmentController@list');
    });
    // END revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer

    // Get the information of the logged in user in the Admin portal
    Route::get('/get_user_information', "UserController@userInformationForSelfportalUse");

    // START revenue_super_admin.revenue_manager.revenue_editor.corporate_manager.corporate_editor.individual_user
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.executive_chairman.revenue_editor.corporate_manager.corporate_editor.individual_user']], function () {
        Route::post('todos', 'TodoController@store');
        Route::post('todos-list', 'TodoController@index');
        Route::get('todos/{id}', 'TodoController@show');
        Route::post('todos/update', 'TodoController@update');
        Route::post('todos/delete', 'TodoController@delete');
    });
    // END revenue_super_admin.revenue_manager.revenue_editor.corporate_manager.corporate_editor.individual_user

    // START revenue_super_admin.revenue_manager.corporate_manager
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.corporate_manager.executive_chairman']], function () {
        Route::post('timelines', 'TimelineController@index');
        Route::get('timelines/{id}', 'TimelineController@show');
        Route::post('users', 'UserController@store');
    });
    // END revenue_super_admin.revenue_manager.corporate_manager

    // START revenue_manager.corporate_manager
    Route::group(['middleware' => ['role:revenue_manager.corporate_manager']], function () {
        Route::delete('users/{id}', 'UserController@deleteUser');
        Route::post('projections/approve', 'FileProjectionDataController@approve');
    });
    // END revenue_manager.corporate_manager

    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.corporate_manager.corporate_editor.corporate_viewer.individual_user']], function () {
        Route::prefix('wht')->group(function () {
            Route::post('uploads', 'WHTController@whtBulkUpload');
            Route::post('assessments/add', 'WHTController@store');

            Route::post('assessment_records_for_approval', 'WHTController@getAssessmentRecordsForApproval');

            Route::post('assessment-update', 'WHTController@assessmentUpdateList');
            Route::get('dependencies', 'WHTController@getWHTDependencies');
            Route::post('assessments/list', 'WHTController@assessmentsList');
            Route::get('assessments/{id}', 'WHTController@assessmentDetails');
            Route::get('test/{id}', 'InvoiceController@test');
            Route::post('collector-contributor-businesses', 'WHTController@getCollectorOrContributorBusiness');

            //WHT Assessment Appeals
            Route::post('assessment-appeals/add', 'WHTAppealController@storeAssessmentAppeal');
            Route::post('assessment-appeals/list', 'WHTAppealController@assessmentAppealsList');
            Route::get('assessment-appeals/{id}', 'WHTAppealController@assessmentAppealDetails');
            Route::post('assessment-appeals/approve', 'WHTAppealController@approve');
            Route::post('invite-for-meeting', 'WHTAppealController@invite');
        });
    });

    //END WHT Revenue Stream
    // Start Capital Gain revenue stream

    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.corporate_manager.corporate_editor.corporate_viewer.individual_user']], function () {
        Route::prefix('capital-gain')->group(function () {
            Route::post('generate_assessment', 'CapitalGainAssessmentController@generateCapitalGainAssessment');
            Route::post('get_assessment/lists', 'CapitalGainAssessmentController@getCapitalGainAssessmentLists');
            Route::get('get_assessment/{id}', 'CapitalGainAssessmentController@getCapitalGainAssessmentRecord');
            Route::post('forward-objection', 'CapitalGainAssessmentController@forwardObjection');
            Route::post('meeting-invite', 'CapitalGainAssessmentController@inviteForMeeting');
            Route::post('approve-objection', 'CapitalGainAssessmentController@approveObjection');
            Route::post('appeals-lists', 'CapitalGainAssessmentController@assessmentAppealsList');
            Route::get('dependencies', 'CapitalGainAssessmentController@getCapitalGainDependencies');
            Route::get('assessment-appeals/{id}', 'CapitalGainAssessmentController@capitalGainassessmentAppealDetail');
        });
    });
    // Start Stamp duty revenue stream

    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.corporate_manager.corporate_editor.corporate_viewer.individual_user']], function () {
        Route::prefix('stamp-duty')->group(function () {
            Route::get('get_dependencies', 'StampdutyAssessmentController@getStamdutyDependencies');
            Route::post('generate_assessment', 'StampdutyAssessmentController@generateAssessment');
            Route::post('get_assessment/lists', 'StampdutyAssessmentController@getStampdutyAssessmentlist');
            Route::post('get_taxpayer_for_admin_portal', 'StampdutyAssessmentController@getTaxpayerDetailsForAdminPortal');
            Route::get('get_assessment_details/{id}', 'StampdutyAssessmentController@getAssessmentRecords');

            Route::post('assessment_records_for_approval', 'StampdutyAssessmentController@getAssessmentRecordsForObjectionApproval');
            //StampDuty Assessment Appeals
            Route::post('assessment-appeals/add', 'StampdutyAssessmentAppealController@forwardObjection');
            Route::post('assessment-appeals/list', 'StampdutyAssessmentAppealController@assessmentAppealsList');
            Route::get('assessment-appeals/{id}', 'StampdutyAssessmentAppealController@assessmentAppealDetails');

            Route::post('assessment-appeals/approve', 'StampdutyAssessmentAppealController@approve');
            Route::post('invite-for-meeting', 'StampdutyAssessmentAppealController@invite');
        });
    });

    // Start Land Use Charge Assessment generation process
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.corporate_manager.corporate_editor.corporate_viewer.individual_user']], function () {
        Route::prefix('land-use-charge')->group(function () {
            Route::post('assessment_types', 'LandUseChargeDependencyDataController@getLandUseChargeAssessmentTypes');
            Route::post('land-owners', 'LandUseChargeDependencyDataController@getAllLandWithOwnerTaxpayerType');
            Route::post('generate-assessment', 'LandUseChargeAssessmentController@generateLandUseChargeAssessment');
            Route::post('calculate_assessment_for_cofo', 'LandUseChargeAssessmentController@calculateAssessmentForCOfO');
            Route::post('assessment-lists', 'LandUseChargeAssessmentController@getLandUseChargeAssessmentlist');
            Route::get('assessment-detail/{id}', 'LandUseChargeAssessmentController@getAssessmentRecords');
            Route::post('forward-objection', 'LandUseChargeAssessmentController@forwardObjection');
            Route::post('meeting-invite', 'LandUseChargeAssessmentController@inviteForMeeting');
            Route::post('appeals-lists', 'LandUseChargeAssessmentController@assessmentAppealsList');
            Route::get('appeals-details/{id}', 'LandUseChargeAssessmentController@assessmentAppealDetails');
            Route::post('assessment_records_for_approval', 'LandUseChargeAssessmentController@getAssessmentRecordsForObjectionApproval');
            Route::post('approve-objection', 'LandUseChargeAssessmentController@approve');
        });
    });

    // Start Business  Premises Assessment generation process
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.corporate_manager.corporate_editor.corporate_viewer.individual_user']], function () {
        Route::prefix('business_premises')->group(function () {
            Route::post('assessment_types', 'BusinessPremiseDependencyController@getBusinessPremisesAssessmentTypes');
            Route::post('eligible_businesses', 'BusinessPremiseDependencyController@getEligibleBusiessesToBeAssessed');
            Route::post('eligible_businesses_for_multiple_assessments', 'BusinessPremiseAssessmentController@getBusinessesForBulkAssessmentGeneration');
            Route::post('generate-assessment', 'BusinessPremiseAssessmentController@generateBusinessSinglePremiseAssessment');
            Route::post('generate-bulk-assessment', 'BusinessPremiseAssessmentController@generateBusinessPremiseBulkAssessment');
            Route::post('assessment-lists', 'BusinessPremiseAssessmentController@getBusinessPremiseAssessmentLists');
            Route::get('assessment-detail/{id}', 'BusinessPremiseAssessmentController@getBusinessPremiseAssessmentRecords');
        });
    });

    // Start TCC Application process
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.individual_user']], function () {
        Route::prefix('tcc')->group(function () {
            Route::post('check_TCC_eligibility_and_return_the_data', 'TCCApplicationController@checkForEligibility');
            Route::post('get_income_details', 'TCCApplicationController@getIncomeDetails');
            Route::post('apply', 'TCCApplicationController@applyForTCC');
            Route::post('application_status_update', 'TCCApplicationController@applicationStatusUpdate')->middleware('role:executive_chairman.executive_director.revenue_manager.revenue_editor');

            Route::group(['prefix' => 'applications'], function () {
                Route::post('/approved_or_declined_applications', 'TCCApplicationController@approvedOrDeclinedApplicationLists');
                Route::post('/download-certificate', 'TCCApplicationController@downloadCertificate')->middleware('role:revenue_editor.individual_user');
                Route::get('/{id}', 'TCCApplicationController@applicationDetails');

                Route::post('/email-certificate', 'TCCApplicationController@emailCertificate')->middleware('role:revenue_editor');
            });

            Route::group(['prefix' => 'tax_records', 'middleware' => 'role:revenue_super_admin.executive_chairman.executive_director.revenue_manager.revenue_editor'], function () {
                Route::post('/', 'TCCApplicationTaxRecordController@taxRecords');
                Route::post('/save', 'TCCApplicationTaxRecordController@saveTaxRecords')->middleware('role:revenue_editor');
                Route::get('/{id}', 'TCCApplicationTaxRecordController@taxRecordDetails');
            });
            Route::post('/applications/{application_stage?}', 'TCCApplicationController@applicationLists');
        });
    });


    // Start MDAs Application process
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.individual_user.corporate_manager.corporate_editor.corporate_viewer']], function () {
        Route::prefix('mda')->group(function () {

            Route::post('all', [MDAsMasterDataController::class, 'getMDAs']);
            Route::post('submda/all', [MDAsMasterDataController::class, 'getAllSubMDAs']);
            Route::post('supervisory/all', [MDAsMasterDataController::class, 'getSupervisoryMda']);

            Route::get('{id}', [MDAsMasterDataController::class, 'getAnMDA']);

            Route::post('/get_related_items_mda', [MDAsMasterDataController::class, 'getAllRevenueSubheadItemByMDAId']);

            Route::post('ojection_lists', [MDAAssessmentController::class, 'getAssessmentAppealLists']);

            Route::get('/ojection/details/{id}', [MDAAssessmentController::class, 'assessmentAppealDetails']);

            Route::post('/invite-for-meeting', [MDAAssessmentController::class, 'inviteForMeeting'])->middleware('role:revenue_manager');

            Route::post('/approve_objection', [MDAAssessmentController::class, 'approve'])->middleware('role:revenue_manager');
            Route::post('/assessment_records_for_objection_approval', [MDAAssessmentController::class, 'getAssessmentRecordsForObjectionApproval'])->middleware('role:revenue_manager');

            Route::post('/get_revenue_head', [MDAsMasterDataController::class, 'getAllRevenueHeads']);

            Route::post('/assessment/all', [MDAAssessmentController::class, 'getMDAsAssessments']);

            Route::get('/assessment/details/{id}', [MDAAssessmentController::class, 'getMDAsAssessmentDetails']);

            Route::post('/generate_assessment', [MDAAssessmentController::class, 'generateAssessment']);

            Route::post('/get_revenue_subhead', [MDAsMasterDataController::class, 'getAllRevenueSubheads']);

            Route::post('/get_revenue_subhead_item', [MDAsMasterDataController::class, 'getAllRevenueSubheadItems']);

            Route::post('corporate_individual_businesses', [MDAsMasterDataController::class, 'getBusinessesForMDAsAssessment']);

            Route::get('/frequency/computation', [MDAsMasterDataController::class, 'getMDAsOtherMasterData']);

            Route::get('/get_revenue_head/{id}', [MDAsMasterDataController::class, 'getASingleRevenueHead']);

            Route::get('/get_revenue_subhead/{id}', [MDAsMasterDataController::class, 'getASingleRevenueSubhead']);

            Route::get('/get_revenue_subhead_item/{id}', [MDAsMasterDataController::class, 'getSingleRevenueSubheadItem']);
        });
    });

    // MDA Objection Forwarding

    Route::post('mda/forward-objection', [MDAAssessmentController::class, 'forwardObjection'])->middleware('role:revenue_editor.corporate_manager.corporate_editor.individual_user');

    // START revenue_manager.revenue_editor.corporate_manager.individual_user
    Route::group(['middleware' => ['role:revenue_manager.revenue_editor.corporate_manager.corporate_editor.individual_user']], function () {
        Route::post('assessments', 'AssessmentController@store');
        // Route::post('invoices', 'InvoiceController@store');
        Route::post('invoices', 'InvoiceController@generateInvoice');
        Route::post('annual-return-assessments', 'AnnualReturnController@store');
    });
    // END revenue_manager.revenue_editor.corporate_manager.individual_user

    // START revenue_super_admin.revenue_manager.revenue_editor.corporate_manager.corporate_editor.corporate_viewer.individual_user
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.corporate_manager.corporate_editor.corporate_viewer.individual_user']], function () {

        Route::get('business/dependencies', 'BusinessController@dependencies');
        Route::get('businesses/{business}', 'BusinessController@show');
        Route::post('businesses/index', 'BusinessController@index');
        Route::post('business/taxpayers', 'BusinessController@linkedTaxpayers');

        Route::post('corporates/businesses', 'BusinessController@corporateBusinesses');
        Route::post('corporates/businesses-search', 'BusinessController@searchBusinessOnSelfServicePortal');

        Route::get('land/dependencies', 'LandController@dependencies');
        Route::get('lands/{land}', 'LandController@show');
        Route::post('lands/index', 'LandController@index');
        Route::post('land/taxpayers', 'LandController@linkedTaxpayers');

        Route::get('taxpayer/types', 'AssetController@taxpayerTypes');
        Route::get('asset/types', 'AssetController@assetTypes');
        Route::post('asset/taxpayer_roles_for_self_portal', 'AssetController@getTaxpayerRolesSpecificToassetAndTaxpayer');

        Route::post('asset-taxpayer/relations', 'AssetController@assetTaxpayerRelations');
        Route::post('assets/index', 'AssetController@index');

        Route::post('asset/shares', 'AssetController@assetShares');
        Route::post('asset/individual-assets', 'AssetController@getAllIndividualsThatAreLinkedToAssest');
        Route::post('asset/individual-assets-details', 'AssetController@getDetailsOfIndividualsThatAreLinkedToAssets');
    });

    // END revenue_super_admin.revenue_manager.revenue_editor.corporate_manager.corporate_editor.corporate_viewer.individual_user

    //Start Building Assets CRUD Oporation

    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.corporate_manager.corporate_editor.corporate_viewer.individual_user']], function () {
        Route::get('building/dependencies', 'BuildingDepenciesController@insertBuildingDependencies');
        Route::post('buildings', 'BuildingController@index');
        Route::get('building/{id}', 'BuildingController@show');
        Route::post('building/store', 'BuildingController@store');
        Route::post('buildings/linked', 'BuildingController@getAllLinkedBuildingsByCorporateOrIndividual');
        Route::post('building/taxpayers', 'BuildingController@linkedTaxpayers');
        Route::post('buildings/link-to-corporate', 'BuildingController@linkAssetToCorporate');
        Route::post('buildings/update', 'BuildingController@update');
        Route::delete('buildings/{building_id}/delete', 'BuildingController@destroy');
        Route::get('buildings/all-dependencies', 'BuildingDepenciesController@getBuildingDependencies');
    });

    // START revenue_manager.revenue_editor.corporate_manager.corporate_editor.individual_user
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.corporate_manager.executive_chairman.corporate_editor.individual_user']], function () {
        Route::post('businesses', 'BusinessController@store');
        Route::post('lands', 'LandController@store');

        Route::post('asset-taxpayer/link', 'AssetController@linkAssetToTaxpayer');
        Route::post('asset-taxpayer/unlink', 'AssetController@unlinkAsset');
        Route::post('taxpayer/toggle-active', 'AssetController@deactivateTaxpayer');
    });
    // END revenue_super_admin.revenue_manager.revenue_editor.corporate_manager.corporate_editor.corporate_viewer.individual_user

    // START revenue_editor.corporate_editor
    Route::group(['middleware' => ['role:revenue_editor.corporate_editor']], function () {

        // employees
        Route::post('employees', 'EmployeeController@store');
        Route::post('employees/import/{corporateId?}', 'EmployeeController@import');
        Route::post('employees/update', 'EmployeeController@update');
        Route::post('employees/delete', 'EmployeeController@destroy');
        Route::post('employees/restore', 'EmployeeController@restore');

        Route::post('annual-return-records/delete', 'AnnualReturnUploadController@destroy');
        Route::post('annual-return-records/update', 'AnnualReturnUploadController@update');

        Route::post('annual-return-schedules/import', 'AnnualReturnScheduleController@import');
        Route::post('projections', 'FileProjectionController@store');
    });
    // END revenue_editor.corporate_editor

    // START revenue_editor.revenue_manager
    Route::group(['middleware' => ['role:revenue_editor.revenue_manager.individual_user']], function () {
        // reassessment
        Route::post('reassessments', 'ReassessmentController@store');
        Route::post('reassessments/update', 'ReassessmentController@update');
        Route::post('direct-assessment-schedules', 'DAScheduleController@forward');
    });
    // END revenue_editor.revenue_manager

    // START revenue_editor.corporate_manager
    Route::group(['middleware' => ['role:revenue_editor.corporate_manager']], function () {
        // corporate
        Route::post('corporates', 'CorporateController@store');
        Route::post('corporates/update', 'CorporateController@update');
    });
    // END revenue_editor.corporate_manager

    // START revenue_manager.revenue_editor.corporate_manager.corporate_editor
    Route::group(['middleware' => ['role:revenue_manager.revenue_editor.corporate_manager.corporate_editor']], function () {
        Route::post('schedules/forward', 'ScheduleController@forward');
        Route::post('annual-return-schedules/forward', 'AnnualReturnScheduleController@forward');
        Route::post('projections/forward', 'FileProjectionDataController@forward');
        Route::post('reassessment-appeals', 'ReassessmentAppealController@forward');
    });
    // END revenue_manager.revenue_editor.corporate_manager.corporate_editor

    // START revenue_manager.revenue_editor.individual_user
    Route::group(['middleware' => ['role:revenue_manager.revenue_editor.individual_user']], function () {
        // Individual Assessment Declaration API
        Route::post('update-declaration', 'IndividualAssessmentDeclarationController@updateDeclaration');
        Route::post('get-declaration', 'IndividualAssessmentDeclarationController@getDeclaration');
    });
    // END revenue_manager.revenue_editor.individual_user

    // START revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.corporate_manager.corporate_editor.corporate_viewer.individual_user
    Route::group(['middleware' => ['role:revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.executive_chairman.corporate_manager.corporate_editor.corporate_viewer.individual_user']], function () {
        Route::post('transactions-list', 'PaymentController@transactionHistory');
        Route::post('transactions-recent', 'PaymentController@recentTransactions');
        Route::get('transactions/{id}', 'PaymentController@transaction');
    });
    // END revenue_super_admin.revenue_manager.revenue_editor.revenue_viewer.corporate_manager.corporate_editor.corporate_viewer.individual_user


    // Schedule
    Route::get('schedules/forward/options', 'ScheduleController@scheduleForwadingValues');
    Route::post('schedules-list', 'ScheduleController@index');
    Route::post('schedules/list', 'ScheduleController@list');
    Route::get('schedules/{id}', 'ScheduleController@show');

    // Get office manager users
    Route::get('users/office-manager', 'UserController@getAllOfficeManagerUser');
    Route::get('users/office-manager/{id}', 'UserController@getSingleOfficeManagerDetails');

    // File Projection API
    Route::post('projections-all', 'FileProjectionController@getProjections');
    Route::post('projections/approvedList', 'FileProjectionDataController@getApprovedProjections');
    Route::post('projections/approvedRecord', 'FileProjectionDataController@getApprovedProjectionsRecord');
    Route::post('projections/unApprovedList', 'FileProjectionController@getUnapprovedProjections');
    Route::post('projections/unApprovedRecord', 'FileProjectionController@getUnapprovedProjectionRecord');
    Route::get('projections/approved/{id}', 'FileProjectionDataController@getSingleApprovedProjection');
    Route::get('projections/corporates', 'FileProjectionDataController@getApprovedProjectionsByCorporates');
    Route::get('projections/{id}', 'FileProjectionController@singleProjection');
    Route::post('projections-by-corporates', 'FileProjectionController@getAllProjectionsByCorporates');

    // Audit Trail
    Route::get('audit-trail', 'AuditTrailController@index');
    Route::get('audit-trail/recent', 'AuditTrailController@getRecentActivityLogCorporateWise');

    // user
    Route::post('users-list', 'UserController@index');
    Route::post('users-search', 'UserController@search');
    Route::get('users/{id}', 'UserController@show');
    Route::get('users/email/unverified', 'UserController@getUsersUnverifiedEmail');
    Route::get('users/email/unverified/{id}', 'UserController@getSingleUnverifiedEmail');
    Route::post('users/update-email', 'UserController@updateUserAndCorporateEmail');

    // corporates
    Route::get('corporates/{id}', 'CorporateController@show');
    Route::get('corporates/{id}/home', 'CorporateController@home');
    // Route::get('corporates/{id}', 'CorporateController@singleCorporate');

    // employees
    Route::post('employees-list', 'EmployeeController@index');
    Route::get('employees/{id}', 'EmployeeController@show');
    Route::post('employees-deleted', 'EmployeeController@deleted');

    // Change password
    Route::post('users/change-password', '\App\Http\Controllers\Auth\SignUpController@changePassword');

    // Image File Upload API
    Route::post('file/upload', 'FileController@fileUpload');
    Route::post('file/uploadMultiple', 'MultipleFileController@fileUpload');

    // assessment
    Route::post('assessments-list', 'AssessmentController@index');
    Route::post('assessments/list', 'AssessmentController@list');
    Route::post('assessments-search', 'AssessmentController@search');
    Route::post('assessments/{id}', 'AssessmentController@show');

    // invoice
    Route::post('invoices-list', 'InvoiceController@index');
    // Route::post('get_assessment/lists/for_payment', 'InvoiceController@getAssessmentDetailsForPaymentSelection');
    Route::get('invoices/{id}', 'InvoiceController@show');
    Route::get('old-invoices/{id}', 'InvoiceController@showOldInvoice');

    // wallet
    Route::get('wallet', 'WalletController@show');
    Route::post('wallet/logs', 'WalletController@walletLogs');

    // payments
    Route::post('payments-list', 'PaymentController@index');
    Route::post('payments-list/individual', 'PaymentController@paymentsIndividualTaxpayer');
    Route::post('individuals/paye', 'PaymentController@individualPaye');

    Route::post('payments/list', 'PaymentController@list');
    Route::get('payments/{id}', 'PaymentController@show');

    // reassessment
    Route::post('reassessments-list', 'ReassessmentController@index');
    Route::post('reassessments/list', 'ReassessmentController@list');
    Route::get('reassessments/{id}', 'ReassessmentController@show');

    // reassessment appeals
    Route::post('reassessment-appeals-list', 'ReassessmentAppealController@index');
    Route::post('reassessment-appeals/list', 'ReassessmentAppealController@list');
    Route::get('reassessment-appeals/{id}', 'ReassessmentAppealController@show');

    // annual return
    Route::post('annual-return-uploads', 'AnnualReturnScheduleController@annualReturnUploads');
    Route::post('annual-return-schedules-list', 'AnnualReturnScheduleController@index');
    Route::post('annual-return-schedules/list', 'AnnualReturnScheduleController@list');
    Route::get('annual-return-schedules/{id}', 'AnnualReturnScheduleController@show');

    // annual-return-assessments
    Route::post('annual-assessments', 'AnnualReturnController@index');
    Route::post('annual-assessments/list', 'AnnualReturnController@list');
    Route::post('annual-return-assessments-search', 'AnnualReturnController@search');
    Route::get('annual-return-assessments/{id}', 'AnnualReturnController@show');

    // Send notification email to corporates yet to pay
    Route::post('notification/pending-payment', 'AssessmentController@pendingAssessmentPaymentNotification');

    // Payment history
    // Route::post('payment', 'PaymentHistoryController@store');
    Route::post('payment/history', 'PaymentHistoryController@index');
    Route::post('payment/single', 'PaymentHistoryController@singlePaymentHistory');

    // FAQ
    Route::post('faqs', 'FaqController@store');

    // DASHBOARD API's
    Route::post('dashboard/yearly-taxpaid', 'DashboardController@yearlyTaxPaid');
});


/*
|--------------------------------------------------------------------------
| START No-auth routes
|--------------------------------------------------------------------------
*/

// Auth and Sign up
Route::group([
    'prefix' => 'auth'
], function () {

    // sign up
    Route::post('signup/step1', 'Auth\SignUpController@registrationStepOne');
    Route::post('signup', 'Auth\SignUpController@signup');
    Route::post('signup/resend-signup-email', 'Auth\SignUpController@resendSignUpEmail');

    Route::post('signup/resend-default-password', 'Auth\SignUpController@resendDefaultPassword');
    Route::get('signup/activate/{token}', 'Auth\SignUpController@confirmAccount');
    Route::post('signup/password/reset', 'Auth\AuthController@resetDefaultPassword');

    // password routes
    Route::group([
        'namespace' => 'Auth',
        'middleware' => 'api',
        'prefix' => 'password'
    ], function () {
        Route::post('create', 'PasswordResetController@create');
        Route::get('find/{token}', 'PasswordResetController@find');
    });

    // login
    Route::post('login', 'Auth\AuthController@login');

    Route::post('credentials-verify', 'Auth\AuthController@authVerify');

    // logged in user
    Route::group([
        'middleware' => 'auth:api'
    ], function () {
        Route::get('logout', 'Auth\AuthController@logout');
        Route::get('user', 'Auth\AuthController@user');
    });
});


/**
 * OTP API
 */
Route::group(
    [
        'prefix' => 'otp'
    ],
    function () {

        /**Route for unregistered users OTP */
        Route::post('send', 'OtpController@sendOtp');
        Route::post('verify', 'OtpController@verifyOtp');

        /** Route for registered users OTP */
        Route::post('registered-send', 'RegisteredUserOtpController@sendOtpToRegisteredUser');
        Route::post('registered-verify', 'RegisteredUserOtpController@verifyRegisteredUserOtp');
    }
);

// START server-to-server routes
Route::get('/merchant/token/validity', function () {
    return response()->json([
        'status' => true,
        'message' => 'Token is valid',
        'data' => null,
        'token_valid' => true,
    ]);
})->middleware('client');
Route::post('/merchant/invoices', 'MerchantDataController@invoices')->middleware('client');
Route::post('merchant/invoices/amount-paid', 'MerchantDataController@amountPaid')->middleware('client');
Route::post('merchant/invoices/merchant-commission', 'MerchantDataController@merchantCommission')->middleware('client');
// END server-to-server routes

Route::post('invoices-search', 'InvoiceController@search');

// Individual signup
Route::post('individual-bvn-availabilty', 'IndividualController@individualBvnVerification');
Route::post('individual-signup', 'IndividualController@individualSignupForNewUser');
Route::post('existing-individual-signup', 'IndividualController@individualSignupForExistingUser');

// Forgot password
Route::post('password/reset', '\App\Http\Controllers\Auth\SignUpController@resetPassword');
Route::post('users/forgot-password', '\App\Http\Controllers\Auth\SignUpController@forgotPassword');

// role
Route::get('applications/{id}/roles', 'RoleController@applicationRoles')->name('app.roles');
Route::get('roles', 'RoleController@index')->name('roles');

// industry sectors, tax offices, economic activities
Route::get('industry-sectors', 'IndustrySectorController@index');
Route::get('tax-offices', 'TaxOfficeController@index');
Route::get('economic-activities', 'EconomicActivityController@index');
Route::get('company-types', 'CompanyTypeController@index');
Route::get('sub-sectors/{id}', 'IndustrySectorController@getSubSectors');
Route::get('get_sectors_by_unique_name', 'IndustrySectorController@getIndustrySectorsByThereUniqueName');


Route::get('applications', 'ConfigController@applications');
Route::get('taxpayer-types', 'ConfigController@taxpayerTypes');

// FAQ
Route::get('faqs', 'FaqController@index');
Route::get('faqs/category', 'FaqController@getFaqByCategory');

// Contact us
Route::post('contact', 'ContactUsController@store');

// Newsletter subscription
Route::post('newsletter/subscribe', 'NewsLetterSubscriptionController@subscribeToNewsLetter');
Route::get('newsletter/unsubscribe', 'NewsLetterSubscriptionController@unsubscribeToNewsLetter');
Route::post('newsletter/send', 'NewsLetterSubscriptionController@sendNewsLetter');

//postalcodes and state
Route::get('postalcodes', 'PostalcodeController@getPostalCodes');
Route::get('local-governments', 'PostalcodeController@localGovernments');

// Announcement
Route::post('announcements/list', 'AnnouncementController@index');
Route::get('announcements/{id}', 'AnnouncementController@show');

// Help Us Page
Route::get('setup-helpus-categories', 'ConfigController@setupQueryType');
Route::get('helpus-categories', 'HelpusController@queryTypeCategories');
Route::post('help-us', 'HelpusController@index');
Route::post('helpus-list', 'HelpusController@list');
/*
|--------------------------------------------------------------------------
| END No-auth routes
|--------------------------------------------------------------------------
*/

Route::get('test', 'ConfigController@createTaxpayerRoles');
Route::get('sub-sectors', 'IndustrySectorController@createSectors');

Route::any('/get_cbs_token', "InvoiceController@sendInvoiceDataToCBS");
// Route::get('/get_cbs_token',"Auth\AuthController@getTokenFromCache");

Route::any('/callback', [PaymentController::class, "getPayments"]);

Route::post('payments/records',"PaymentController@createPaymentRecords");

// Search for invoice
Route::post('invoices/homescreen/search', 'InvoiceController@searchInvoiceFromListOfInputs');

Route::post('invoices/homescreen/remitta/search', 'InvoiceController@remittaSearchInvoiceFromListOfInputs');


Route::post('payments', 'PaymentController@processPaymentOnCBS');
Route::post('payments/cbs-payment-notification', 'PaymentController@handleCbsPaymentNotification'); //
// Route::post('send_data_to_cbs', 'Auth\AuthController@getCBSBearerToken');
Route::post('send_data_to_cbs', 'InvoiceController@sendInvoiceDataToCBS');

Route::post('get_assessment/lists/for_payment', 'InvoiceController@getAssessmentDetailsForPaymentSelection');

Route::post('get/multiple/assessment/lists/for_payment', 'InvoiceController@getMultipleAssessmentsDetailsForPaymentSelection');

Route::post('get/user/details', 'InvoiceController@getTaxpayerDetails');
Route::get('get/mdas', 'MDAsMasterDataController@getMDAsForCBS');
Route::post('process/split/payment', 'InvoiceController@getInvoicesForPaymentSplitting');

Route::post('web/multiple/payment/selection', 'InvoiceController@getMultipleAssessmentsDetailsForWebPaymentSelection');

Route::post('send/multiple/data/to/cbs', 'InvoiceController@sendMultipleInvoiceDataToCBSUpdated');


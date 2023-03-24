<?php

use Carbon\Carbon;

return [

    'assessment_types' => ['PAYE', 'Direct Assessment'],

    'isMobileSmsActive' => env('MOBILE_SMS_ACTIVATE', 0),
    'testOtp' => env('OTP_TEST', 1234),
    'merchantCommission' => env('MERCHANT_COMMISSION', 0),

    'cbsClientId' => env('CBS_CLIENT_ID'),
    'cbsSecret' => env('CBS_SECRET'),
    'cbsInvoiceUrl' => env('CBS_INVOICE_URL'),
    'cbsRevenueHeads' => [
        'payeAssessment' => env('CBS_REVENUE_HEAD_PAYE'),
    ],
    'taxCategoryIds' => [
        'payeAssessment' => env('CBS_TAX_CATEGORY_ID_PAYE'),
    ],
    'taxpayerCategoryIds' => [
        'corporate' => env('CBS_TAXPAYER_CATEGORY_ID_CORPORATE'),
        'individual' => env('CBS_TAXPAYER_CATEGORY_ID_INDIVIDUAL'),
    ],
    'cbsStateTinCreationApiUrl' => env('CBS_STATE_TIN_CREATION_API_URL'),
    "state_codes" => [
        'nasarawa' => env('CBS_STATE_CODE_NASARAWA'),
    ],
    "cbs_biller_codes" => [
        'nasarawa' => env('CBS_BILLER_CODE_NASARAWA'),
    ],

    'allow_generate_state_tin_from_cbs' => env('ALLOW_GENERATE_STATE_TIN_FROM_CBS', 0),

    'email_verification_success_link' => env('EMAIL_VERIFICATION_SUCCESS_LINK'),
    'email_verification_failure_link' => env('EMAIL_VERIFICATION_FAILURE_LINK'),
    'default_email_sender_name' => env('DEFAULT_EMAIL_SENDER_NAME', 'RAS'),



    // throttling
    'authMaxAttempt' => env('AUTH_MAX_ATTEMPT', 3),
    'authThrottleTimeMin' => env('AUTH_THROTTLE_TIME_MIN', Carbon::now()->addHours(2)),



    // redirects
    'appHomeUrl' => env('APP_HOME_URL', '/'),
    'adminAppHomeUrl' => env('ADMIN_APP_HOME_URL', '/'),



    ########### vanso SMS Config #################
    'vanso_username' => env('VANSO_USERNAME'),
    'vanso_password' => env('VANSO_PASSWORD'),
    'vanso_url' => env('VANSO_API_BASE_URL'),
    'vanso_scource' => env('VANSO_SOURCE'),
    ########### End vanso SMS Config #################

    ########### JTB-TIN Config #################
    'jtb_email' => env('JTB_EMAIL'),
    'jtb_password' => env('JTB_PASSWORD'),
    'jtb_url' => env('JTB_API_BASE_URL'),
    'jtb_clientname' => env('JTB_CLIENTNAME'),
    ########### End JTB-TIN Config #################

    ###################### TOKEN DURATION ###########
    "refresh_token_expires_in" => env('REFRESH_TOKEN_EXPIRES_IN',1), // in weeks
    "remember_token_expires_in" => env('REMEMBER_TOKEN_EXPIRES_IN',1), // in weeks
    "personal_token_expires_in" => env('PERSONAL_TOKEN_EXPIRES_IN',120000), //in minutes
    "NumberSequence" => env('NumberSequence',11),
    "nownowcbs_publickey" => env("NOWNOWCBS_PUBLICKEY"),
    "nownowcbs_secretkey" => env("NOWNOWCBS_SECRETKEY"),
    "nownowcbs_marchant_id" => env("NOWNOWCBS_MARCHANTID"),
    "nownowcbs_api_url" => env("NOWNOWCBS_API_URL"),
    "nownowcbs_web_url" => env("NOWNOWCBS_WEB_URL"),
    "nownowcbs_callback_url" => env("NOWNOWCBS_CALLBACK_URL"),
    "jtb_tin_generation_api_base_url" => env("JTB_TIN_GENERATION_API_BASE_URL"),

    ##################### Test Account #####################
    "test_account_login" => env("TEST_ACCOUNT_LOGIN", "test@test.com")


];

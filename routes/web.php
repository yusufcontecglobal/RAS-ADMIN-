<?php


use Illuminate\Support\Facades\Route;

Route::get('/', function () {

    // $PaymentRef = "942573511958";
    // $RequestReference = "94387857";
    // $InvoiceNumber = "1000214966";
    // $AmountPaid = 800;
    // $TransactionDate = "2022-08-26T12:16:09.000000Z";
    // $MerchantId = "RAS756E44";

    // $Mac = "hXayUg/38tvc5+em0op+JBJb9NrWLRH5WYSJCC41RTQ=";

    // $correctMac = \App\Services\AuthUitls::descyptNowNowCbsHmacSecret(
    //     $PaymentRef,
    //     $RequestReference,
    //     $InvoiceNumber,
    //     $AmountPaid,
    //     $TransactionDate,
    //     $MerchantId,
    // );

    // $reqMac = $Mac;

    // $isEqual = hash_equals($correctMac, $reqMac);

    // dd($reqMac, $correctMac);
    // dd($isEqual);

    return "<p style='text-align:center; position: absolute; top:50%; left: 50%; transform: translate(-50%, -50%);'>Silence is golden...</p>";
});

Route::get('/payment_form', "PaymentController@simulatePaymentData");
Route::get('/test_payment', "PaymentController@simulatePayment");

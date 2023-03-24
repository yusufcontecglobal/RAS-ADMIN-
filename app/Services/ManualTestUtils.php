<?php

namespace App\Services;

final class ManualTestUtils {
    public static function sentTestSms($mobileNumber, $option = null) {
        $smsUtils = new SmsUtils();
        return $smsUtils->sendSms($mobileNumber, $option ? $option : SmsUtils::SMS_OPTION_LOGIN_OTP);
    }
}
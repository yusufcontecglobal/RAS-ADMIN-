<?php

namespace App\Services;

use App\Models\RegisteredUserOtp;
use App\Models\Role;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

final class AuthUitls
{

    public const ACCESS_DENIED_TO_TAXPAYER_DATA = 'It seems you do not have the permission to access that resource.';
    public const NO_DATA_FOUND_TO_TAXPAYER_DATA = 'It seems you do not have any linking to this resource.';

    public static function getUserByRole(string $roleName)
    {
        // get annual returns for the previous year
        $role = Role::where('name', $roleName)->first();
        if (!$role) return null;

        $user = User::where('role_id', $role->id)->first();

        return $user;
    }

    public static function isValidOtp($otp, $email)
    {
        
        // This Check for android live app deploy on playstore. that require one test account.
        $testAccount = config('const.test_account_login');
        if($testAccount==$email){
            return true;
        }

        $otpRecord = RegisteredUserOtp::where([
            'otp' => $otp,
            'email' => $email,
        ])->first();

        // exists? used?
        if (!$otpRecord || $otpRecord->used === RegisteredUserOtp::USED) {
            return false;
        }

        // check if otp has expired
        if ($otpRecord->expired_at->lt(Carbon::now())) {
            return false;
        }

        // invalidate/expire otp
        $otpRecord->used = true;
        $otpRecord->save();

        return true;
    }

    public static function isEditorAnyApp(User $user)
    {
        return ($user->hasRole('corporate_editor') || $user->hasRole('revenue_editor'));
    }

    public static function isManagerAnyApp(User $user)
    {
        return ($user->hasRole('corporate_manager') || $user->hasRole('revenue_manager'));
    }

    public static function getCbsHmacSecret(int $revenueHeadId, $amount, $callbackUrl = null)
    {

        $amount = number_format((float)$amount, 2, '.', '');
        if (!$callbackUrl) $callbackUrl = url('api/payments');

        $string = $revenueHeadId . $amount . $callbackUrl . config('const.cbsClientId');

        return base64_encode(hash_hmac('sha256', $string, config('const.cbsSecret'), true));
    }

    public static function descyptCbsHmacSecret(string $invoiceNumber, string $paymentRef, $amountPaid, string $requestRef)
    {

        $amountPaid = number_format((float)$amountPaid, 2, '.', '');

        $string = $invoiceNumber . $paymentRef . $amountPaid . $requestRef;

        return base64_encode(hash_hmac('sha256', $string, config('const.cbsSecret'), true));
    }

    /**
     * PaymentRef.RequestReference.InvoiceNumber.AmountPaid.TransactionDate.MerchantId
     */
    public static function descyptNowNowCbsHmacSecret(string $paymentRef, string $requestReference, $invoiceNumber, string $amountPaid, string $transactionDate, string $merchantId)
    {
        $string = $paymentRef . $requestReference . $invoiceNumber . $amountPaid . $transactionDate . $merchantId;
        return base64_encode(hash_hmac('sha256', $string, config('const.cbsSecret'), true));
    }

    /**
     * validate MAC taking timing attack into consideration
     */
    static function isValidCbsMac(Request $request)
    {

        $correctMac = AuthUitls::descyptCbsHmacSecret(
            $request->InvoiceNumber,
            $request->PaymentRef,
            $request->AmountPaid,
            $request->RequestReference
        );

        $reqMac = $request->Mac;

        return hash_equals($correctMac, $reqMac);
    }

    /**
     * validate MAC taking timing attack into consideration
     * PaymentRef.RequestReference.InvoiceNumber.AmountPaid.TransactionDate.MerchantId
     */
    static function isValidNowNowCbsMac(Request $request)
    {

        $correctMac = AuthUitls::descyptNowNowCbsHmacSecret(
            $request->PaymentRef,
            $request->RequestReference,
            $request->InvoiceNumber,
            $request->AmountPaid,
            $request->TransactionDate,
            $request->MerchantId,
        );

        $reqMac = $request->Mac;

        return hash_equals($correctMac, $reqMac);
    }
}

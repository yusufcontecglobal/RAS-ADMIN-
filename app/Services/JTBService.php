<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

/**
 *
 * JTB utility class
 */
final class JTBService
{


    /**
     *
     * Individual TIN Verification Request
     *
     */
    public static function individualTINVerification($tin)
    {
        $url = config('const.jtb_url');
        $tokenID = self::tokenID();
        $url .= 'individualtinvalidation?tokenid=' . $tokenID;

        $response = Http::post($url, [
            "tin" => $tin
        ]);

        $res = self::handleJTBResponse($response);
        write_log(LogUtils::getLogData(request(), $res, 'JTB Individual TIN Verification'));

        return $res;
    }

    /**
     *
     * Non-Individual TIN Verification Request
     *
     */
    public static function nonindividualTINVerification($tin)
    {
        $url = config('const.jtb_url');
        $tokenID = self::tokenID();
        $url .= 'nonindividualtinvalidation?tokenid=' . $tokenID;

        $response = Http::post($url, [
            "tin" => $tin
        ]);

        $res = self::handleJTBResponse($response);
        write_log(LogUtils::getLogData(request(), $res, 'JTB Non-Individual TIN Verification'));

        return $res;
    }


    /**
     *
     * Get Token ID
     *
     */
    public static function tokenID()
    {
        $tokenID = Cache::get('tokenID');
        if (!Cache::has('tokenID')) {
            $res = self::requestTokenID();
            if ($res['status'] && isset($res['data']['tokenId'])) $tokenID = $res['data']['tokenId'];
        }

        return $tokenID;
    }


    /**
     *
     * Request Token ID From JTI API
     *
     */
    public static function requestTokenID()
    {
        $url = config('const.jtb_url');
        $url .= 'GetTokenID';

        $response = Http::post($url, [
            "email" => config('const.jtb_email'),
            "password" => config('const.jtb_password'),
            "clientname" => config('const.jtb_clientname')
        ]);

        $res = self::handleJTBResponse($response);
        self::cacheTokenID($res);
        write_log(LogUtils::getLogData(request(), $res, 'JTB Get Token ID'));

        return $res;
    }

    /**
     *
     * Cache Token ID
     *
     */
    public static function cacheTokenID(array $res)
    {
        if ($res['status'] && isset($res['data']['tokenId'])) {
            Cache::put('tokenID', $res['data']['tokenId'], now()->addMinutes(55));
        }
    }


    /**
     *
     * Handle response for JTB Request
     *
     * @param {Illuminate\Http\Client\Response} $response
     *
     * @return array
     */
    private static function handleJTBResponse(Response $response): array
    {

        $status = false;
        $responseMessage = '';
        $responseData = null;
        $error = null;
        $statusCode = null;

        // handle response
        if (!$response->successful()) {

            $responseMessage = 'Failed.';

            if ($response->clientError()) {
                $responseMessage .= 'Client error.';
            } elseif ($response->serverError()) {
                $responseMessage .= 'External server error.';
            }
        } else {

            $resBody = json_decode($response->body(), true);
            $responseData = $resBody;

            if (array_key_exists('success', $resBody) && $resBody['success']) {
                $responseMessage = 'Success.';
                $status = true;
            } else {
                $responseMessage = 'Failed.';
                if (array_key_exists('ResponseCode', $resBody) && $resBody['ResponseCode'] == '001') {
                    $responseMessage = 'Success.';
                    $status = true;
                }
            }

            $statusCode = $response->status();
        }

        return [
            'status' => $status,
            'message' => $responseMessage,
            'data' => $responseData,
            'error' => $error,
            'status_code' => $statusCode,
        ];
    }
}

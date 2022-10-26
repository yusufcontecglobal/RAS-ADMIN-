<?php

namespace App\Services;

use App\Models\Corporate;
use App\Models\Individual;
use App\Services\AppHttpUtils;
use Illuminate\Http\Request;
// use App\Utils\LogUtils;
use Illuminate\Support\Facades\Http;
use Throwable;

final class CbsService {

    public static function createCorporateStateTin(Corporate $corporate) {

        if(!config('const.allow_generate_state_tin_from_cbs')) {
            dump('----------allow_generate_state_tin_from_cbs: 0-------------');
            return;
        }

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        if($corporate->state_tin && $corporate->normalized_state_tin) {

            $responseMessage = 'State TIN already exists for the taxpayer ' . $corporate->taxpayer_id;
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : $res, 'CbsService#createCorporateStateTin'));

            return [
                'status' => $status,
                'message' => $responseMessage,
                'data' => $responseData,
                'error' => $error
            ];
        }

        $clientId = config('const.cbsClientId');
        $payerCategoryPaye = config('const.taxpayerCategoryIds.corporate');
        $stateCode = $corporate->state_code ?? config('const.state_codes.nasarawa');

        $macStr = $corporate->phone . 
                    $payerCategoryPaye . 
                    $stateCode . // @TODO
                    $corporate->lga_code . // @TODO 
                    $clientId;
        $mac = base64_encode(hash_hmac('sha256', $macStr, config('const.cbsSecret'), true));    

        $reqHeader = [
            "CLIENTID" => $clientId,
            "SIGNATURE" => $mac,
            "BILLERCODE" => config('const.cbs_biller_codes.nasarawa')
        ];

        $reqBody = [
            "Name" => $corporate->company_name,
            "PhoneNumber" => $corporate->phone,
            "Email" => $corporate->email,
            "Address" => $corporate->contact_address,
            "StateCode" => $stateCode,
            "LGACode" => $corporate->lga_code,
            "PayerCategory" => $payerCategoryPaye,
        ];
        
        // call invoice api
        try {

            $response = Http::withHeaders($reqHeader)->post(config('const.cbsStateTinCreationApiUrl'), $reqBody);
            $resBody = $response->json();
            $responseData = $resBody;

            if(!$resBody || !array_key_exists('ResponseObject', $resBody) || $resBody['Error']) {

                $tempMsg =  'Failed to perform State Tin Creation for employee ' . $corporate->taxpayer_id . '. ';
                
                if ($response->clientError()) {
                    $error = $response->clientError();
                    $responseMessage = $tempMsg .= 'Client error.';
                } elseif ($response->serverError()) {
                    $error = $response->serverError();
                    $responseMessage = $tempMsg .= 'External server error';
                } else {
                    $error = $resBody['Error'];
                    $responseMessage = $tempMsg;
                }
            }
            else {

                $resData = $resBody['ResponseObject'];

                // save tin info
                $corporate->state_tin = $resData['StateTIN'];
                $corporate->normalized_state_tin = $resData['NormalizedStateTIN'];
                $corporate->save();

                $responseMessage = 'State TIN saved.';
            }
        } catch(Throwable $e) {
            $error = LogUtils::errorLog($e);
            $responseMessage = 'Failed to perform State Tin Creation for employee.';
        }

        $request = new Request();
        $req = array_merge($reqHeader,$reqBody);
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        $res2 = AppHttpUtils::responseStructure($responseMessage, $status, $req);
        write_log(LogUtils::getLogData($request, $error ? $error : $res2, 'CbsService#createCorporateStateTin Request'));
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'CbsService#createCorporateStateTin Response'));

        return [
            'status' => $status,
            'message' => $responseMessage,
            'data' => $responseData,
            'error' => $error
        ];
    }

    public static function createIndividualStateTin(Individual $individual) {

        if(!config('const.allow_generate_state_tin_from_cbs')) {
            dump('----------allow_generate_state_tin_from_cbs: 0-------------');
            return;
        }
        
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        
        if($individual->state_tin && $individual->normalized_state_tin) {
            $responseMessage = 'State TIN already exists for the taxpayer ' . $individual->taxpayer_id;
            write_log(LogUtils::getLogData(DummyService::getDummyRequest(), $error ? $error : AppHttpUtils::responseStructure($responseMessage, $status, $responseData), 'CbsService#createIndividualStateTin'));

            return [
                'status' => $status,
                'message' => $responseMessage,
                'data' => $responseData,
                'error' => $error
            ];
        }
        
        $clientId = config('const.cbsClientId');
        $payerCategoryIndividual = config('const.taxpayerCategoryIds.individual');
        $stateCode = $individual->state_code ?? config('const.state_codes.nasarawa');
        
        $macStr = $individual->phone . 
                    $payerCategoryIndividual . 
                    $stateCode . // @TODO
                    $individual->lga_code . // @TODO 
                    $clientId;
        $mac = base64_encode(hash_hmac('sha256', $macStr, config('const.cbsSecret'), true));    
        
        $reqHeader = [
            "CLIENTID" => $clientId,
            "SIGNATURE" => $mac,
            "BILLERCODE" => config('const.cbs_biller_codes.nasarawa')
        ];
        
        $reqBody = [
            "Name" => $individual->fullName(),
            "PhoneNumber" => $individual->phone,
            "Email" => $individual->email,
            "Address" => $individual->home_address,
            "StateCode" => $stateCode,
            "LGACode" => $individual->lga_code,
            "PayerCategory" => $payerCategoryIndividual,
        ];
        
        // call invoice api
        try {
        
            $response = Http::withHeaders($reqHeader)->post(config('const.cbsStateTinCreationApiUrl'), $reqBody);
            $resBody = $response->json();
            $responseData = $resBody;
        
            if(!$resBody || !array_key_exists('ResponseObject', $resBody) || $resBody['Error']) {
                $tempMsg =  'Failed to perform State Tin Creation for employee ' . $individual->taxpayer_id . '. ';
                
                if ($response->clientError()) {
                    $error = $response->clientError();
                    $responseMessage = $tempMsg .= 'Client error.';
                } elseif ($response->serverError()) {
                    $error = $response->serverError();
                    $responseMessage = $tempMsg .= 'External server error';
                } else {
                    $error = $resBody['Error'];
                    $responseMessage = $tempMsg;
                }

            }
            else {
        
                $resData = $resBody['ResponseObject'];
        
                // save tin info
                $individual->state_tin = $resData['StateTIN'];
                $individual->normalized_state_tin = $resData['NormalizedStateTIN'];
                $individual->save();
        
                $responseMessage = 'State TIN saved.';
            }

        } catch(Throwable $e) {
            $error = LogUtils::errorLog($e);
            $responseMessage = 'Failed to perform State Tin Creation for employee.';
        }
       
        $request = new Request();
        $req = array_merge($reqHeader,$reqBody);
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        $res2 = AppHttpUtils::responseStructure($responseMessage, $status, $req);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'CbsService#createIndividualStateTin Response'));
        write_log(LogUtils::getLogData($request, $error ? $error : $res2, 'CbsService#createIndividualStateTin Request'));
        
        return [
            'status' => $status,
            'message' => $responseMessage,
            'data' => $responseData,
            'error' => $error
        ];
    }
}


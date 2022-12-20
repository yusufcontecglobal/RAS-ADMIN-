<?php
namespace App\Services;

use App\Http\Requests\IndividualBioDataUpdateRequest;
use App\Http\Requests\IndividualTINGenerationRequest;
use App\Http\Requests\NonIndividualTINGenerationRequest;
use App\Models\Corporate;
use App\Models\Individual;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class JTBTINGenerationService{
        /**
     *
     * Individual TIN Generation
     *
     */
    public static function individualTINGeneration(IndividualTINGenerationRequest $request)
    {

        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;
        try{
            $url = config('const.jtb_tin_generation_api_base_url');
            $tokenID = self::tokenID();
            $url .= 'NIBSS/TinGeneration?tokenid=' . $tokenID;
            $payload = [
                "bvn"=> $request->bvn,
                "nin"=> $request->nin,
                "title"=> $request->title,
                "firstName"=> $request->first_name,
                "middleName"=> "",//leave null for now
                "lastName" =>$request->surname,
                "gender" => $request->gender,
                "stateOfOrigin" => "FCT",
                "nationality" => $request->nationality,
                "email" => $request->email,
                "photo" => "base 02",//leave it at handcoded for now
                "phone2" => "",//leave blank for now
                "phone1" =>$request->phone,
                "houseNo"=> "112",//this will be changed when going live
                "city" => "Wuse 2",//this will be changed when going live
                "streetName" => $request->home_address,
                "lga" => "municipal",//this will be changed when going live
                "state"=> "FCT",//this will be looked into 
                "country" => $request->nationality,
                "dob" => $request->date_of_birth,
                "occupation" =>$request->occupation
            ];
            $response = Http::post($url, $payload);
            // $res = self::handleJTBResponse($response);
            $res = $response->object();
            $responseData = $res;
            $status=true;
        }catch(Throwable $ex){
          
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'JTBTINGenerationController#individualTINGeneration'));
        return $res;
    }

    /**
     *
     * Non-Individual TIN Generation 
     *
     */
    public static function nonIndividualTINGeneration(NonIndividualTINGenerationRequest $request)
    {
        $url = config('const.jtb_tin_generation_api_base_url');
        $tokenID = self::tokenID();
        $url .= 'CAC/TinGeneration?tokenid=' . $tokenID;
        $payload = $request->all();
        $response = Http::post($url, $payload);
        $res = self::handleJTBResponse($response);
        return $res;
 
    }
    /**
     *
     * Update Idividual Bio data
     *
     */
    public static function updateIndividualBioData(IndividualBioDataUpdateRequest $request)
    {
        $responseData = null;
        $responseMessage = '';
        $error = null;
        $status = false;
        try{
            $url = config('const.jtb_tin_generation_api_base_url');
            $tokenID = self::tokenID();
            $url .= 'NIBSS/UpdateTinBiodata?tokenid=' . $tokenID;
            $payload = $request->all();
            $response = Http::post($url, $payload);
            $res = self::handleJTBResponse($response);
            
        }catch(Throwable $ex){
          
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($ex);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'JTBTINGenerationController#updateIndividualBioData'));
        return $res;
    }


    /**
     *
     * Get Token ID
     *
     */
    public static function tokenID()
    {
        $tokenID = Cache::get('tinGenerationTokenID');
        if (!Cache::has('tinGenerationTokenID')) {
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
        $url = config('const.jtb_tin_generation_api_base_url');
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
            Cache::put('tinGenerationTokenID', $res['data']['tokenId'], now()->addMinutes(55));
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

    public static function updateCorporateJTBTINRecords(Corporate $corporate)
    {
        if($corporate &&  !is_null($corporate->tin)) return;
        $request = new NonIndividualTINGenerationRequest();
        $tinGenerationResponse = JTBTINGenerationService::nonIndividualTINGeneration($request);
        if($tinGenerationResponse['status'] == false && $tinGenerationResponse['message']== 'Failed.') return;

        // Update the coresponding corporate record on creation
        $tinNumber = $tinGenerationResponse['data']->TaxpayerInfo->TIN;
       return  Corporate::where(['id' => $corporate->id])->update([
            "tin" => $tinNumber
        ]);

    }

    public static function updateIndividualJTBTINRecords(Individual $individual)
    {
        if($individual &&  !is_null($individual->tin)) return;
        $request = new IndividualTINGenerationRequest();
        $tinGenerationResponse = JTBTINGenerationService::individualTINGeneration($request);
        if($tinGenerationResponse['status'] == false && $tinGenerationResponse['message']== 'Failed.') return;

        // Update the coresponding corporate record on creation
        $tinNumber = $tinGenerationResponse['data']->TaxpayerInfo->TIN;
       return  Individual::where(['id' => $individual->id])->update([
            "tin" => $tinNumber
        ]);

    }
}
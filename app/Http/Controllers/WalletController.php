<?php

namespace App\Http\Controllers;

use App\Models\Corporate;
use App\Models\Individual;
use App\Models\Wallet;
use App\Models\WalletLog;
use App\Services\AppHttpUtils;
use App\Services\AuthUitls;
use App\Services\LogUtils;
use App\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\UnauthorizedException;
use Throwable;

class WalletController extends Controller
{
    public function walletLogs(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id
            ]);
        } elseif ($user->actingForIndividual()) {
            $request->merge([
                'individual_id' => $user->individual_id
            ]);
        }

        $request->validate([
            'per_page' => 'nullable|integer',
        ]);

        $colsEquals = $request->validate([
            'corporate_id' => 'nullable|integer|required_without:individual_id|integer|exists:corporates,id',
            'individual_id' => 'nullable|integer|required_without:corporate_id|integer|exists:individuals,id',
        ]);

        if($request->corporate_id) {
            $corporate = Corporate::find($request->corporate_id);
            $this->authorize('view', $corporate);
        }
        if($request->individual_id) {
            $individual = Individual::find($request->individual_id);
            $this->authorize('view', $individual);
        }

        try {

            $query = [];

            foreach ($colsEquals as $safeTableCol => $userInput) {
                if ($userInput === null) continue;

                $query = array_merge($query, [
                    [$safeTableCol, '=', $userInput]
                ]);
            }

            // find the wallet logs of corporate or individual
            $walletLogs = DB::table('wallet_logs')
                        ->leftJoin('wallets', 'wallets.id', 'wallet_logs.wallet_id')
                        ->where($query)
                        ->select('wallet_logs.*');

            if($request->per_page) {
                $walletLogs = $walletLogs->paginate((int)$request->per_page);
                $responseData = $walletLogs;
            } else {
                $walletLogs = $walletLogs->get();
                $responseData = [];
                $responseData['data'] = $walletLogs;
            }                

            if ($walletLogs && $walletLogs->count() > 0) {
                $responseMessage = 'Wallet logs found';
            } else {
                $responseMessage = 'No wallet logs found';
            }

            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WalletController#walletLogs'));

        return response()->json($res);
    }

    public function show(Request $request) {

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'corporate_id' => 'nullable|integer|required_without:individual_id|exists:corporates,id',
            'individual_id' => 'nullable|integer|required_without:corporate_id|exists:individuals,id',
        ]);

        $wallet = null;

        if($request->corporate_id) {
            $wallet = Wallet::where('corporate_id', $request->corporate_id)->first();
        } elseif($request->individual_id) {
            $wallet = Wallet::where('individual_id', $request->individual_id)->first();
        }
        
        if($request->corporate_id && $request->individual_id) {
            $responseMessage = 'Only one of corporate ID and Individual ID is required.';
        } elseif(!$wallet) { 
            // throw new AuthorizationException(AuthUitls::ACCESS_DENIED_TO_TAXPAYER_DATA); 
            $responseMessage = "No wallet information found";
            $status=true;
        } else {
            $this->authorize('view', $wallet);

            $responseData = $wallet;
            $status = true;
            $responseMessage = 'Wallet retrieved.';
        }
        
        

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'WalletController#show'));

        return response()->json($res);
    }
}

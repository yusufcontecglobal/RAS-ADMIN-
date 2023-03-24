<?php

namespace App\Http\Controllers\Auth;

use App\Events\LoginSuccess;
use App\Http\Controllers\Controller;
use App\Models\Corporate;
use App\Models\Individual;
use App\Models\Role;
use App\Models\Timeline;
use App\Models\UserAgent;
use App\User;
use App\Services\AppDateUtils;
use App\Services\AppHttpUtils;
use App\Services\AuthUitls;
use App\Services\LogUtils;
use Carbon\Carbon;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Foundation\Auth\ThrottlesLogins;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Passport;
use Throwable;


/**
 * 
 * Handles login, logout and other auth related actions
 */
class AuthController extends Controller
{

    use AuthenticatesUsers;

    protected $maxAttempts;
    protected $decayMinutes;

    public function __construct()
    {
        $this->maxAttempts = config('const.authMaxAttempt');
        $this->decayMinutes = config('const.authThrottleTimeMin');
    }

    /**
     * Redirect the user after determining they are locked out.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    protected function sendLockoutResponse(Request $request)
    {
        $seconds = $this->limiter()->availableIn(
            $this->throttleKey($request)
        );

        throw ValidationException::withMessages([
            $this->username() => 'Maximum auth attempts exceeded. Please try again after ' . AppDateUtils::secondsToTime($seconds),
        ])->status(Response::HTTP_TOO_MANY_REQUESTS);

    }

    /**
     * Login user and create token
     *
     * @param  [string] email
     * @param  [string] password
     * @param  [boolean] remember_me
     * @return [string] access_token
     * @return [string] token_type
     * @return [string] expires_at
     */
    public function login(Request $request)
    {

        // with ThrottlesLogins trait, we can automatically throttle
        // the login attempts for this application. We'll key this by the username(email) and
        // the IP address of the client making these requests into this application.
        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);
            return $this->sendLockoutResponse($request);
        }

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';
        // $userTaxpayerDetails = null;

        // validate login
        $request->validate([
            'email' => 'required|string|email',
            'password' => 'required|string',
            'otp' => 'required|numeric',
            'remember_me' => 'nullable|boolean'
        ]);

        try {
            // extract items from request payload
            $credentials = request(['email', 'password']);

            $userAccount = User::where([
                'email' => $request->email,
            ])->first();

            // authentication attempt 
            if (!Auth::attempt($credentials)) {
                // $this->maxAttempts = intval($this->maxAttempts)-1;
                $responseMessage = "Invalid Credentials";

                // for login throttling

                $this->incrementLoginAttempts($request);
            }
            // check if user has verified account
            elseif ($userAccount && !$userAccount->email_verified_at) {
                $responseData = $request->user();
                unset($request['password']);
                $request->password = "****";
                $responseMessage = 'Account not active or not yet confirmed.';
            }
            // user must change default password
            elseif (!$request->user()->changed_default_password) {
                $responseData = $request->user();
                unset($request['password']);
                $request->password = "****";
                $responseMessage = 'Login credentials valid. You need to change your default password to proceed further';
            }
            // check if this account is active
            elseif ($userAccount && (int) $userAccount->active !== User::ACTIVE) {
                $responseData = $request->user();
                unset($request['password']);
                $request->password = "****";
                $responseMessage = 'Account not active.';
            } else {

                // vaidate otp
                if (!AuthUitls::isValidOtp($request->otp, $request->email)) {

                    // TODO: remove this before production?
                    if (App::environment(['local', 'staging']) && $request->otp == config('const.testOtp')) {
                        // The environment is either local OR staging
                    } else {
                        $responseMessage = 'Invalid OTP';
                        // unset($request['password']);
                        $request->merge(['password'=> "******"]);//do not log the raw password to the loggs files
                        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
                        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'send default password'));

                        // for login throttling
                        $this->incrementLoginAttempts($request);

                        return response()->json($res);
                    }
                }

                // get the authenticated user
                $user = $request->user();
                $role = Role::find($user->role_id);

                // remember user?
                if ($request->remember_me) {
                    Passport::personalAccessTokensExpireIn(Carbon::now()->addWeeks(config('const.remember_token_expires_in')));
                }

                // create new auth token
                $tokenResult = $user->createToken('Personal Access Token');
                $token = $tokenResult->token;


                // save token
                $token->save();
    

                // save last login
                $user->last_login = Carbon::now()->toDateTimeString();
                $user->login_count = $user->login_count + 1;

                // save user-agent info
                event(new LoginSuccess($user));

                // save user
                $user->save();
                $user->application;
                
                $responseData = [
                    'access_token' => $tokenResult->accessToken,
                    'token_type' => 'Bearer',
                    'expires_at' => Carbon::parse($tokenResult->token->expires_at)->toDateTimeString(),
                    'user' => $user,
                    "role" => $role
                    // "taxpayer_details" => $userTaxpayerDetails,
                ];

                $responseMessage = 'Login successful';
                $status = true;

                // reset login attempts throttling
                $this->clearLoginAttempts($request);
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }
        $request->merge(['password'=> "******"]);//do not log the raw password to the loggs files
        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'send default password'));

        return response()->json($res);
    }

    /**
     * 
     * Verifies login credential
     */
    public function authVerify(Request $request)
    {
        // with ThrottlesLogins trait, we can automatically throttle
        // the login attempts for this application. We'll key this by the username(email) and
        // the IP address of the client making these requests into this application.
        if ($this->hasTooManyLoginAttempts($request)) {
            $this->fireLockoutEvent($request);
            return $this->sendLockoutResponse($request);
        }

        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // validate login
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'application_id' => 'required|integer|exists:applications,id',
        ]);

        try {
            // extract items from request object
            $credentials = request(['email', 'password', 'application_id']);

            // authentication attempt
            if (!Auth::attempt($credentials)) {
                $responseMessage = 'Invalid Credentials.';

                // for login throttling
                $this->incrementLoginAttempts($request);
            } else {
                $responseData = $request->user();
                $user = Auth::user();
                $role = Role::find($user->role_id);
                $responseData->role = $role;
                $responseMessage = 'Login credentials valid.';
                $status = true;

                $this->clearLoginAttempts($request);
            }
        } catch (Throwable $e) {
            $responseMessage = $e->getMessage();
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'send default password'));

        return response()->json($res);
    }

    /**
     * Reset defaults password
     */
    public function resetDefaultPassword(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'email' => 'required|email|exists:users',
            'default_password' => 'required|string',
            'password' => 'required|string|confirmed'
        ]);

        try {
            // extract items from request object
            $credentials = [
                'email' => $request->email,
                'password' => $request->default_password,
            ];

            $existingUser = User::where('email', $request->email)->first();

            if ($existingUser  && !$existingUser->email_verified_at) {
                $responseMessage = 'Account not active or not yet confirmed.';
            } elseif ($existingUser && $existingUser->changed_default_password) {
                $responseMessage = 'Default password already changed for this user.';
            }

            // authentication attempt
            elseif (!Auth::attempt($credentials)) {
                $responseMessage = 'Invalid credentials';
            }

            // reset default password and issue token
            else {
                // get the user
                $user = $request->user();

                // set new password
                $user->password = bcrypt($request->password);
                $user->changed_default_password = true;

                // create new auth token
                $tokenResult = $user->createToken('Personal Access Token');
                $token = $tokenResult->token;

                // remember user
                if ($request->remember_me) {
                    $token->expires_at = Carbon::now()->addWeeks(config('const.remember_token_expires_in'));
                }

                // save token
                $token->save();

                // save user since it was updated!
                $user->save();

                $responseData = [
                    'access_token' => $tokenResult->accessToken,
                    'token_type' => 'Bearer',
                    'expires_at' => Carbon::parse($tokenResult->token->expires_at)->toDateTimeString(),
                    'user' => $user
                ];

                $status = true;
                $responseMessage = 'Default Password Reset Successfully.';
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData(request(), $error ? $error : $res, 'reset password'));

        return response()->json($res);
    }

    /**
     * Logout user (Revoke the token)
     *
     * @return [string] message
     */
    public function logout(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $user = User::find(auth()->id());

            Timeline::create([
                'title' => $user->name . ' logged out',
                'user_id' => $user->id,
                'tax_office_id' => $user->tax_office_id,
                'corporate_id' => $user->corporate_id,

                'role_id' => auth()->user()->role_id,
                'application_id' => auth()->user()->application_id,
            ]);

            // revoke the current auth token
            $request->user()->token()->revoke();
            $status = true;
            $responseMessage = 'Logout ok.';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'logout'));

        return response()->json($res);
    }

    /**
     * Get authenticated User
     *
     * @return [json] user object
     */
    public function user(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {
            $responseData = User::find(auth()->id());
            $status = true;
            $responseMessage = 'Query ok';
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'get user'));

        return response()->json($res);
    }

    public function getCBSBearerToken(Request $request)
    {
        $responseData=null;
        $responseMessage='';
        $error=null;
        $status=false;
        $token=null;
        try {
            
            $marchantID = config('const.nownowcbs_marchant_id');
            $publicKey = config('const.nownowcbs_publickey');
            $encodedCredentials = hash_hmac("sha256","$publicKey|$marchantID",$marchantID);
            $url = config('const.nownowcbs_api_url')."token_get";
            $payload = ['key'=>$marchantID];
            $response = Http::withHeaders([
                "Authorization" => "Basic $encodedCredentials",
                "Content-Type"=> "application/json"
            ])->post($url,$payload);
            $responseObject=null;
            if ($response->status() == Response::HTTP_OK) {
                $responseObject = $response->object();
                if($responseObject->status ==true){
                    // I will cache it by the token expiration time
                   $token=$responseObject->response->access_token;
                   $tokenEpiration = $responseObject->response->expires_at;
                   $tokenEpiration = Carbon::now()->createFromFormat("Y-m-d H:i:s",$tokenEpiration);
                   Cache::put('CBSTOKEN', $token, $tokenEpiration);
                   $status=true;
                }
            }
            $responseData = $responseObject;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'getCBSBearerToken'));
        return $token;
    }

    public function getTokenFromCache(Request $request)
    {
        $token=null;
        if(Cache::has('CBSTOKEN')){
            $token= Cache::get('CBSTOKEN');
        }else{
           $token = $this->getCBSBearerToken($request);
        }
        return $token;
    }
}

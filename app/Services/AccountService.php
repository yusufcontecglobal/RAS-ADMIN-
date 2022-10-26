<?php

namespace App\Services;

use App\Models\Application;
use App\Models\Corporate;
use App\Models\Individual;
use App\Models\Role;
use App\Models\TaxpayerType;
use App\Models\Wallet;
use App\Rules\PhoneNumber;
use App\User;
use App\Services\EmailUtils;
use App\Services\TokenGenerator;
use DateTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class AccountService
{
    /**
     * create corporate and user account for the corporate
     */
    public function createUserAndCorporate(Request $request, $roleId)
    {
        $failure = false;
        $error = null;
        $message = '';
        $mailFailure = false;
        $data = [];

        $isRevenueUser = false;
        $emailSupplied = true;
        $corporatesToEmail = [];

        $createdByAppId = $request->application_id;
        $application = Application::where('unique_name', Application::UNIQUE_NAME_CORPORATE)->first();
        $request->merge([
            'application_id' => $application->id,
        ]);

        if (Auth::check()) { // admin user
            $user = User::find(auth()->id());

            $isRevenueUser = $user->actingForRevenue();
            $createdByAppId = $user->application_id;

            if (!$request->tax_office_id && $user->actingForRevenue()) {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id
                ]);
            }
        }

        if (!$request->email && $isRevenueUser) {
            $date = new DateTime();
            $email = "cmp" . $date->getTimestamp() . "@example." . TokenGenerator::randStr(5) . ".com";
            $request->merge([
                'email' => $email,
            ]);

            $emailSupplied = false;
        }

        $corporateRules = [
            'email' => 'required|email|max:255|unique:corporates,email',
            'lga_code' => 'required|string|exists:states,lga_code',
            'cac_number' => 'nullable|required_without_all:tin,phone|string|max:255|unique:corporates,cac_number',
            'tin' => 'nullable|required_without_all:cac_number,phone|string|min:10|max:13|unique:corporates,tin',

            'company_name' => 'required|string|max:255',
            'phone' => ['required','unique:corporates,phone','required_without_all:cac_number,tin', new PhoneNumber],
            'phone_2' => ['nullable', new PhoneNumber],

            'email_2' => 'nullable|email|max:255',
            'industry_sector_id' => 'required|integer|exists:industry_sectors,id',
            'company_type_id' => 'required|integer|exists:company_types,id',
            // 'economic_activity_id' => 'nullable|integer|exists:economic_activities,id',
            'tax_office_id' => 'required|integer|exists:tax_offices,id',
            'contact_address' => 'required|string',

            'parent_taxpayer_id' => 'nullable|string|exists:corporates,taxpayer_id',
            // 'lga_code' => 'required|string|exists:states,lga_code',

        ];
        $messages = [
            'cac_number.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
            'tin.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
            'phone.required_without_all' => 'Please provide either CAC or JTB-TIN or Phone Number.',
            'tin.unique' => "The " . strtoupper(':attribute') . " has already been taken",
        ];

        $messages = array(
            'phone.unique' => 'The phone number has already been taken.',
        );
        $data = Validator::make($request->all(), $corporateRules, $messages)->validate();
        $userRules = [
            'taxpayer_type_id' => 'required|integer|max:255|exists:taxpayer_types,id',
            'role_id' => 'required|integer|min:1|exists:roles,id',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required','unique:corporates,phone', new PhoneNumber],
            'application_id' => 'required|integer|exists:applications,id',
            'tax_office_id' => 'required|integer|exists:tax_offices,id',
            'name' => 'required|string|max:255',
        ];

        $user = User::find(auth()->id());

        $request->merge([
            'role_id' => $roleId,
            'tax_office_id' => $request->tax_office_id
        ]);

        if (!$request->name) {
            $request->merge([
                'name' => $request->company_name
            ]);
        }

        $request->validate(array_merge($corporateRules, $userRules));
        $corporateData = $request->validate($corporateRules);
        $userInputData = $request->validate($userRules);

        try {
            // generate default password for user and merge to request data
            $defaultPassword = TokenGenerator::randStr(6);

            $userCreationData = array_merge($userInputData, [
                'activation_token' => bin2hex(random_bytes(60)),
                'password' => bcrypt($defaultPassword)
            ]);

            $user = null;
            $corporate = null;

            DB::beginTransaction();

            try {
                // merge taxpayer_id to data and create corporate
                $corporate = Corporate::create(array_merge($corporateData, [
                    'taxpayer_id' => TokenGenerator::makeTaxpayerId(true),
                    'has_valid_email' => $emailSupplied,
                    'created_by_app_id' => $createdByAppId,
                    'state_code' =>   $request->state_code ?? config('const.state_codes.nasarawa'),
                ]));

                $data['corporate'] = $corporate;

                // create wallet for corporate
                Wallet::create([
                    'corporate_id' => $corporate->id,
                ]);

                // create the user, merging the just created corporate id
                $user = User::create(array_merge($userCreationData, [
                    'corporate_id' => $corporate->id,
                    'has_valid_email' => $emailSupplied
                ]));

                $user->fresh();
                $data['user'] = $user;

                DB::commit();

                if($emailSupplied) {
                    $corporatesToEmail[] = [
                        'corporate' => $corporate,
                        'user' => $user,
                    ];
                }
                // dispatch((new \App\Jobs\SendEmailsToNewCorporates($corporatesToEmail))->delay(now()->addSeconds(5)));

            } catch (\Throwable $e) {
                DB::rollback();
                throw $e;
            }

            if (!$corporate || !$user) {
                if (!$user) $message .= 'Failed to create user. ';
                if (!$corporate) $message .= 'Failed to create corporate.';
                $failure = true;
            }

        } catch (Throwable $e) {
            $error = $e->getMessage();
            $failure = true;
            $message = 'Error has occured';
        }

        return [
            'failure' => $failure,
            'message' => $message,
            'mailFailure' => $mailFailure,
            'error' => $error,
            'data' => $data,
        ];
    }

    /**
     * create user account
     */
    public function createUserFromRequest(Request $request)
    {
        $failure = false;
        $error = null;
        $mailFailure = false;
        $message = '';
        $data = [];

        // rules for validation
        $userRules = [
            'taxpayer_type_id' => 'required|integer|max:255|exists:taxpayer_types,id',
            'role_id' => 'required|integer|min:1|exists:roles,id',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', new PhoneNumber],
            'application_id' => 'required|integer|exists:applications,id',
            // 'tax_office_id' => 'required|integer|exists:tax_offices,id',
            'tax_office_id' => ['required_unless:role_id,' . Role::EXECUTIVE_CHAIRMAN, 'nullable', 'integer', 'exists:tax_offices,id'],
            'name' => 'required|string|max:255',
        ];

        // validate and get the validated data
        $userInputData = $request->validate($userRules);
        $sendEmail=null;
        try {
            // generate default password for user and merge to request data
            $defaultPassword = TokenGenerator::randStr(6);

            $userCreationData = array_merge($userInputData, [
                'activation_token' => bin2hex(random_bytes(60)),
                'password' => bcrypt($defaultPassword)
            ]);

            $user = null;

            // put multiple related DB operations in transaction
            DB::beginTransaction();

            try {
                // create the user, merging corporate id
                if (auth()->user()->application->unique_name === Application::UNIQUE_NAME_CORPORATE && auth()->user()->corporate) {
                    $userCreationData['corporate_id'] = auth()->user()->corporate->id;
                }

                $user = User::create($userCreationData);

                $user->fresh();
                $data['user'] = $user;

                DB::commit();
            } catch (\Throwable $e) {
                DB::rollback();
                throw $e;
            }

            // This implementation need some changes as mail shooul not be sent from here
            if ($user) { // successfully created user
                $message = "User created successfully";
                /**
                 * I am commenting out this code for now since there is an observer doing this work of sending mail to a registered user
                 */
                // if($user->role->reference_id == 5) { // corporate manager
                    
                //     // $sendEmail = EmailUtils::sendEmail(
                //     //     config('mail.from.address'),
                //     //     $user->email,
                //     //     'account_confirmation',
                //     //     [
                //     //         'name' => $request->name,
                //     //         'link_login' => url('api/auth/signup/activate/' . $user->activation_token),
                //     //         'link_notification_options' =>  url(config('const.appHomeUrl')),
                //     //         'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                //     //         'image_1' => 'images/email/logo.jpg',
                //     //         'image_2' => 'images/email/banner.jpg',
                //     //         'image_3' => 'images/email/login.png'
                //     //     ]
                //     // );
                // } else { // other roles

                //     // // get redirect URL
                //     // if ($user->role_id <= 4 || $user->role_id == 10) { // admin roles
                //     //     $redirectUrl = url(config('const.adminAppHomeUrl'));
                //     // } else {
                //     //     $redirectUrl = url(config('const.appHomeUrl'));
                //     // }

                   
                //     // $sendEmail = EmailUtils::sendEmail(
                //     //     config('mail.from.address'),
                //     //     $user->email,
                //     //     'welcome_user',
                //     //     [
                //     //         'name' => $user->name,
                //     //         'password' => $defaultPassword,
                //     //         'role_name' => str_replace("_", " ", $user->role->display_name),
                //     //         'link_login' =>  $redirectUrl,
                //     //         'image_1' => 'images/email/logo.jpg',
                //     //         'image_2' => 'images/email/banner.jpg',
                //     //         'image_3' => 'images/email/visit-portal.png'
                //     //     ]
                //     // );
            
                // }

                // if (!$sendEmail || !$sendEmail['status']) {
                //     $mailFailure = true;
                //     $message = 'Failed to send sign up email.';
                //     $error = ($sendEmail && isset($sendEmail['message'])) ? $sendEmail['message'] : 'Something went wrong.';
                // }
            } else {
                if (!$user) $message .= 'Failed to create user. ';
                $failure = true;
            }
        }
        catch (Throwable $e) {
            $error = $e->getMessage();
            $failure = true;
            $message = 'Error has occured';
        }

        return [
            'failure' => $failure,
            'message' => $message,
            'mailFailure' => $mailFailure,
            'error' => $error,
            'data' => $data,
        ];
    }

    public function createUserAndIndividual(Request $request, $roleId, $forExistingUser = false)
    {
        $failure = false;
        $error = null;
        $message = '';
        $mailFailure = false;
        $data = [];

        $isRevenueUser = false;
        $emailSupplied = true;

        $createdByAppId = $request->application_id;
        $application = Application::where('unique_name', Application::UNIQUE_NAME_INDIVIDUAL)->first();
        $request->merge([
            'application_id' => $application->id,
        ]);

        if (Auth::check()) { // admin user
            $user = User::find(auth()->id());

            $isRevenueUser = $user->actingForRevenue();
            $createdByAppId = $user->application_id;

            if (!$request->tax_office_id && $user->actingForRevenue()) {
                $request->merge([
                    'tax_office_id' => $user->tax_office_id
                ]);
            }
        }

        if (!$request->email && $isRevenueUser) {
            $date = new DateTime();
            $email = "ind" . $date->getTimestamp() . "@example." . TokenGenerator::randStr(5) . ".com";
            $request->merge([
                'email' => $email,
            ]);

            $emailSupplied = false;
        }

        $individualRules = [
            'title' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'surname' => 'required|string|max:255',

            // 'lga_code' => 'required|string|exists:states,lga_code',

            'email' => 'nullable|email|max:255|unique:individuals,email',
            'tin' => 'nullable|string|min:10|max:13|unique:individuals,tin',
            'nin' => 'nullable|numeric|digits:11|unique:individuals,nin',
            'phone' =>  ['required','unique:individuals,phone', new PhoneNumber],
            'gender' => 'nullable|string|max:255',
            'nationality' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date_format:Y-m-d|before_or_equal:now',
            'marital_status' => 'nullable|string|max:255',
            'occupation' => 'nullable|string|max:255',
            'tax_office_id' => 'required|integer|exists:tax_offices,id',
            'home_address' => 'required|string',
            'taxpayer_id' => 'required|string|unique:individuals,taxpayer_id',
            'parent_taxpayer_id' => 'nullable|string|exists:individuals,taxpayer_id',

            'zip_code' => 'required|string|exists:postalcodes,city',
            'lga_code' => 'required|string|exists:states,lga_code',

        ];

        $userRules = [
            'taxpayer_type_id' => 'required|integer|max:255|exists:taxpayer_types,id',
            'role_id' => 'required|integer|min:1|exists:roles,id',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' =>  ['required','unique:individuals,phone', new PhoneNumber],
            'application_id' => 'required|integer|exists:applications,id',
            'tax_office_id' => 'required|integer|exists:tax_offices,id',
            'name' => 'required|string|max:255',
        ];

        if($forExistingUser) {
            $individualRules = array_merge($individualRules, [
                'phone' => ['required', 'string'],
            ]);

            $userRules = array_merge($userRules, [
                'phone' => ['required', 'string'],
            ]);
        }

        $user = User::find(auth()->id());
        $taxpayerType = TaxpayerType::where('name', 'Individual')->first();

        $request->merge([
            'role_id' => $roleId,
            'tax_office_id' => $request->tax_office_id,
            'name' => $request->first_name . " " . $request->surname,
            'taxpayer_type_id' => $taxpayerType->id
        ]);

        $customValidationCols = [
            'bvn' => 'nullable|numeric|digits:11|unique:individuals,bvn',
        ];

        $individualDataCustomValidation = Validator::make($request->all(), $customValidationCols, [
            'bvn.unique' => 'A taxpayer with that '. strtoupper(':attribute').' already exist.',
            'bvn.required' => 'The '. strtoupper(':attribute').' field is required.',
        ])->validate();

        $messages = array(
            'phone.unique' => 'The phone number has already been taken.',
        );
        $individualDataValidation = Validator::make($request->all(), $individualRules, $messages)->validate();
        $individualData = array_merge($individualDataValidation, $individualDataCustomValidation);
        $userInputData = $request->validate($userRules);

        // generate default password for user and merge to request data
        $defaultPassword = TokenGenerator::randStr(6);

        $userCreationData = array_merge($userInputData, [
            'activation_token' => bin2hex(random_bytes(60)),
            'password' => bcrypt($defaultPassword)
        ]);

        $user = null;
        $individual = null;

        DB::beginTransaction();
        try {

            // merge taxpayer_id to data and create individual
            $individual = Individual::create(array_merge($individualData, [
                'has_valid_email' => $emailSupplied,
                'created_by_app_id' => $createdByAppId,
                'state_code' =>   $request->state_code ?? config('const.state_codes.nasarawa'),
            ]));

            $data['individual'] = $individual;

            // create wallet for individual
            Wallet::create([
                'individual_id' => $individual->id,
            ]);

            // create the user, merging the just created individual id

            $user = User::create(array_merge($userCreationData, [
                'individual_id' => $individual->id,
                'has_valid_email' => $emailSupplied
            ]));

            $data['user'] = $user;

            DB::commit();

            if (!$individual || !$user) {
                if (!$user) $message .= 'Failed to create user.';
                if (!$individual) $message .= 'Failed to create individual.';
                $failure = true;
            }
        }
        catch (ValidationException $e) {
                DB::rollBack();
                $responseMessage = 'Validation not passed.';
                $validationUtils = new ValidationUtils();
                return $validationUtils->validationErrorResponse($e, $request);
        }
        catch (Throwable $e) {
            $error = LogUtils::errorLog($e);
            $failure = true;
            $message = "An error occurred.";
        }

        return [
            'failure' => $failure,
            'message' => $message,
            'mailFailure' => $mailFailure,
            'error' => $error,
            'data' => $data,
            "emailSupplied" => $emailSupplied //to check if we shoul send an email to this individual
        ];
    }

    public static function getUserInstanceForIndividual(Individual $individual, $data): User {

        $authUser = User::find(auth()->id());
        $application = Application::where('unique_name', Application::UNIQUE_NAME_INDIVIDUAL)->first();
        $taxpayerType = TaxpayerType::where('name', 'Individual')->first();
        $role = Role::where('name', 'individual_user')->first();

        $defaultPassword = TokenGenerator::randStr(6);

        $userData = array_merge($data, [
            'role_id' => $role->id,
            'tax_office_id' => $authUser->tax_office_id,
            'name' => $data['first_name'] . ' ' . $data['surname'],
            'taxpayer_type_id' => $taxpayerType->id,
            'application_id' => $application->id,
            'activation_token' => bin2hex(random_bytes(60)),
            'password' => bcrypt($defaultPassword),
            'individual_id' => $individual->id,
            'has_valid_email' => true,
        ]);

        try {
            $user = new User($userData);
            //@TODO email users?
        } catch (Throwable $e) {
            $res = AppHttpUtils::responseStructure('Error creating user', false, null);
            write_log(LogUtils::getLogData(request(), $res, 'Create User via Upload Individuals'));

            return null;
        }

        return $user;
    }

    public static function getUserInstanceForCorporate(Corporate $corporate, $data): User {

        $authUser = User::find(auth()->id());
        $application = Application::where('unique_name', Application::UNIQUE_NAME_CORPORATE)->first();
        $taxpayerType = TaxpayerType::where('name', 'Individual')->first();
        $role = Role::where('name', 'corporate_manager')->first();

        $defaultPassword = TokenGenerator::randStr(6);

        $userData = array_merge($data, [
            'role_id' => $role->id,
            'tax_office_id' => $authUser->tax_office_id,
            'name' => $data['name'],
            'taxpayer_type_id' => $taxpayerType->id,
            'application_id' => $application->id,
            'activation_token' => bin2hex(random_bytes(60)),
            'password' => bcrypt($defaultPassword),
            'corporate_id' => $corporate->id,
            'has_valid_email' => false,
        ]);

        try {
            $user = new User($userData);
            //@TODO email users?
        } catch (Throwable $e) {
            $res = AppHttpUtils::responseStructure('Error creating user', false, null);
            write_log(LogUtils::getLogData(request(), $res, 'Create User via Upload Corporates'));

            return null;
        }

        return $user;
    }
}

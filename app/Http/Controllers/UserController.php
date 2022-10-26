<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\Corporate;
use App\Models\Role;
use App\Models\Timeline;
use App\Rules\PhoneNumber;
use App\User;
use App\Services\AppHttpUtils;
use App\Services\EmailUtils;
use App\Services\LogUtils;
use App\Services\AccountService;
use App\Services\TokenGenerator;
use App\Services\UserService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Handles CRUD operations for User model
 * emp
 */
class UserController extends Controller
{
    /**
     * get user collection
     *
     */
    public function index(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        // for this user type, get only information for their organization
        if ($user->actingForCorporate()) {
            $request->merge([
                'corporate_id' => $user->corporate_id,
                'tax_office_id' => $user->tax_office_id,
            ]);
        } elseif (!$user->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        // validations
        $userLikeData = $request->validate([
            'phone' => ['nullable', new PhoneNumber],
            'email' => 'nullable|email',
            'name' => 'nullable|string',
            'start_date' => 'nullable|date_format:Y-m-d|before:now',
            'end_date' => 'nullable|date_format:Y-m-d|before:now',
        ]);

        $userEqualsData = $request->validate([
            'tax_office_id' => 'nullable|integer|exists:tax_offices,id',
            'application_id' => 'nullable|integer|exists:applications,id',
            'corporate_id' => 'nullable|integer|exists:corporates,id',
            'taxpayer_type_id' => 'nullable|integer|exists:taxpayer_types,id',
            'role_id' => 'nullable|integer|exists:roles,id',
        ]);

        try {

            // query filters

            $query = [];

            foreach ($userEqualsData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    [$safeTableCol, '=', $userInput],
                ]);
            }

            foreach ($userLikeData as $safeTableCol => $userInput) {

                if ($userInput === null) continue;

                $query = array_merge($query, [
                    [$safeTableCol, 'LIKE', '%' . $userInput . '%',]
                ]);
            }

            // date filter

            $dateQuery = [];
            if ($request->start_date && $request->end_date) {
                $dateStart = Carbon::parse($request->start_date)->startOfDay()->format('Y-m-d H:m:s');
                $dateEnd = Carbon::parse($request->end_date)->endOfDay()->format('Y-m-d H:m:s');
                $dateQuery = [
                    ['updated_at', '>=', $dateStart],
                    ['updated_at', '<=', $dateEnd],
                ];
            }

            // get data

            $users = User::where($dateQuery)->where($query);

            if ($request->per_page) {
                $users = $users->latest()->paginate((int)$request->per_page);
                $responseData = $users;
            } else {
                $users = $users->latest()->get();
                $responseData = [];
                $responseData['data'] = $users;
            }

            $status = true;
            $responseMessage = 'Query OK.';
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Users'));

        return response()->json($res);
    }

    /**
     *
     * get the resource matching the id in the request
     *
     */
    public function show(Request $request, $id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $authenticatedUser = User::find(auth()->id());
            $user = User::where('id', $id)->with('taxOffice:id,name')->first();

            if (!$user) {
                $responseMessage = 'No such user';
            } elseif ((!$authenticatedUser->hasRole('revenue_super_admin') && !$user->hasRole('executive_chairman')) && $authenticatedUser->actingForRevenue() && $user->tax_office_id != $authenticatedUser->tax_office_id) {
                $responseMessage = 'The user does not belong to your tax office or an organization under your tax office.';
            } elseif ($authenticatedUser->actingForCorporate() && (!$user->corporate_id || $user->corporate_id != $authenticatedUser->corporate_id)) {
                $responseMessage = 'The user does not belong to your organization.';
            } else {
                $user->role;
                $responseData = $user;
                $responseMessage = 'Query ok';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get All Users'));

        return response()->json($res);
    }

    /**
     * Create user
     */
    public function store(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        $user = User::find(auth()->id());

        if (!$user->hasRole('revenue_super_admin') ) {
            $request->merge([
                'tax_office_id' => $user->tax_office_id,
            ]);
        }

        $request->merge([
            'application_id' => $user->application_id,
        ]);

        // validation
        $request->validate(User::createRules());

        // check conditions for creating user
        // $userTakingAction = User::find(auth()->id());
        $role = Role::where('reference_id', $request->role_id)->first();

        $cantCreate = $this->canCreateUser($role, $request);

        if ($cantCreate['passes']) {
            $res = AppHttpUtils::responseStructure($cantCreate['message'], $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create User'));

            return response()->json($res);
        }

        if ($request->role_id == Role::EXECUTIVE_CHAIRMAN && User::where('role_id', Role::EXECUTIVE_CHAIRMAN)->exists()) {

            $res = AppHttpUtils::responseStructure('A user with the role of executive chairman already exist in the system.', $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Create User'));

            return response()->json($res);
        }

        $signUpUtils = new AccountService();
        $res = $signUpUtils->createUserFromRequest($request);

        if ($res['failure']) {
            $responseMessage = $res['message'];
            $error = $res['error'];
            $status = false;
        } else {
            if ($res['mailFailure']) {
                $responseMessage = 'Account created. ' . $res['message'];
            } else {
                $responseMessage = 'Account created.';
            }
            $status = true;
            $responseData = $res['data'];
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Sign Up'));

        return response()->json($res);
    }

    /**
     *
     * update user
     */
    public function update(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        // validate id of user to edit
        $request->validate([
            'id' => 'required|integer|exists:users,id',
            'role_id' => 'nullable|integer|min:1|exists:roles,id',
        ]);

        $shouldReturn = false;
        // get the user to edit
        $userToEdit = User::find($request->id);

        $userDoingEditing = User::find(auth()->id());

        if (!$userToEdit) {
            $responseMessage = 'No such user';
            $shouldReturn = true;
        }

        if ($userDoingEditing->actingForCorporate() && $userDoingEditing->corporate_id !== $userToEdit->corporate_id) {
            $responseMessage = 'You cannot edit a user that is not in your organization.';
            $shouldReturn = true;
        }

        if ($userDoingEditing->application_id !== $userToEdit->application_id) {
            $responseMessage = 'User at ' . $userDoingEditing->application->name . ' cannot edit a user at ' . $userToEdit->application->name . ', since they do not belong to the same platform.';
            $shouldReturn = true;
        }

        if ($shouldReturn) {
            $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
            write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update User'));
            return response()->json($res);
        }

        // who want to edit this user...
        // does the person have the permissions
        $this->authorize('update', $userToEdit);

        $rules = [
            // @TODO should there be email confirmation process?
            // 'email' => 'nullable|email|max:255|unique:users,email,' . $userToEdit->id,
            'phone' => ['nullable', new PhoneNumber],
            'active' => 'boolean',
            'profile_image' => 'nullable|string',
            "name" => "nullable|string",
        ];

        if (
            $userDoingEditing->id != $userToEdit->id ||
            ($request->role_id && $request->role_id > 0 && $userToEdit->role_id !== $request->role_id)
        ) {
            $rules = array_merge($rules, [
                'role_id' => 'nullable|integer|exists:roles,reference_id',
            ]);
        }

        // validate input
        $validatedData = $request->validate($rules);

        // @TODO can assign role_id like this?
        if ($request->role_id) {
            $request->role_id = (int) $request->role_id;
            $validatedData['role_id'] = (int) $request->role_id;
        }

        try {

            // role will exist if request has valid role id
            if ($request->role_id) {
                $validatedData['role_id'] = $request->role_id;

                // check if conditions for this edit passes
                $cantUpdate = $this->cannotSetRole($userToEdit, $request, $request->role_id);
                if ($cantUpdate['passes']) {
                    $res = AppHttpUtils::responseStructure($cantUpdate['message'], $status, $responseData);
                    write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update User'));

                    return response()->json($res);
                }
            }

            $userToEdit->update($validatedData);

            // invalidate all user token if user is to be set to inactive
            // check for active vs inactive
            if ($request->has('active') && auth()->id() != $userToEdit->id && ($request->active === true ||
                $request->active == 1 ||
                $request->active == "1" ||
                $request->active === false ||
                $request->active === 0 ||
                $request->active === "0")) {

                $userToEdit->active = $request->active;

                if (!$userToEdit->email_verified_at) {
                    $userToEdit->email_verified_at = now();
                }

                // if inactive, invalidate all token
                if ($request->active === false || $request->active === 0) {
                    $userTokens = $userToEdit->tokens;
                    if ($userTokens) {
                        foreach ($userTokens as $token) {
                            $token->revoke();
                        }
                    }
                }

                $userToEdit->save();
            }

            $responseData = $userToEdit->fresh();
            Timeline::create([
                'title' => auth()->user()->name . ' updated user',
                'user_id' => auth()->id(),
                'corporate_id' => $userToEdit->corporate_id,
                'tax_office_id' => auth()->user()->tax_office_id,

                'role_id' => auth()->user()->role_id,
                'application_id' => auth()->user()->application_id,
            ]);
            $responseMessage = 'User updated successfully.';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = 'Error has occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update User'));

        return response()->json($res);
    }

    private function canCreateUser(Role $role, Request $request): array
    {
        $cannotAddNewUser = true;
        $responseMessage = 'It seems you dont have the right permissions to create user with role ' . $role->display_name;

        $assigneableRoles = $this->getAssigneableRoles();

        if (!$role || !in_array($role->reference_id, $assigneableRoles)) {
            return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        } else {
            $cannotAddNewUser = false;
            $responseMessage = 'Proceed.';
        }
        // if (!$role || $role->reference_id < 1 || $role->reference_id > 7) {
        //     return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        // }

        $usersCount = User::where([
            'corporate_id' => $request->corporate_id,
            'role_id' => $role->reference_id,
        ])->count();

        $currentUserRole = auth()->user()->role_id;
        $user = User::find(auth()->id());

        // Get current logged in user role
        $roleUser = DB::table('users')
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->where(['roles.name' => 'revenue_super_admin', 'roles.id' => $currentUserRole])
            ->first();

        if ($user->actingForCorporate() && $request->tax_office_id != $user->tax_office_id) {
            $responseMessage = 'Tax office should be same as yours.';
            return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        }



        // Check if logged in user has revenue_super_admin role, if yes, create user
        if ($role->application_id !== $user->application_id && !$roleUser) {
            $responseMessage = 'User with application id ' . $user->application_id . ' cannot create role with application id ' . $role->application_id;
            return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        }

        if ($user->actingForCorporate() && $role->name === 'corporate_manager') {
            $responseMessage = 'There can only be one manager per company';
            return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        }

        if ($user->actingForCorporate() && $role->name === "corporate_editor" && $usersCount > 1) {
            $responseMessage = 'There can only be TWO Editors per company.';
            return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        }

        if ($user->actingForCorporate() && $role->name === "corporate_viewer" && $usersCount > 0) {
            $responseMessage = 'There can only be ONE Viewer per company.';
            return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        }

        if ($user->hasRole('revenue_super_admin') && $role->name === 'revenue_manager') {
            $cannotAddNewUser = false;
            return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        }

        if ($user->hasRole('revenue_manager') && ($role->name === 'revenue_editor' || $role->name === 'revenue_viewer')) {
            $cannotAddNewUser = false;
            return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        }

        if ($user->hasRole('corporate_manager') && ($role->name === 'corporate_editor' || $role->name === 'corporate_viewer')) {
            $cannotAddNewUser = false;
            return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
        }

        return ['passes' => $cannotAddNewUser, 'message' => $responseMessage];
    }

    public function getAssigneableRoles(): array
    {
        return [Role::REVENU_SUPER_ADMIN, Role::REVENU_MANAGER, Role::REVENU_EDITOR, Role::REVENU_VIEWER, Role::CORPORATE_MANAGER, Role::CORPORATE_EDITOR, Role::CORPORATE_VIEWER, Role::EXECUTIVE_CHAIRMAN];
    }

    private function cannotSetRole(User $userToEdit, Request $request, $roleRefId)
    {

        $cannotSetRole = true;
        $responseMessage = '';

        $userDoingEditing = User::find(auth()->id());

        // is valid role?

        $roleOfInterest = null;
        $roles = Role::all();
        foreach ($roles as $dbRole) {
            if ($dbRole->reference_id === $roleRefId) {
                $roleOfInterest = $dbRole;
                break;
            }
        }

        if (!$roleOfInterest) {
            $responseMessage = 'There is no such role.';
            return ['passes' => $cannotSetRole, 'message' => $responseMessage];
        }

        if (!$roleOfInterest || $roleOfInterest->reference_id < 1 || $roleOfInterest->reference_id > 7 || $roleOfInterest->reference_id <= $userDoingEditing->role->reference_id) {
            $responseMessage = 'You cannot assign that role.';
            return ['passes' => $cannotSetRole, 'message' => $responseMessage];
        }

        // same role
        if ($userToEdit->role->reference_id === $roleOfInterest->reference_id) {
            return ['passes' => false, 'message' => "Same users, same role"];
        }

        // user count for role
        $usersCount = User::where([
            'corporate_id' => auth()->user()->corporate_id,
            'role_id' => $roleRefId,
        ])->count();

        if ($roleOfInterest->application_id !== $userDoingEditing->application_id) {
            $responseMessage = 'User from ' . $userDoingEditing->application->name . ' cannot assign role that belong to users at ' . $roleOfInterest->application->name;

            return ['passes' => $cannotSetRole, 'message' => $responseMessage];
        }

        if ($userToEdit->id === $userDoingEditing->id && $userToEdit->role_id != $request->role_id) {
            $responseMessage = 'You cannot change your own role.';
            return ['passes' => $cannotSetRole, 'message' => $responseMessage];
        }

        if ($roleOfInterest->name === 'revenue_super_admin') {
            $responseMessage = 'You cannot assign the super admin role.';
            return ['passes' => $cannotSetRole, 'message' => $responseMessage];
        }

        if ($roleOfInterest->name === 'corporate_manager') {
            $responseMessage = 'There can only be ONE Manager per company.';
            return ['passes' => $cannotSetRole, 'message' => $responseMessage];
        }

        if ($roleOfInterest->name === "corporate_editor" && $usersCount > 1) {
            $responseMessage = 'There can only be TWO Editors per company.';
            return ['passes' => $cannotSetRole, 'message' => $responseMessage];
        }

        if ($roleOfInterest->name === "corporate_viewer" && $usersCount > 0) {
            $responseMessage = 'There can only be ONE Viewer per company.';
            return ['passes' => $cannotSetRole, 'message' => $responseMessage];
        }

        $cannotSetRole = false;
        return ['passes' => $cannotSetRole, 'message' => $responseMessage];
    }

    public function getAllOfficeManagerUser(Request $request)
    {
        $response = null;
        $responseMessage = null;
        $status = false;
        $error = null;

        try {


            $response = DB::table('users')
                ->select(
                    'users.id',
                    'users.email',
                    'users.phone',
                    'users.taxpayer_type_id',
                    'users.active',
                    'users.profile_image',
                    'users.role_id',
                    'users.tax_office_id',
                    'users.corporate_id',
                    'users.application_id',
                    'roles.name as role_name',
                    'roles.status'
                )
                ->join('roles', 'users.role_id', '=', 'roles.id')
                ->where('roles.name', 'revenue_manager');

            if ($request->has('status')) {
                $response->where('roles.status', 'LIKE', $request->status);
            }
            if ($request->has('application_id')) {
                $response->where('users.application_id', 'LIKE', $request->application_id);
            }
            if ($request->has('active')) {
                $response->where('users.active', 'LIKE', $request->active);
            }
            if ($request->has('phone')) {
                $response->where('users.phone', 'LIKE', $request->phone);
            }
            if ($request->has('email')) {
                $response->where('users.email', 'LIKE', $request->email);
            }
            if ($request->has('tax_office_id')) {
                $response->where('users.tax_office_id', 'LIKE', $request->tax_office_id);
            }

            if ($response->count() > 0) {

                $status = true;
                $response = $response->paginate($request->has('per_page') ? (int)$request->per_page : $response->count());
                $responseMessage = "ok";
            } else {
                $response = null;
                $responseMessage = "Not found";
            }
        } catch (Throwable $e) {
            $responseMessage = 'An error occurred';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'View All Revenue Manger'));

        return response()->json($res);
    }

    public function getSingleOfficeManagerDetails(Request $request, $id)
    {
        $response = null;
        $responseMessage = null;
        $status = null;
        $error = null;

        try {

            $response = DB::table('users')
                ->select('users.id', 'users.email', 'users.phone', 'users.taxpayer_type_id', 'users.active', 'users.profile_image', 'users.role_id', 'users.tax_office_id', 'users.corporate_id', 'users.application_id', 'roles.name as role_name', 'roles.status as role_status')
                ->join('roles', 'users.role_id', '=', 'roles.id')
                ->where(['users.id' => $id, 'roles.name' => 'revenue_manager'])
                ->first();
            if ($response) {
                $status = true;
                $responseMessage = "ok";
            } else {
                $response = "failure";
                $status = false;
                $responseMessage = "Not found";
            }
        } catch (Throwable $e) {
            $responseMessage = 'An error occured.';
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Single Revenue Manager'));

        return response()->json($res);
    }

    public function deleteUser(Request $request, $id)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $response = User::where('id', $id);
            $userToEdit = User::find($request->id);

            if (!$response) {
                $responseMessage = 'User does not exist';
            } else {
                $response->delete();
                Timeline::create([
                    'title' => auth()->user()->name . ' deleted user',
                    'user_id' => auth()->id(),
                    'corporate_id' => $userToEdit->corporate_id,
                    'tax_office_id' => auth()->user()->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);
                $responseMessage = 'User deleted successfully';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Delete Revenue Manager'));

        return response()->json($res);
    }

    public function deleteRevenueManager(Request $request, $id)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $userToEdit = User::find($request->id);

            $revenueManager = DB::table('users')
                ->join('roles', 'users.role_id', '=', 'roles.id')
                ->where(['users.id' => $id, 'roles.name' => 'revenue_manager']);

            if (!$revenueManager->first()) {
                $responseMessage = 'Revenue manager does not exist';
            } else {
                $revenueManager->delete();
                Timeline::create([
                    'title' => auth()->user()->name . ' deleted revenue manager',
                    'user_id' => auth()->id(),
                    'corporate_id' => $userToEdit->corporate_id,
                    'tax_office_id' => auth()->user()->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);
                $responseMessage = 'Revenue manager deleted';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Delete Revenue Manager'));

        return response()->json($res);
    }

    public function getUsersUnverifiedEmail(Request $request)
    {
        $responseData = null;
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $responseData = User::where('has_valid_email', false)->paginate($request->has('per_page') ? (int)$request->per_page : 20);

            $responseMessage = 'Query ok';
            $status = true;
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $responseData);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Users With Unverified Email'));

        return response()->json($res);
    }

    public function getSingleUnverifiedEmail(Request $request, $id)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        try {

            $data = Corporate::where(['has_valid_email' => false, 'id' => $id])->first();

            if (!$data) {
                $responseMessage = "Corporate email already verified";
            } else {
                $responseMessage = 'Query ok';
                $status = true;
                $response = $data;
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Get Single Corporate With Unverified Email'));

        return response()->json($res);
    }

    public function updateUserAndCorporateEmail(Request $request)
    {
        $response = "failure";
        $error = null;
        $status = false;
        $responseMessage = '';

        $request->validate([
            'corporate_id' => 'required|integer|exists:users,corporate_id',
            'email' => 'required|email|unique:users,email'
        ]);

        try {

            $user = User::where('corporate_id', $request->corporate_id)->first();
            $loggedInuser = User::find(auth()->id());

            $corporate = Corporate::where('id', $request->corporate_id)->first();

            if ($loggedInuser->actingForRevenue() && $loggedInuser->tax_office_id != $corporate->tax_office_id) {
                $responseMessage = "This corporate is not under your tax office";
            } else {

                // create default password
                $password = TokenGenerator::randStr(6);
                $user->password = bcrypt($password);
                $user->activation_token = bin2hex(random_bytes(60));
                $user->email = $request->email;
                $user->has_valid_email = true;
                $user->save();

                $corporate->email = $request->email;
                $corporate->has_valid_email = true;
                $corporate->save();

                // $name = '';
                if ($corporate) {
                    $name = $corporate->company_name;
                }

                // email the password
                $sendEmail = EmailUtils::sendEmail(
                    config('mail.from.address'),
                    $request->email,
                    'signup',
                    [
                        'name' => $name,
                        'password' => $password,
                        'taxpayer_id' => $corporate->taxpayer_id,
                        'link_login' => url('api/auth/signup/activate/' . $user->activation_token),

                        'link_notification_options' =>  url(config('const.appHomeUrl')),
                        'link_unsubscribe' =>  url(config('const.appHomeUrl')),
                        'image_1' => 'images/email/logo.jpg',
                        'image_2' => 'images/email/banner.jpg',
                        'image_3' => 'images/email/login.png'
                    ]
                );

                if (!$sendEmail || !$sendEmail['status']) {
                    $responseMessage = 'Failed to send email';
                    if (isset($sendEmail['message'])) {
                        $error = $sendEmail['message'];
                    }
                } else {
                    $responseMessage = 'Default password sent to email';
                    $status = true;
                }

                Timeline::create([
                    'title' => auth()->user()->name . ' updated email',
                    'user_id' => auth()->id(),
                    'corporate_id' => $corporate->id,
                    'tax_office_id' => auth()->user()->tax_office_id,

                    'role_id' => auth()->user()->role_id,
                    'application_id' => auth()->user()->application_id,
                ]);

                $response = "success";
                $responseMessage = 'Email Updated successfully';
                $status = true;
            }
        } catch (Throwable $e) {
            $responseMessage = "An error occurred";
            $error = LogUtils::errorLog($e);
        }

        $res = AppHttpUtils::responseStructure($responseMessage, $status, $response);
        write_log(LogUtils::getLogData($request, $error ? $error : $res, 'Update User and Corporate Email'));

        return response()->json($res);
    }

    private function uploadProfileImage(User $user, $image): ?string
    {

        $path = null;

        if (!$image) return $path;

        // delete old image if exists
        if ($user->profile_image && File::exists(public_path($user->profile_image))) {
            File::delete(public_path($user->profile_image));
        }

        // add new image
        $path = $image->storeAs(
            'images/users',
            'users_' . $user->id . '.' . $image->extension()
        );

        return $path;
    }

    public function userInformationForSelfportalUse(Request $request)
    {
        return UserService::userInformationForSelfportalUse($request);
    }
}

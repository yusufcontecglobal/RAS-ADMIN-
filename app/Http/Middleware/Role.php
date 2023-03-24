<?php

namespace App\Http\Middleware;

use App\Models\Role as ModelsRole;
use App\Models\UserAgent;
use App\User;
use App\Services\LogUtils;
use Closure;
use Illuminate\Support\Facades\Auth;

class Role
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next, $rolesDotSeparated)
    {
        // check that the user is authenticated
        if (!Auth::check()) {
            $res = [
                'status' => false,
                'response' => null,
                'message' => 'authentication required',
            ];

            // write to log
            write_log(LogUtils::getLogData($request, $res, 'authentication required'));

            return response()->json($res, 200);
        }

        // get the authenticated user
        $user = User::find(auth()->id());

        // force user to change default password
        if (!$user->changed_default_password) {
            $res = [
                'status' => false,
                'response' => null,
                'message' => 'Please change default password first',
            ];

            // write to log
            write_log(LogUtils::getLogData($request, $res, 'authentication required'));

            return response()->json($res, 200);
        }

        // extract the role required to access this route
        $roles = explode(".", $rolesDotSeparated);
        $userRole = $user->role->name;

        // allow request to proceed if user role meets the reuired roles
        if ($userRole) {
            foreach ($roles as $role) {
                if ($userRole === trim($role)) {
                    $roleOfInterest = ModelsRole::where('name', $role)->first();
                    if (!$roleOfInterest) { break; }

                    if($roleOfInterest->application_id === $user->application_id) {
                        return $next($request);
                    }

                    break;
                }
            }
        }

        // user does not have the role

        $res = [
            'status' => false,
            'response' => null,
            'message' => 'Action unauthorized for user with \'' . str_replace("_", " ", $userRole) . '\' role at ' . $user->application->name,
        ];

        // write to log
        write_log(LogUtils::getLogData($request, $res, 'unauthorized'));

        return response()->json($res, 200);
    }
}

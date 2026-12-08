<?php

namespace App\Http\Controllers;

use App\Http\Resources\LoginResource;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use stdClass;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "accountType" => "required|in:Administrator",
            "emailAddress" => "required|email",
            "password" => "required",
            "rememberMe" => "required|boolean",
            "fcmToken" => "nullable|string"
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            if (Auth::attempt([
                'email_address' => $request->input('emailAddress'),
                'password' => $request->input('password'),
            ], $request->input("rememberMe"))) {
                // Creating User Object
                $user = User::where([
                    "id" => Auth::user()->id,
                    'role_id' => Role::where('title', $request->input('accountType'))->first()->id,
                    "status" => 'approved',
                ])->first();
                if ($user) {
                    // Update FPM Token
                    if ($request->exists("fcmToken")) {
                        $user->fcm_token = $request->input("fcmToken");
                        $user->save();
                    }
                    // Generate Token For Auth
                    $_token = $user->createToken(env("APP_NAME", "Laravel Project"))->accessToken;
                    // Creating Object For Login Result
                    $data = new stdClass();
                    $data->_token = $_token;
                    $data->user = $user;
                    return response()->json([
                        "message" => "Login Successful",
                        "data" => new LoginResource($data)
                    ]);
                }
            }
            return response()->json([
                "message" => "Unauthorized. Please Provide Correct Credentials Or Activate Your Account First.",
            ], 401);
        }
    }

    public function me()
    {
        return response()->json([
            "user" => new UserResource(Auth::user()),
        ]);
    }

    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            "oldPassword" => "required|string",
            "newPassword" => "required|string|min:8",
            "confirmPassword" => "required|string|same:newPassword",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => str_replace(".", "", implode(", ", $validator->messages()->all())),
                'errors' => $validator->errors()
            ], 400);
        } else {
            // Check If Old Password Matches
            if (!(Hash::check($request->input("oldPassword"), Auth::user()->password))) {
                return response()->json([
                    "message" => "Your Current Password Does Not Matches With The Password You Provided",
                ], 400);
            }
            // Check If Old And New Password Wasn't Same
            if (strcmp($request->input("oldPassword"), $request->input("newPassword")) === 0) {
                return response()->json([
                    "message" => "New Password Cannot Be Same As Your Current Password. Please Choose A Different Password",
                ], 400);
            }
            // Change Password
            $user = Auth::user();
            $user->password = Hash::make($request->input("newPassword"));
            $user->save();
            return response()->json([
                "message" => "Password Changed Successfully",
            ]);
        }
    }

    public function logout()
    {
        $user = Auth::user()->token();
        $user->revoke();
        return response()->json([
            "message" => "Logout Successful",
        ]);
    }
}

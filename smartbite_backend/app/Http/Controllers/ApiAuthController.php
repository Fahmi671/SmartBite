<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// Login and logout for the mobile app (waiters and kitchen staff).
class ApiAuthController extends Controller
{
    // Checks the User ID and password, then gives the phone a token that proves who is logged in.
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'user_id' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::find($credentials['user_id']);

        if (! $user
            || ! in_array($user->User_Role, ['Waiter', 'KitchenStaff'])
            || ! Hash::check($credentials['password'], $user->User_Password)
        ) {
            return response()->json(['message' => 'Invalid User ID or Password'], 401);
        }

        if ($user->User_Status === 'Resigned') {
            return response()->json(['message' => 'Account has been deactivated'], 403);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        return response()->json([
            'token' => $token,
            'role' => $user->User_Role,
            'employment_type' => $user->waiter?->EmploymentType,
            'user' => $user->withoutRelations(),
        ]);
    }

    // Deletes the token, so the phone must log in again.
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Login and logout for the manager website.
class AuthController extends Controller
{
    // Only an active manager with the correct password can enter.
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'user_id' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = \App\Models\User::find($credentials['user_id']);

        if (! $user || $user->User_Role !== 'Manager') {
            return back()->withErrors(['user_id' => 'Invalid User ID or Password']);
        }

        if ($user->User_Status === 'Resigned') {
            return back()->withErrors(['user_id' => 'Account has been deactivated']);
        }

        if (! Auth::attempt(['User_ID' => $credentials['user_id'], 'password' => $credentials['password']])) {
            return back()->withErrors(['user_id' => 'Invalid User ID or Password']);
        }

        $request->session()->regenerate();

        return redirect('/dashboard');
    }

    // Ends the session and returns to the login page.
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials)) {
            Log::warning('auth.login_failed', ['ip' => $request->ip()]);   // no email, no password

            // One message for "unknown email" and "wrong password": never reveal which emails exist
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        $request->session()->regenerate();      // new session id after login (stops session fixation)
        Log::info('auth.login', ['user_id' => Auth::id()]);

        return redirect()->intended(route('explorer'));
    }

    public function destroy(Request $request)
    {
        $userId = Auth::id();

        Auth::logout();
        $request->session()->invalidate();      // destroy the old session data
        $request->session()->regenerateToken(); // new CSRF token
        Log::info('auth.logout', ['user_id' => $userId]);

        return redirect()->route('events.index');
    }
}

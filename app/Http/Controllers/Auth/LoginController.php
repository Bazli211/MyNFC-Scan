<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $identifier = $validated['identifier'];
        $password = $validated['password'];
        $rateKey = 'login:'.hash('sha256', Str::lower($identifier).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages([
                'identifier' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($rateKey)]),
            ])->status(429);
        }

        $dashboards = [
            'matric_number' => 'student.dashboard',
            'staff_id' => 'police.dashboard',
        ];

        foreach ($dashboards as $column => $dashboard) {
            if (Auth::attempt([$column => $identifier, 'password' => $password], $request->boolean('remember'))) {
                RateLimiter::clear($rateKey);
                $request->session()->regenerate();

                return redirect()->route($dashboard);
            }
        }

        RateLimiter::hit($rateKey, 60);

        return back()->withErrors([
            'identifier' => __('auth.failed'),
        ])->withInput(['identifier' => $identifier]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

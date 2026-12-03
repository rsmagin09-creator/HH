<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    // A1a / A1b
    public function login(Request $request)
    {
        $credentials = [
            'email' => (string) $request->input('email'),
            'password' => (string) $request->input('password'),
        ];

        // Ищется только в таблице organizers — данные участника не подойдут
        if ($credentials['email'] !== '' && $credentials['password'] !== '' && Auth::attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->route('events.index');
        }

        return back()
            ->withInput($request->only('email'))
            ->with('error', 'Email or password not correct');
    }

    // A1c
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}

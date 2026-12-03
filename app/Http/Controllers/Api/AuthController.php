<?php

namespace App\Http\Controllers\Api;

use App\Models\Attendee;
use Illuminate\Http\Request;

class AuthController extends ApiController
{
    // B3a — вход по фамилии + регистрационному коду
    public function login(Request $request)
    {
        $lastname = (string) $request->input('lastname', '');
        $code = (string) $request->input('registration_code', '');

        $attendee = ($lastname !== '' && $code !== '')
            ? Attendee::where('lastname', $lastname)->where('registration_code', $code)->first()
            : null;

        if (! $attendee) {
            return response()->json(['message' => 'Invalid login'], 401);
        }

        $attendee->login_token = md5($attendee->username);
        $attendee->save();

        return response()->json([
            'firstname' => $attendee->firstname,
            'lastname' => $attendee->lastname,
            'username' => $attendee->username,
            'email' => $attendee->email,
            'token' => $attendee->login_token,
        ]);
    }

    // B3b — выход: токен становится недействительным
    public function logout(Request $request)
    {
        $attendee = $this->attendeeFromToken($request);
        if (! $attendee) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $attendee->login_token = '';
        $attendee->save();

        return response()->json(['message' => 'Logout success']);
    }
}

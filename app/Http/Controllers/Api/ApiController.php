<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Http\Request;

abstract class ApiController extends Controller
{
    // Участник по токену ?token=... (токен = md5(username), действует до logout)
    protected function attendeeFromToken(Request $request): ?Attendee
    {
        $token = (string) $request->query('token', $request->input('token', ''));
        if ($token === '') {
            return null;
        }

        return Attendee::where('login_token', $token)->first();
    }

    protected function eventJson(Event $event): array
    {
        return [
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date,
            'organizer' => [
                'id' => $event->organizer->id,
                'name' => $event->organizer->name,
                'slug' => $event->organizer->slug,
            ],
        ];
    }
}

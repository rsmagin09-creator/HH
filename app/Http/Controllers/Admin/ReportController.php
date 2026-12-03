<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;

class ReportController extends Controller
{
    // A7a, A7b — заполняемость комнат
    public function index(Event $event)
    {
        $this->authorizeEvent($event);

        // talk: регистрация не нужна — приходят все участники мероприятия
        $eventRegistrations = $event->registrations()->count();

        $sessions = $event->sessionsQuery()
            ->with('room')
            ->withCount('sessionRegistrations')
            ->orderBy('start')
            ->get();

        $chart = $sessions->map(function ($s) use ($eventRegistrations) {
            $attendees = $s->type === 'workshop' ? $s->session_registrations_count : $eventRegistrations;

            return [
                'title' => $s->title,
                'capacity' => (int) $s->room->capacity,
                'attendees' => (int) $attendees,
                'over' => $attendees > $s->room->capacity,
            ];
        })->values();

        return view('reports.index', compact('event', 'chart'));
    }
}

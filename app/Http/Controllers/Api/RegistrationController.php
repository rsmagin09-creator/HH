<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\SessionRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationController extends ApiController
{
    // B4a — регистрация на мероприятие и покупка билета
    public function store(Request $request, string $organizerSlug, string $eventSlug)
    {
        $attendee = $this->attendeeFromToken($request);
        if (! $attendee) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (! $organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }
        $event = Event::where('organizer_id', $organizer->id)->where('slug', $eventSlug)->first();
        if (! $event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        // уже зарегистрирован на это мероприятие (любым билетом)?
        $already = Registration::where('attendee_id', $attendee->id)
            ->whereIn('ticket_id', $event->tickets()->select('id'))
            ->exists();
        if ($already) {
            return response()->json(['message' => 'User already registered'], 401);
        }

        // билет должен относиться к этому мероприятию и быть доступен (правила date / amount)
        $ticket = EventTicket::where('id', (int) $request->input('ticket_id'))
            ->where('event_id', $event->id)
            ->first();
        if (! $ticket || ! $ticket->isAvailable()) {
            return response()->json(['message' => 'Ticket is no longer available'], 401);
        }

        // сессии — только этого мероприятия
        $sessionIds = collect((array) $request->input('session_ids', []))
            ->map(fn ($id) => (int) $id)->unique()->values();
        $validSessionIds = $sessionIds->isEmpty()
            ? collect()
            : $event->sessionsQuery()->whereIn('id', $sessionIds)->orderBy('id')->pluck('id');

        DB::transaction(function () use ($attendee, $ticket, $validSessionIds) {
            $registration = Registration::create([
                'attendee_id' => $attendee->id,
                'ticket_id' => $ticket->id,
                'registration_time' => now()->format('Y-m-d H:i:s'),
            ]);
            foreach ($validSessionIds as $sid) {
                SessionRegistration::create(['registration_id' => $registration->id, 'session_id' => $sid]);
            }
        });

        return response()->json(['message' => 'Registration successful']);
    }

    // B4b — регистрации текущего участника, по id по возрастанию
    public function index(Request $request)
    {
        $attendee = $this->attendeeFromToken($request);
        if (! $attendee) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

        $registrations = Registration::where('attendee_id', $attendee->id)
            ->with(['ticket.event.organizer', 'sessionRegistrations'])
            ->orderBy('id')
            ->get();

        return response()->json([
            'registrations' => $registrations->map(fn ($r) => [
                'event' => $this->eventJson($r->ticket->event),
                'session_ids' => $r->sessionRegistrations->pluck('session_id')->sort()->values(),
            ])->values(),
        ]);
    }
}

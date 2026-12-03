<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Session;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    // A4a
    public function create(Event $event)
    {
        $this->authorizeEvent($event);
        $rooms = $this->roomsOf($event);

        return view('sessions.create', compact('event', 'rooms'));
    }

    // A4b, A4c
    public function store(Request $request, Event $event)
    {
        $this->authorizeEvent($event);

        $data = $this->validateSession($request, $event);
        Session::create($data);

        return redirect()->route('events.show', $event)->with('success', 'Session successfully created');
    }

    // A4d
    public function edit(Event $event, Session $session)
    {
        $this->authorizeEvent($event);
        $this->ensureBelongs($event, $session);
        $rooms = $this->roomsOf($event);

        return view('sessions.edit', compact('event', 'session', 'rooms'));
    }

    // A4e
    public function update(Request $request, Event $event, Session $session)
    {
        $this->authorizeEvent($event);
        $this->ensureBelongs($event, $session);

        $data = $this->validateSession($request, $event, $session);
        $session->update($data);

        return redirect()->route('events.show', $event)->with('success', 'Session successfully updated');
    }

    private function roomsOf(Event $event)
    {
        return $event->rooms()->with('channel')->orderBy('rooms.id')->get();
    }

    private function ensureBelongs(Event $event, Session $session): void
    {
        $belongs = $event->rooms()->where('rooms.id', $session->room_id)->exists();
        if (! $belongs) {
            abort(404);
        }
    }

    private function validateSession(Request $request, Event $event, ?Session $session = null): array
    {
        $roomIds = $event->rooms()->pluck('rooms.id')->all();

        $data = $request->validate([
            'type' => ['required', 'in:talk,workshop'],
            'title' => ['required', 'string', 'max:255'],
            'speaker' => ['required', 'string', 'max:45'],
            'room' => ['required', Rule::in($roomIds)],          // комната только из ЭТОГО события
            'cost' => ['nullable', 'numeric', 'min:0'],          // стоимость — единственное необязательное поле
            'start' => ['required', 'date_format:Y-m-d H:i'],
            'end' => ['required', 'date_format:Y-m-d H:i', 'after:start'],
            'description' => ['required', 'string'],
        ], [
            'type.required' => 'Type is required.',
            'title.required' => 'Title is required.',
            'speaker.required' => 'Speaker is required.',
            'room.required' => 'Room is required.',
            'room.in' => 'Room is required.',
            'cost.numeric' => 'Cost must be a number.',
            'start.required' => 'Start is required.',
            'start.date_format' => 'Start must have the format yyyy-mm-dd HH:MM.',
            'end.required' => 'End is required.',
            'end.date_format' => 'End must have the format yyyy-mm-dd HH:MM.',
            'end.after' => 'End must be after start.',
            'description.required' => 'Description is required.',
        ]);

        $start = Carbon::createFromFormat('Y-m-d H:i', $data['start'])->format('Y-m-d H:i:s');
        $end = Carbon::createFromFormat('Y-m-d H:i', $data['end'])->format('Y-m-d H:i:s');

        // A4c — в комнате не может быть двух сессий одновременно (интервалы пересекаются)
        $busy = Session::where('room_id', $data['room'])
            ->where('start', '<', $end)
            ->where('end', '>', $start)
            ->when($session, fn ($q) => $q->where('id', '!=', $session->id))
            ->exists();

        if ($busy) {
            throw ValidationException::withMessages(['room' => 'Room already booked during this time']);
        }

        return [
            'room_id' => $data['room'],
            'title' => $data['title'],
            'description' => $data['description'],
            'speaker' => $data['speaker'],
            'start' => $start,
            'end' => $end,
            'type' => $data['type'],
            'cost' => ($data['cost'] ?? '') === '' ? null : $data['cost'],
        ];
    }
}

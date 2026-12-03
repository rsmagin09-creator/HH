<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    // A2a — только события текущего организатора, по дате по возрастанию, с числом регистраций
    public function index()
    {
        $events = Event::where('organizer_id', Auth::id())
            ->withCount('registrations')
            ->orderBy('date')
            ->get();

        return view('events.index', compact('events'));
    }

    // A2b
    public function create()
    {
        return view('events.create');
    }

    // A2c, A2d, A2e
    public function store(Request $request)
    {
        $data = $this->validateEvent($request);
        $data['organizer_id'] = Auth::id();

        $event = Event::create($data);

        return redirect()->route('events.show', $event)->with('success', 'Event successfully created');
    }

    // A2h — детали: каналы, комнаты, сессии, билеты
    public function show(Event $event)
    {
        $this->authorizeEvent($event);

        $event->load(['tickets', 'channels.rooms.sessions']);

        $rooms = $event->rooms()->with('channel')->orderBy('rooms.id')->get();
        $sessions = $event->sessionsQuery()->with('room.channel')->orderBy('start')->get();

        return view('events.show', compact('event', 'rooms', 'sessions'));
    }

    // A2f
    public function edit(Event $event)
    {
        $this->authorizeEvent($event);

        return view('events.edit', compact('event'));
    }

    // A2g
    public function update(Request $request, Event $event)
    {
        $this->authorizeEvent($event);

        $event->update($this->validateEvent($request, $event));

        return redirect()->route('events.show', $event)->with('success', 'Event successfully updated');
    }

    private function validateEvent(Request $request, ?Event $event = null): array
    {
        $slugMsg = "Slug must not be empty and only contain a-z, 0-9 and '-'";

        return $request->validate([
            'name' => ['required', 'string', 'max:45'],
            'slug' => [
                'required', 'string', 'max:45', 'regex:/^[a-z0-9-]+$/',
                // slug уникален в рамках одного организатора
                Rule::unique('events', 'slug')
                    ->where('organizer_id', Auth::id())
                    ->ignore($event?->id),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
        ], [
            'name.required' => 'Name is required.',
            'slug.required' => $slugMsg,
            'slug.regex' => $slugMsg,
            'slug.unique' => 'Slug is already used',
            'date.required' => 'Date is required.',
            'date.date_format' => 'Date must have the format yyyy-mm-dd.',
        ]);
    }
}

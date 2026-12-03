<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoomController extends Controller
{
    // A6a
    public function create(Event $event)
    {
        $this->authorizeEvent($event);
        $channels = $event->channels()->orderBy('id')->get();

        return view('rooms.create', compact('event', 'channels'));
    }

    // A6b
    public function store(Request $request, Event $event)
    {
        $this->authorizeEvent($event);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:45'],
            // канал должен принадлежать ЭТОМУ событию
            'channel' => ['required', Rule::exists('channels', 'id')->where('event_id', $event->id)],
            'capacity' => ['required', 'integer', 'min:1'],
        ], [
            'name.required' => 'Name is required.',
            'channel.required' => 'Channel is required.',
            'channel.exists' => 'Channel is required.',
            'capacity.required' => 'Capacity is required.',
            'capacity.integer' => 'Capacity must be a number.',
            'capacity.min' => 'Capacity must be at least 1.',
        ]);

        Room::create([
            'channel_id' => $data['channel'],
            'name' => $data['name'],
            'capacity' => $data['capacity'],
        ]);

        return redirect()->route('events.show', $event)->with('success', 'Room successfully created');
    }
}

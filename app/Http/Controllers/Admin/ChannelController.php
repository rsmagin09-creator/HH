<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;

class ChannelController extends Controller
{
    // A5a
    public function create(Event $event)
    {
        $this->authorizeEvent($event);

        return view('channels.create', compact('event'));
    }

    // A5b
    public function store(Request $request, Event $event)
    {
        $this->authorizeEvent($event);

        $data = $request->validate(
            ['name' => ['required', 'string', 'max:45']],
            ['name.required' => 'Name is required.']
        );

        $event->channels()->create($data);

        return redirect()->route('events.show', $event)->with('success', 'Channel successfully created');
    }
}

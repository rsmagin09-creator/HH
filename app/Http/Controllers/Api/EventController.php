<?php

namespace App\Http\Controllers\Api;

use App\Models\Event;
use App\Models\Organizer;

class EventController extends ApiController
{
    // B1a — все предстоящие мероприятия всех организаторов, по дате по возрастанию
    public function index()
    {
        $events = Event::with('organizer')
            ->where('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->get();

        return response()->json([
            'events' => $events->map(fn ($e) => $this->eventJson($e))->values(),
        ]);
    }

    // B2a — подробная информация о мероприятии
    public function show(string $organizerSlug, string $eventSlug)
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (! $organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = Event::where('organizer_id', $organizer->id)->where('slug', $eventSlug)->first();
        if (! $event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $event->load([
            'channels' => fn ($q) => $q->orderBy('id'),
            'channels.rooms' => fn ($q) => $q->orderBy('id'),
            'channels.rooms.sessions' => fn ($q) => $q->orderBy('start'),
            'tickets' => fn ($q) => $q->orderBy('id'),
        ]);

        return response()->json([
            'id' => $event->id,
            'name' => $event->name,
            'slug' => $event->slug,
            'date' => $event->date,
            'channels' => $event->channels->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'rooms' => $c->rooms->map(fn ($r) => [
                    'id' => $r->id,
                    'name' => $r->name,
                    'sessions' => $r->sessions->map(fn ($s) => [
                        'id' => $s->id,
                        'title' => $s->title,
                        'description' => $s->description,
                        'speaker' => $s->speaker,
                        'start' => $s->start->format('Y-m-d H:i:s'),
                        'end' => $s->end->format('Y-m-d H:i:s'),
                        'type' => $s->type,
                        'cost' => $s->cost === null ? null : (float) $s->cost,
                    ])->values(),
                ])->values(),
            ])->values(),
            'tickets' => $event->tickets->map(fn ($t) => [
                'id' => $t->id,
                'name' => $t->name,
                'description' => $t->description(),
                'cost' => (float) $t->cost,
                'available' => $t->isAvailable(),
            ])->values(),
        ]);
    }
}

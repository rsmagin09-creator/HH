<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $table = 'events';
    public $timestamps = false;

    protected $fillable = ['organizer_id', 'name', 'slug', 'date'];

    public function organizer()
    {
        return $this->belongsTo(Organizer::class);
    }

    public function channels()
    {
        return $this->hasMany(Channel::class);
    }

    public function tickets()
    {
        return $this->hasMany(EventTicket::class);
    }

    // Комнаты события: events -> channels -> rooms
    public function rooms()
    {
        return $this->hasManyThrough(Room::class, Channel::class);
    }

    // Регистрации события: events -> event_tickets -> registrations
    public function registrations()
    {
        return $this->hasManyThrough(Registration::class, EventTicket::class, 'event_id', 'ticket_id');
    }

    public function ratings()
    {
        return $this->hasMany(EventRating::class);
    }

    // Все сессии события (через комнаты и каналы)
    public function sessionsQuery()
    {
        return Session::whereIn('room_id', $this->rooms()->select('rooms.id'));
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Сессия мероприятия (доклад talk или воркшоп workshop).
 * Не путать с HTTP-сессией Laravel.
 */
class Session extends Model
{
    protected $table = 'sessions';
    public $timestamps = false;

    protected $fillable = ['room_id', 'title', 'description', 'speaker', 'start', 'end', 'type', 'cost'];

    protected $casts = [
        'start' => 'datetime',
        'end' => 'datetime',
    ];

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function sessionRegistrations()
    {
        return $this->hasMany(SessionRegistration::class);
    }

    public function ratings()
    {
        return $this->hasMany(SessionRating::class);
    }
}

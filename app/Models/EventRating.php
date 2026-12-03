<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventRating extends Model
{
    protected $table = 'event_ratings';
    public $timestamps = false;

    protected $fillable = ['attendee_id', 'event_id', 'rating', 'comment', 'rated_at'];

    protected $casts = ['rated_at' => 'datetime', 'rating' => 'integer'];

    public function attendee()
    {
        return $this->belongsTo(Attendee::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}

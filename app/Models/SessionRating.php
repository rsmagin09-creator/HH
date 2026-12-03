<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionRating extends Model
{
    protected $table = 'session_ratings';
    public $timestamps = false;

    protected $fillable = ['attendee_id', 'session_id', 'rating', 'comment', 'rated_at'];

    protected $casts = ['rated_at' => 'datetime', 'rating' => 'integer'];

    public function attendee()
    {
        return $this->belongsTo(Attendee::class);
    }

    public function session()
    {
        return $this->belongsTo(Session::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $table = 'registrations';
    public $timestamps = false;

    protected $fillable = ['attendee_id', 'ticket_id', 'registration_time'];

    public function attendee()
    {
        return $this->belongsTo(Attendee::class);
    }

    public function ticket()
    {
        return $this->belongsTo(EventTicket::class, 'ticket_id');
    }

    public function sessionRegistrations()
    {
        return $this->hasMany(SessionRegistration::class);
    }
}

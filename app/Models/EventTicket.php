<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * Билет. special_validity хранится в JSON:
 *   NULL                                  — без ограничений
 *   {"type":"date","date":"2019-06-01"}   — продаётся до даты
 *   {"type":"amount","amount":50}         — ограниченное количество
 */
class EventTicket extends Model
{
    protected $table = 'event_tickets';
    public $timestamps = false;

    protected $fillable = ['event_id', 'name', 'cost', 'special_validity'];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class, 'ticket_id');
    }

    public function validity(): ?array
    {
        if (empty($this->special_validity)) {
            return null;
        }
        $v = json_decode($this->special_validity, true);

        return is_array($v) && isset($v['type']) ? $v : null;
    }

    // Описание билета по правилам задания
    public function description(): ?string
    {
        $v = $this->validity();
        if (! $v) {
            return null;
        }
        if ($v['type'] === 'date') {
            return 'Available until '.Carbon::parse($v['date'])->format('F j, Y');
        }
        if ($v['type'] === 'amount') {
            return $v['amount'].' tickets available';
        }

        return null;
    }

    // Можно ли ещё купить билет
    public function isAvailable(): bool
    {
        $v = $this->validity();
        if (! $v) {
            return true;
        }
        if ($v['type'] === 'date') {
            $until = Carbon::parse($v['date']);
            // если время не указано — билет доступен до конца этого дня
            if (strlen(trim($v['date'])) <= 10) {
                $until->endOfDay();
            }

            return Carbon::now()->lte($until);
        }
        if ($v['type'] === 'amount') {
            return $this->registrations()->count() < (int) $v['amount'];
        }

        return true;
    }
}

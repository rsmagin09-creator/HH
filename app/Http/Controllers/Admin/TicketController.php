<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    // A3a
    public function create(Event $event)
    {
        $this->authorizeEvent($event);

        return view('tickets.create', compact('event'));
    }

    // A3b — динамические цены: у билета может быть одно правило валидности (по дате или по количеству)
    public function store(Request $request, Event $event)
    {
        $this->authorizeEvent($event);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:45'],
            'cost' => ['required', 'numeric', 'min:0'],
            'special_validity' => ['nullable', 'in:amount,date'],
            'amount' => ['exclude_unless:special_validity,amount', 'required', 'integer', 'min:1'],
            'valid_until' => ['exclude_unless:special_validity,date', 'required', 'date'],
        ], [
            'name.required' => 'Name is required.',
            'cost.required' => 'Cost is required.',
            'cost.numeric' => 'Cost must be a number.',
            'amount.required' => 'Amount is required.',
            'amount.min' => 'Amount must be at least 1.',
            'valid_until.required' => 'Date is required.',
            'valid_until.date' => 'Date must have the format yyyy-mm-dd HH:MM.',
        ]);

        $validity = null;
        if (($data['special_validity'] ?? null) === 'amount') {
            $validity = json_encode(['type' => 'amount', 'amount' => (int) $data['amount']]);
        } elseif (($data['special_validity'] ?? null) === 'date') {
            $raw = trim($data['valid_until']);
            $date = strlen($raw) <= 10
                ? Carbon::parse($raw)->format('Y-m-d')
                : Carbon::parse($raw)->format('Y-m-d H:i');
            $validity = json_encode(['type' => 'date', 'date' => $date]);
        }

        $event->tickets()->create([
            'name' => $data['name'],
            'cost' => $data['cost'],
            'special_validity' => $validity,
        ]);

        return redirect()->route('events.show', $event)->with('success', 'Ticket successfully created');
    }
}

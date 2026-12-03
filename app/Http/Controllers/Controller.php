<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Support\Facades\Auth;

abstract class Controller
{
    /**
     * Мультитенантность: организатор работает только со СВОИМИ мероприятиями.
     * Если событие принадлежит другому организатору — 403.
     */
    protected function authorizeEvent(Event $event): void
    {
        if ((int) $event->organizer_id !== (int) Auth::id()) {
            abort(403, 'Access denied');
        }
    }
}

<?php

use App\Models\Channel;
use App\Models\EventTicket;
use App\Models\Room;
use App\Models\Session;

// Фича A3 — билеты

test('A3a форма создания билета', function () {
    $this->loginAs(1)->get(route('tickets.create', 1))->assertOk()->assertSee('Create new ticket')->assertSee('Save ticket');
});

test('A3b билет без ограничений', function () {
    $this->loginAs(1)->post(route('tickets.store', 1), [
        'name' => 'Student', 'cost' => '50', 'special_validity' => '', 'amount' => '0', 'valid_until' => '',
    ])->assertRedirect(route('events.show', 1))->assertSessionHas('success', 'Ticket successfully created');

    $t = EventTicket::where('name', 'Student')->first();
    expect($t->special_validity)->toBeNull()->and($t->description())->toBeNull();
});

test('A3b билет с ограничением по количеству', function () {
    $this->loginAs(1)->post(route('tickets.store', 1), [
        'name' => 'Limited', 'cost' => '300', 'special_validity' => 'amount', 'amount' => '30',
    ])->assertSessionHas('success', 'Ticket successfully created');

    $t = EventTicket::where('name', 'Limited')->first();
    expect(json_decode($t->special_validity, true))->toBe(['type' => 'amount', 'amount' => 30])
        ->and($t->description())->toBe('30 tickets available');
});

test('A3b билет с ограничением по дате', function () {
    $this->loginAs(1)->post(route('tickets.store', 1), [
        'name' => 'Early', 'cost' => '100', 'special_validity' => 'date', 'valid_until' => '2030-09-01',
    ])->assertSessionHas('success', 'Ticket successfully created');

    expect(EventTicket::where('name', 'Early')->first()->description())->toBe('Available until September 1, 2030');
});

test('A3b имя и стоимость обязательны', function () {
    $this->loginAs(1)->post(route('tickets.store', 1), ['name' => '', 'cost' => ''])
        ->assertSessionHasErrors(['name', 'cost']);
});

test('A3b для правила amount нужно количество, для date — дата', function () {
    $this->loginAs(1)->post(route('tickets.store', 1), ['name' => 'A', 'cost' => 1, 'special_validity' => 'amount', 'amount' => ''])
        ->assertSessionHasErrors('amount');
    $this->loginAs(1)->post(route('tickets.store', 1), ['name' => 'B', 'cost' => 1, 'special_validity' => 'date', 'valid_until' => ''])
        ->assertSessionHasErrors('valid_until');
});

// Фича A4 — сессии

function sessionData(array $override = []): array
{
    $day = now()->addYear()->format('Y-m-d');

    return array_merge([
        'type' => 'talk', 'title' => 'New talk', 'speaker' => 'John', 'room' => 1, 'cost' => '',
        'start' => "$day 13:00", 'end' => "$day 14:00", 'description' => 'Text',
    ], $override);
}

test('A4a форма создания сессии: только комнаты своего события', function () {
    $this->loginAs(1)->get(route('sessions.create', 1))->assertOk()
        ->assertSee('Create new session')
        ->assertSee('Room A / Main')
        ->assertDontSee('Other room');
});

test('A4b создание сессии (стоимость необязательна)', function () {
    $this->loginAs(1)->post(route('sessions.store', 1), sessionData())
        ->assertRedirect(route('events.show', 1))
        ->assertSessionHas('success', 'Session successfully created');

    $s = Session::where('title', 'New talk')->first();
    expect($s)->not->toBeNull()->and($s->cost)->toBeNull()->and($s->room_id)->toBe(1);
});

test('A4b все поля кроме стоимости обязательны', function () {
    $this->loginAs(1)->post(route('sessions.store', 1), [])
        ->assertSessionHasErrors(['type', 'title', 'speaker', 'room', 'start', 'end', 'description'])
        ->assertSessionDoesntHaveErrors('cost');
});

test('A4b конец должен быть позже начала', function () {
    $day = now()->addYear()->format('Y-m-d');
    $this->loginAs(1)->post(route('sessions.store', 1), sessionData(['start' => "$day 15:00", 'end' => "$day 14:00"]))
        ->assertSessionHasErrors('end');
});

test('A4c комната занята в это время', function (string $start, string $end) {
    $day = now()->addYear()->format('Y-m-d');
    $this->loginAs(1)->post(route('sessions.store', 1), sessionData(['start' => "$day $start", 'end' => "$day $end"]))
        ->assertSessionHasErrors(['room' => 'Room already booked during this time']);

    expect(Session::where('title', 'New talk')->exists())->toBeFalse();
})->with([
    'внутри' => ['09:15', '09:45'],
    'перекрывает начало' => ['08:30', '09:30'],
    'перекрывает конец' => ['09:30', '10:30'],
    'охватывает целиком' => ['08:00', '11:00'],
    'совпадает' => ['09:00', '10:00'],
]);

test('A4c сессия сразу после другой — можно', function () {
    $day = now()->addYear()->format('Y-m-d');
    $this->loginAs(1)->post(route('sessions.store', 1), sessionData(['start' => "$day 10:00", 'end' => "$day 11:00"]))
        ->assertSessionHasNoErrors();
});

test('A4c в другой комнате в то же время — можно', function () {
    $day = now()->addYear()->format('Y-m-d');
    $this->loginAs(1)->post(route('sessions.store', 1), sessionData(['room' => 2, 'start' => "$day 12:00", 'end' => "$day 12:30"]))
        ->assertSessionHasNoErrors();
});

test('A4 нельзя выбрать комнату чужого мероприятия', function () {
    $this->loginAs(1)->post(route('sessions.store', 1), sessionData(['room' => 3]))
        ->assertSessionHasErrors('room');
});

test('A4d форма редактирования заполнена', function () {
    $day = now()->addYear()->format('Y-m-d');
    $this->loginAs(1)->get(route('sessions.edit', [1, 1]))->assertOk()
        ->assertSee('Edit session')
        ->assertSee('value="Keynote"', false)
        ->assertSee("value=\"$day 09:00\"", false);
});

test('A4e обновление сессии (своё время не считается конфликтом)', function () {
    $day = now()->addYear()->format('Y-m-d');
    $this->loginAs(1)->put(route('sessions.update', [1, 1]), sessionData(['title' => 'Keynote 2', 'start' => "$day 09:00", 'end' => "$day 10:15"]))
        ->assertRedirect(route('events.show', 1))
        ->assertSessionHas('success', 'Session successfully updated');

    expect(Session::find(1)->title)->toBe('Keynote 2');
});

test('A4 сессия чужого события не редактируется через своё событие', function () {
    $this->loginAs(1)->get(route('sessions.edit', [1, 3]))->assertNotFound();
});

// Фича A5 — каналы

test('A5 создание канала', function () {
    $this->loginAs(1)->get(route('channels.create', 1))->assertOk()->assertSee('Create new channel');

    $this->post(route('channels.store', 1), ['name' => 'Side'])
        ->assertRedirect(route('events.show', 1))
        ->assertSessionHas('success', 'Channel successfully created');

    expect(Channel::where('name', 'Side')->first()->event_id)->toBe(1);
});

test('A5 имя канала обязательно', function () {
    $this->loginAs(1)->post(route('channels.store', 1), ['name' => ''])->assertSessionHasErrors('name');
});

// Фича A6 — комнаты

test('A6 создание комнаты', function () {
    $this->loginAs(1)->get(route('rooms.create', 1))->assertOk()->assertSee('Create new room')->assertDontSee('Other channel');

    $this->post(route('rooms.store', 1), ['name' => 'Room C', 'channel' => 1, 'capacity' => 80])
        ->assertRedirect(route('events.show', 1))
        ->assertSessionHas('success', 'Room successfully created');

    expect(Room::where('name', 'Room C')->first()->capacity)->toBe(80);
});

test('A6 нельзя создать комнату в канале чужого события', function () {
    $this->loginAs(1)->post(route('rooms.store', 1), ['name' => 'Hack', 'channel' => 2, 'capacity' => 10])
        ->assertSessionHasErrors('channel');
    expect(Room::where('name', 'Hack')->exists())->toBeFalse();
});

test('A6 обязательные поля комнаты', function () {
    $this->loginAs(1)->post(route('rooms.store', 1), [])->assertSessionHasErrors(['name', 'channel', 'capacity']);
});

// Фича A7 — диаграмма вместимости

test('A7a страница Room capacity с диаграммой', function () {
    $this->loginAs(1)->get(route('reports.index', 1))->assertOk()
        ->assertSee('Room Capacity')
        ->assertSee('Chart.min.js')
        ->assertSee('roomCapacityChart');
});

test('A7 данные диаграммы: talk — все участники события, workshop — записавшиеся', function () {
    $chart = $this->loginAs(1)->get(route('reports.index', 1))->viewData('chart');

    $keynote = $chart->firstWhere('title', 'Keynote');
    $workshop = $chart->firstWhere('title', 'Workshop X');

    expect($keynote['attendees'])->toBe(1)->and($keynote['capacity'])->toBe(2)->and($keynote['over'])->toBeFalse()
        ->and($workshop['attendees'])->toBe(1)->and($workshop['capacity'])->toBe(100);
});

test('A7b превышение вместимости помечается', function () {
    // ещё 2 регистрации → 3 участника на talk в комнате на 2 места
    DB::table('registrations')->insert([
        ['attendee_id' => 1, 'ticket_id' => 1, 'registration_time' => now()],
        ['attendee_id' => 2, 'ticket_id' => 1, 'registration_time' => now()],
    ]);

    $chart = $this->loginAs(1)->get(route('reports.index', 1))->viewData('chart');

    expect($chart->firstWhere('title', 'Keynote')['over'])->toBeTrue()
        ->and($chart->firstWhere('title', 'Workshop X')['over'])->toBeFalse();
});

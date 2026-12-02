<?php

use App\Models\Event;

// Фича A2 — управление мероприятиями

test('A2a список: только свои мероприятия, по дате по возрастанию, с числом регистраций', function () {
    $html = $this->loginAs(1)->get(route('events.index'))->assertOk()
        ->assertSee('Future Conf')
        ->assertSee('Old Conf')
        ->assertDontSee('Other Conf')          // мероприятие другого организатора
        ->assertSee('1 registrations')
        ->getContent();

    // Old Conf (2019) раньше Future Conf
    expect(strpos($html, 'Old Conf'))->toBeLessThan(strpos($html, 'Future Conf'));
});

test('A2b форма создания открывается', function () {
    $this->loginAs(1)->get(route('events.create'))->assertOk()->assertSee('Create new event')->assertSee('Save event');
});

test('A2c создание мероприятия', function () {
    $response = $this->loginAs(1)->post(route('events.store'), [
        'name' => 'New Event', 'slug' => 'new-event', 'date' => '2030-01-15',
    ]);

    $event = Event::where('slug', 'new-event')->first();
    expect($event)->not->toBeNull()->and($event->organizer_id)->toBe(1);

    $response->assertRedirect(route('events.show', $event))
        ->assertSessionHas('success', 'Event successfully created');
    $this->get(route('events.show', $event))->assertSee('Event successfully created');
});

test('A2d slug уже используется этим организатором', function () {
    $this->loginAs(1)->from(route('events.create'))->post(route('events.store'), [
        'name' => 'Copy', 'slug' => 'future-conf', 'date' => '2030-01-15',
    ])->assertRedirect(route('events.create'))
      ->assertSessionHasErrors(['slug' => 'Slug is already used']);

    expect(Event::where('name', 'Copy')->exists())->toBeFalse();

    // введённые данные не теряются
    $this->get(route('events.create'))->assertSee('value="Copy"', false)->assertSee('Slug is already used');
});

test('A2d тот же slug у ДРУГОГО организатора разрешён', function () {
    $this->loginAs(1)->post(route('events.store'), [
        'name' => 'Same slug', 'slug' => 'other-conf', 'date' => '2030-01-15',
    ])->assertSessionHasNoErrors();

    expect(Event::where('slug', 'other-conf')->count())->toBe(2);
});

test('A2e неверный slug', function (string $slug) {
    $this->loginAs(1)->post(route('events.store'), ['name' => 'X', 'slug' => $slug, 'date' => '2030-01-15'])
        ->assertSessionHasErrors(['slug' => "Slug must not be empty and only contain a-z, 0-9 and '-'"]);
})->with(['', 'Big-Letters', 'with space', 'bad_underscore', 'ünïcode', 'slash/slug']);

test('A2 обязательные поля name и date', function () {
    $this->loginAs(1)->post(route('events.store'), ['name' => '', 'slug' => 'ok-slug', 'date' => ''])
        ->assertSessionHasErrors(['name', 'date']);
});

test('A2 неверный формат даты', function () {
    $this->loginAs(1)->post(route('events.store'), ['name' => 'X', 'slug' => 'ok-slug', 'date' => '15.01.2030'])
        ->assertSessionHasErrors('date');
});

test('A2f форма редактирования заполнена данными', function () {
    $this->loginAs(1)->get(route('events.edit', 1))->assertOk()
        ->assertSee('value="Future Conf"', false)
        ->assertSee('value="future-conf"', false);
});

test('A2g обновление мероприятия', function () {
    $this->loginAs(1)->put(route('events.update', 1), ['name' => 'Renamed', 'slug' => 'future-conf', 'date' => '2031-02-02'])
        ->assertRedirect(route('events.show', 1))
        ->assertSessionHas('success', 'Event successfully updated');

    expect(Event::find(1)->name)->toBe('Renamed')->and(Event::find(1)->date)->toBe('2031-02-02');
});

test('A2g при обновлении нельзя взять slug другого своего мероприятия', function () {
    $this->loginAs(1)->put(route('events.update', 1), ['name' => 'X', 'slug' => 'old-conf', 'date' => '2031-02-02'])
        ->assertSessionHasErrors(['slug' => 'Slug is already used']);
});

test('A2h детали: билеты, сессии, каналы, комнаты', function () {
    $this->loginAs(1)->get(route('events.show', 1))->assertOk()
        ->assertSee('Future Conf')
        ->assertSee('Normal')->assertSee('200.-')
        ->assertSee('Available until June 1, 2019')
        ->assertSee('1 tickets available')
        ->assertSee('Keynote')->assertSee('Workshop X')
        ->assertSee('09:00 - 10:00')
        ->assertSee('Main / Room A')
        ->assertSee('2 sessions, 2 rooms')
        ->assertSee('Room B')
        ->assertDontSee('Other session');
});

// Безопасность / мультитенантность

test('организатор не может открыть или изменить чужое мероприятие', function () {
    $this->loginAs(1);

    $this->get(route('events.show', 3))->assertForbidden();
    $this->get(route('events.edit', 3))->assertForbidden();
    $this->put(route('events.update', 3), ['name' => 'Hacked', 'slug' => 'hacked', 'date' => '2030-01-01'])->assertForbidden();
    $this->get(route('tickets.create', 3))->assertForbidden();
    $this->post(route('tickets.store', 3), ['name' => 'Hack', 'cost' => 1])->assertForbidden();
    $this->get(route('sessions.create', 3))->assertForbidden();
    $this->get(route('sessions.edit', [3, 3]))->assertForbidden();
    $this->post(route('channels.store', 3), ['name' => 'Hack'])->assertForbidden();
    $this->post(route('rooms.store', 3), ['name' => 'Hack', 'channel' => 2, 'capacity' => 1])->assertForbidden();
    $this->get(route('reports.index', 3))->assertForbidden();

    expect(Event::find(3)->name)->toBe('Other Conf');
});

test('несуществующее мероприятие — 404', function () {
    $this->loginAs(1)->get(route('events.show', 999))->assertNotFound();
});

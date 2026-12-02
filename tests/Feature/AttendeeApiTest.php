<?php

use App\Models\Attendee;
use App\Models\Registration;

// B1 — список мероприятий

test('B1a предстоящие мероприятия всех организаторов по дате', function () {
    $response = $this->getJson('/api/v1/events')->assertOk()
        ->assertJsonStructure(['events' => [['id', 'name', 'slug', 'date', 'organizer' => ['id', 'name', 'slug']]]]);

    $names = collect($response->json('events'))->pluck('name')->all();
    expect($names)->toContain('Future Conf')->toContain('Other Conf')->not->toContain('Old Conf');

    $dates = collect($response->json('events'))->pluck('date')->all();
    $sorted = $dates;
    sort($sorted);
    expect($dates)->toBe($sorted);
});

// B2 — детали мероприятия

test('B2a полная информация о мероприятии', function () {
    $r = $this->getJson('/api/v1/organizers/demo1/events/future-conf')->assertOk()
        ->assertJsonStructure([
            'id', 'name', 'slug', 'date',
            'channels' => [['id', 'name', 'rooms' => [['id', 'name', 'sessions' => [['id', 'title', 'description', 'speaker', 'start', 'end', 'type', 'cost']]]]]],
            'tickets' => [['id', 'name', 'description', 'cost', 'available']],
        ]);

    $tickets = collect($r->json('tickets'))->keyBy('name');
    expect($tickets['Normal']['description'])->toBeNull()
        ->and($tickets['Normal']['available'])->toBeTrue()
        ->and($tickets['Normal']['cost'])->toEqual(200)
        ->and($tickets['Early Bird']['description'])->toBe('Available until June 1, 2019')
        ->and($tickets['Early Bird']['available'])->toBeFalse()   // дата прошла
        ->and($tickets['VIP']['description'])->toBe('1 tickets available')
        ->and($tickets['VIP']['available'])->toBeFalse();         // единственный билет продан

    $sessions = collect($r->json('channels.0.rooms'))->flatMap(fn ($room) => $room['sessions'])->keyBy('title');
    expect($sessions['Keynote']['cost'])->toBeNull()
        ->and($sessions['Workshop X']['cost'])->toEqual(50)
        ->and($sessions['Keynote']['start'])->toMatch('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/');
});

test('B2a мероприятие не найдено', function () {
    $this->getJson('/api/v1/organizers/demo1/events/nope')->assertNotFound()->assertExactJson(['message' => 'Event not found']);
});

test('B2a мероприятие другого организатора — Event not found', function () {
    $this->getJson('/api/v1/organizers/demo1/events/other-conf')->assertNotFound()->assertExactJson(['message' => 'Event not found']);
});

test('B2a организатор не найден', function () {
    $this->getJson('/api/v1/organizers/nobody/events/future-conf')->assertNotFound()->assertExactJson(['message' => 'Organizer not found']);
});

// B3 — вход и выход

test('B3a успешный вход возвращает данные и md5-токен', function () {
    $this->postJson('/api/v1/login', ['lastname' => 'Yakovich', 'registration_code' => '35DGZX'])
        ->assertOk()
        ->assertExactJson([
            'firstname' => 'Horacio', 'lastname' => 'Yakovich', 'username' => 'attendee1',
            'email' => 'h@test.com', 'token' => md5('attendee1'),
        ]);

    expect(Attendee::find(1)->login_token)->toBe(md5('attendee1'));
});

test('B3a неверные данные входа', function (array $body) {
    $this->postJson('/api/v1/login', $body)->assertUnauthorized()->assertExactJson(['message' => 'Invalid login']);
})->with([
    'неверный код' => [['lastname' => 'Yakovich', 'registration_code' => 'XXXXXX']],
    'неверная фамилия' => [['lastname' => 'Darthe', 'registration_code' => '35DGZX']],
    'пусто' => [[]],
]);

test('B3b выход делает токен недействительным', function () {
    $token = $this->attendeeToken();

    $this->postJson("/api/v1/logout?token=$token")->assertOk()->assertExactJson(['message' => 'Logout success']);
    $this->postJson("/api/v1/logout?token=$token")->assertUnauthorized()->assertExactJson(['message' => 'Invalid token']);
    $this->getJson("/api/v1/registrations?token=$token")->assertUnauthorized();
});

test('B3b выход с неверным или пустым токеном', function () {
    $this->postJson('/api/v1/logout?token=bad')->assertUnauthorized()->assertExactJson(['message' => 'Invalid token']);
    $this->postJson('/api/v1/logout')->assertUnauthorized()->assertExactJson(['message' => 'Invalid token']);
});

// B4 — регистрация

test('B4a успешная регистрация с сессиями', function () {
    $token = $this->attendeeToken();

    $this->postJson("/api/v1/organizers/demo1/events/future-conf/registration?token=$token", ['ticket_id' => 1, 'session_ids' => [1, 2]])
        ->assertOk()->assertExactJson(['message' => 'Registration successful']);

    $reg = Registration::where('attendee_id', 1)->first();
    expect($reg->ticket_id)->toBe(1)
        ->and($reg->registration_time)->not->toBeNull()
        ->and($reg->sessionRegistrations->pluck('session_id')->sort()->values()->all())->toBe([1, 2]);
});

test('B4a регистрация без session_ids', function () {
    $token = $this->attendeeToken();
    $this->postJson("/api/v1/organizers/demo1/events/future-conf/registration?token=$token", ['ticket_id' => 1])
        ->assertOk()->assertExactJson(['message' => 'Registration successful']);
});

test('B4a сессии чужого мероприятия не записываются', function () {
    $token = $this->attendeeToken();
    $this->postJson("/api/v1/organizers/demo1/events/future-conf/registration?token=$token", ['ticket_id' => 1, 'session_ids' => [1, 3]])
        ->assertOk();

    expect(Registration::where('attendee_id', 1)->first()->sessionRegistrations->pluck('session_id')->all())->toBe([1]);
});

test('B4a без токена или с неверным токеном', function () {
    $this->postJson('/api/v1/organizers/demo1/events/future-conf/registration', ['ticket_id' => 1])
        ->assertUnauthorized()->assertExactJson(['message' => 'User not logged in']);
    $this->postJson('/api/v1/organizers/demo1/events/future-conf/registration?token=bad', ['ticket_id' => 1])
        ->assertUnauthorized()->assertExactJson(['message' => 'User not logged in']);
});

test('B4a повторная регистрация на то же мероприятие', function () {
    $token = $this->attendeeToken();
    $url = "/api/v1/organizers/demo1/events/future-conf/registration?token=$token";

    $this->postJson($url, ['ticket_id' => 1])->assertOk();
    $this->postJson($url, ['ticket_id' => 1])->assertUnauthorized()->assertExactJson(['message' => 'User already registered']);

    expect(Registration::where('attendee_id', 1)->count())->toBe(1);
});

test('B4a билет по дате уже не продаётся', function () {
    $token = $this->attendeeToken();
    $this->postJson("/api/v1/organizers/demo1/events/future-conf/registration?token=$token", ['ticket_id' => 2])
        ->assertUnauthorized()->assertExactJson(['message' => 'Ticket is no longer available']);
});

test('B4a билеты по количеству закончились', function () {
    $token = $this->attendeeToken();
    $this->postJson("/api/v1/organizers/demo1/events/future-conf/registration?token=$token", ['ticket_id' => 3])
        ->assertUnauthorized()->assertExactJson(['message' => 'Ticket is no longer available']);
});

test('B4a билет другого мероприятия не принимается', function () {
    $token = $this->attendeeToken();
    $this->postJson("/api/v1/organizers/demo1/events/future-conf/registration?token=$token", ['ticket_id' => 4])
        ->assertUnauthorized();
    expect(Registration::where('attendee_id', 1)->exists())->toBeFalse();
});

test('B4a мероприятие или организатор не найдены', function () {
    $token = $this->attendeeToken();
    $this->postJson("/api/v1/organizers/demo1/events/nope/registration?token=$token", ['ticket_id' => 1])->assertNotFound();
    $this->postJson("/api/v1/organizers/nobody/events/future-conf/registration?token=$token", ['ticket_id' => 1])->assertNotFound();
});

test('B4b список регистраций участника по id', function () {
    $token = $this->attendeeToken();
    $this->postJson("/api/v1/organizers/demo2/events/other-conf/registration?token=$token", ['ticket_id' => 4, 'session_ids' => [3]])->assertOk();
    $this->postJson("/api/v1/organizers/demo1/events/future-conf/registration?token=$token", ['ticket_id' => 1, 'session_ids' => [2, 1]])->assertOk();

    $r = $this->getJson("/api/v1/registrations?token=$token")->assertOk()
        ->assertJsonStructure(['registrations' => [['event' => ['id', 'name', 'slug', 'date', 'organizer' => ['id', 'name', 'slug']], 'session_ids']]]);

    expect($r->json('registrations.0.event.slug'))->toBe('other-conf')
        ->and($r->json('registrations.0.session_ids'))->toBe([3])
        ->and($r->json('registrations.1.event.slug'))->toBe('future-conf')
        ->and($r->json('registrations.1.session_ids'))->toBe([1, 2]);
});

test('B4b без токена', function () {
    $this->getJson('/api/v1/registrations')->assertUnauthorized()->assertExactJson(['message' => 'User not logged in']);
});

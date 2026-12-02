<?php

use App\Models\EventRating;
use App\Models\SessionRating;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

// 1.1 — расширение БД

test('созданы таблицы оценок мероприятий и сессий', function () {
    expect(Schema::hasTable('event_ratings'))->toBeTrue()
        ->and(Schema::hasColumns('event_ratings', ['id', 'attendee_id', 'event_id', 'rating', 'comment', 'rated_at']))->toBeTrue()
        ->and(Schema::hasTable('session_ratings'))->toBeTrue()
        ->and(Schema::hasColumns('session_ratings', ['id', 'attendee_id', 'session_id', 'rating', 'comment', 'rated_at']))->toBeTrue();
});

test('оценку мероприятия можно сохранить с комментарием и датой', function () {
    $r = EventRating::create(['attendee_id' => 1, 'event_id' => 1, 'rating' => 5, 'comment' => 'Super', 'rated_at' => now()]);

    expect($r->fresh()->rating)->toBe(5)
        ->and($r->fresh()->rated_at)->not->toBeNull()
        ->and($r->event->name)->toBe('Future Conf')
        ->and($r->attendee->lastname)->toBe('Yakovich');
});

test('оценку сессии можно сохранить', function () {
    $r = SessionRating::create(['attendee_id' => 1, 'session_id' => 1, 'rating' => 3, 'rated_at' => now()]);

    expect($r->session->title)->toBe('Keynote');
});

test('участник не может оценить одно мероприятие дважды', function () {
    EventRating::create(['attendee_id' => 1, 'event_id' => 1, 'rating' => 4, 'rated_at' => now()]);
    EventRating::create(['attendee_id' => 1, 'event_id' => 1, 'rating' => 2, 'rated_at' => now()]);
})->throws(Illuminate\Database\QueryException::class);

// 1.3 — пароли демо-организаторов

test('пароли demo1 и demo2 захэшированы и подходят', function () {
    $o1 = App\Models\Organizer::find(1);
    $o2 = App\Models\Organizer::find(2);

    expect(Hash::check('demopass1', $o1->password_hash))->toBeTrue()
        ->and(Hash::check('demopass2', $o2->password_hash))->toBeTrue()
        ->and($o1->password_hash)->not->toBe('demopass1');
});

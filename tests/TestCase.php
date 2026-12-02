<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Перед каждым тестом:
 *  1) в SQLite (в памяти) создаются таблицы как в db-dump.sql;
 *  2) выполняются миграции проекта (таблицы оценок + пароли demo1/demo2);
 *  3) заливаются небольшие тестовые данные.
 * Рабочая MySQL-база при этом не используется.
 */
abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Принудительно переключаемся на SQLite в памяти — даже если в .env MySQL
        // или конфигурация закэширована (php artisan config:cache).
        $this->app['env'] = 'testing';   // нужно, чтобы в тестах не требовался CSRF-токен
        config([
            'app.env' => 'testing',
            'hashing.bcrypt.rounds' => 4,
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        if (DB::getDriverName() !== 'sqlite') {
            $this->fail('Тесты должны работать на SQLite (см. phpunit.xml), чтобы не стереть рабочую базу.');
        }

        $this->createDumpSchema();
        $this->artisan('migrate', ['--force' => true]);
        $this->seedTestData();
    }

    // Структура таблиц из db-dump.sql
    private function createDumpSchema(): void
    {
        Schema::create('organizers', function (Blueprint $t) {
            $t->increments('id');
            $t->string('name', 45);
            $t->string('slug', 45);
            $t->string('email')->nullable();
            $t->string('password_hash');
        });
        Schema::create('attendees', function (Blueprint $t) {
            $t->increments('id');
            $t->string('firstname', 45);
            $t->string('lastname', 45);
            $t->string('username', 45);
            $t->string('email');
            $t->string('registration_code', 6);
            $t->string('login_token')->nullable();
        });
        Schema::create('events', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('organizer_id');
            $t->string('name', 45)->nullable();
            $t->string('slug', 45)->nullable();
            $t->date('date')->nullable();
        });
        Schema::create('channels', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('event_id');
            $t->string('name', 45)->nullable();
        });
        Schema::create('rooms', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('channel_id');
            $t->string('name', 45)->nullable();
            $t->integer('capacity')->nullable();
        });
        Schema::create('sessions', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('room_id');
            $t->string('title');
            $t->text('description')->nullable();
            $t->string('speaker', 45)->nullable();
            $t->dateTime('start');
            $t->dateTime('end');
            $t->string('type', 20);
            $t->decimal('cost', 9, 2)->nullable();
        });
        Schema::create('event_tickets', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('event_id');
            $t->string('name', 45)->nullable();
            $t->decimal('cost', 9, 2)->nullable();
            $t->string('special_validity')->nullable();
        });
        Schema::create('registrations', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('attendee_id');
            $t->integer('ticket_id');
            $t->dateTime('registration_time')->nullable();
        });
        Schema::create('session_registrations', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('registration_id');
            $t->integer('session_id');
        });
    }

    /**
     * Тестовые данные:
     *  organizer 1 (demo1): event 1 "Future Conf" (через год), event 2 "Old Conf" (2019)
     *  organizer 2 (demo2): event 3 "Other Conf" (через год)
     */
    private function seedTestData(): void
    {
        $future = now()->addYear()->toDateString();
        $futureDay = now()->addYear()->format('Y-m-d');

        DB::table('organizers')->insert([
            ['id' => 1, 'name' => 'Organizerdemo1', 'slug' => 'demo1', 'email' => 'demo1@worldskills.org', 'password_hash' => ''],
            ['id' => 2, 'name' => 'Organizerdemo2', 'slug' => 'demo2', 'email' => 'demo2@worldskills.org', 'password_hash' => ''],
        ]);
        // пароли выставляет миграция; она уже выполнилась до вставки, поэтому повторяем её логику
        DB::table('organizers')->where('id', 1)->update(['password_hash' => bcrypt('demopass1')]);
        DB::table('organizers')->where('id', 2)->update(['password_hash' => bcrypt('demopass2')]);

        DB::table('attendees')->insert([
            ['id' => 1, 'firstname' => 'Horacio', 'lastname' => 'Yakovich', 'username' => 'attendee1', 'email' => 'h@test.com', 'registration_code' => '35DGZX', 'login_token' => ''],
            ['id' => 2, 'firstname' => 'Nanon', 'lastname' => 'Darthe', 'username' => 'attendee2', 'email' => 'n@test.com', 'registration_code' => 'UP243M', 'login_token' => ''],
            ['id' => 3, 'firstname' => 'Rutter', 'lastname' => 'Wauchope', 'username' => 'rwauchope2', 'email' => 'r@test.com', 'registration_code' => 'B35B6T', 'login_token' => ''],
        ]);

        DB::table('events')->insert([
            ['id' => 1, 'organizer_id' => 1, 'name' => 'Future Conf', 'slug' => 'future-conf', 'date' => $future],
            ['id' => 2, 'organizer_id' => 1, 'name' => 'Old Conf', 'slug' => 'old-conf', 'date' => '2019-09-23'],
            ['id' => 3, 'organizer_id' => 2, 'name' => 'Other Conf', 'slug' => 'other-conf', 'date' => $future],
        ]);

        DB::table('channels')->insert([
            ['id' => 1, 'event_id' => 1, 'name' => 'Main'],
            ['id' => 2, 'event_id' => 3, 'name' => 'Other channel'],
        ]);
        DB::table('rooms')->insert([
            ['id' => 1, 'channel_id' => 1, 'name' => 'Room A', 'capacity' => 2],
            ['id' => 2, 'channel_id' => 1, 'name' => 'Room B', 'capacity' => 100],
            ['id' => 3, 'channel_id' => 2, 'name' => 'Other room', 'capacity' => 50],
        ]);
        DB::table('sessions')->insert([
            ['id' => 1, 'room_id' => 1, 'title' => 'Keynote', 'description' => 'd', 'speaker' => 'Speaker A',
                'start' => "$futureDay 09:00:00", 'end' => "$futureDay 10:00:00", 'type' => 'talk', 'cost' => null],
            ['id' => 2, 'room_id' => 2, 'title' => 'Workshop X', 'description' => 'd', 'speaker' => 'Speaker B',
                'start' => "$futureDay 09:00:00", 'end' => "$futureDay 11:00:00", 'type' => 'workshop', 'cost' => 50],
            ['id' => 3, 'room_id' => 3, 'title' => 'Other session', 'description' => 'd', 'speaker' => 'Speaker C',
                'start' => "$futureDay 09:00:00", 'end' => "$futureDay 10:00:00", 'type' => 'talk', 'cost' => null],
        ]);
        DB::table('event_tickets')->insert([
            ['id' => 1, 'event_id' => 1, 'name' => 'Normal', 'cost' => 200, 'special_validity' => null],
            ['id' => 2, 'event_id' => 1, 'name' => 'Early Bird', 'cost' => 120, 'special_validity' => '{"type":"date","date":"2019-06-01"}'],
            ['id' => 3, 'event_id' => 1, 'name' => 'VIP', 'cost' => 400, 'special_validity' => '{"type":"amount","amount":1}'],
            ['id' => 4, 'event_id' => 3, 'name' => 'Other ticket', 'cost' => 99.99, 'special_validity' => null],
        ]);
        // attendee 3 уже зарегистрирован на event 1 (билет VIP — последний из 1) и на воркшоп
        DB::table('registrations')->insert([
            ['id' => 1, 'attendee_id' => 3, 'ticket_id' => 3, 'registration_time' => now()->format('Y-m-d H:i:s')],
        ]);
        DB::table('session_registrations')->insert([
            ['id' => 1, 'registration_id' => 1, 'session_id' => 2],
        ]);
    }

    // Войти в админку как организатор
    protected function loginAs(int $organizerId = 1): static
    {
        return $this->actingAs(\App\Models\Organizer::find($organizerId));
    }

    // Войти как участник через API и получить токен
    protected function attendeeToken(string $lastname = 'Yakovich', string $code = '35DGZX'): string
    {
        return $this->postJson('/api/v1/login', ['lastname' => $lastname, 'registration_code' => $code])->json('token');
    }
}

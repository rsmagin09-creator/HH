<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Оценки мероприятий (Event ratings).
 * Участник оставляет оценку 1..5 и комментарий к мероприятию, которое посетил.
 * 3НФ: все неключевые атрибуты (rating, comment, rated_at) зависят только от ключа id;
 * сведения об участнике и мероприятии хранятся в своих таблицах и связаны внешними ключами.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_ratings', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('attendee_id');           // int(11) — как attendees.id
            $table->integer('event_id');              // int(11) — как events.id
            $table->unsignedTinyInteger('rating');    // 1..5
            $table->text('comment')->nullable();
            $table->dateTime('rated_at');             // дата и время выставления оценки

            $table->unique(['attendee_id', 'event_id']); // один участник — одна оценка мероприятия
            $table->foreign('attendee_id')->references('id')->on('attendees');
            $table->foreign('event_id')->references('id')->on('events');
        });

        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            DB::statement('ALTER TABLE event_ratings ADD CONSTRAINT chk_event_ratings_rating CHECK (rating BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_ratings');
    }
};

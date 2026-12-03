<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Оценки сессий (Session ratings) — оценка 1..5 посещённой сессии.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_ratings', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('attendee_id');           // int(11) — как attendees.id
            $table->integer('session_id');            // int(11) — как sessions.id
            $table->unsignedTinyInteger('rating');    // 1..5
            $table->text('comment')->nullable();
            $table->dateTime('rated_at');

            $table->unique(['attendee_id', 'session_id']);
            $table->foreign('attendee_id')->references('id')->on('attendees');
            $table->foreign('session_id')->references('id')->on('sessions');
        });

        if (DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb') {
            DB::statement('ALTER TABLE session_ratings ADD CONSTRAINT chk_session_ratings_rating CHECK (rating BETWEEN 1 AND 5)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('session_ratings');
    }
};

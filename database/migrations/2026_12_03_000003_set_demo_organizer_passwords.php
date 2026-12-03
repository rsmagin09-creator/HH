<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Обновляем двух первых организаторов из дампа, чтобы можно было войти:
 *   demo1@worldskills.org / demopass1
 *   demo2@worldskills.org / demopass2
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('organizers')->where('id', 1)->update([
            'email' => 'demo1@worldskills.org',
            'password_hash' => Hash::make('demopass1'),
        ]);
        DB::table('organizers')->where('id', 2)->update([
            'email' => 'demo2@worldskills.org',
            'password_hash' => Hash::make('demopass2'),
        ]);
    }

    public function down(): void
    {
        DB::table('organizers')->whereIn('id', [1, 2])->update(['password_hash' => '']);
    }
};

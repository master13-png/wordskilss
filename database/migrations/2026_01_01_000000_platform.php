<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::statement('PRAGMA defer_foreign_keys = ON');
            DB::unprepared(file_get_contents(database_path('worldskills.sql')));
            foreach ([1, 2] as $id) {
                DB::table('organizers')->where('id', $id)->update(['password_hash' => Hash::make("demopass$id")]);
            }
            foreach (['event', 'session'] as $kind) {
                $comment = $kind === 'event' ? 'comment TEXT,' : '';
                DB::statement("CREATE TABLE {$kind}_ratings (
 attendee_id INTEGER NOT NULL REFERENCES attendees(id),
 {$kind}_id INTEGER NOT NULL REFERENCES {$kind}s(id),
 rating INTEGER NOT NULL CHECK(typeof(rating)='integer' AND rating BETWEEN 1 AND 5),
 $comment rated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(attendee_id,{$kind}_id))");
            }
        });
    }

    public function down(): void
    {
        foreach (explode(' ', 'session_ratings event_ratings session_registrations registrations sessions rooms channels event_tickets events organizers attendees') as $table) {
            DB::statement("DROP TABLE $table");
        }
    }
};

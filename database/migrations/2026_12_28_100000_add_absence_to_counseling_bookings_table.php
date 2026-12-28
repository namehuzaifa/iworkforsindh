<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A booking whose counselor or candidate did not come: status "absent",
 * who was absent (as the other one reported), and when that person said
 * they were there. No booking is changed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('counseling_bookings', 'absent_party')) {
            Schema::table('counseling_bookings', function (Blueprint $table) {
                $table->string('absent_party', 20)->nullable()->after('status'); // counselor / candidate
                $table->timestamp('absent_reported_at')->nullable()->after('absent_party');
                $table->timestamp('absent_disputed_at')->nullable()->after('absent_reported_at');
            });
        }

        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        // add the value at the end of the list the server really has, so
        // whatever is in it stays
        $type = (string) DB::selectOne(
            'SELECT COLUMN_TYPE AS type FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [DB::getDatabaseName(), 'counseling_bookings', 'status']
        )?->type;

        if (str_starts_with(strtolower($type), 'enum(') && ! str_contains($type, "'absent'")) {
            DB::statement('ALTER TABLE counseling_bookings MODIFY status '.substr($type, 0, -1).",'absent') NOT NULL DEFAULT 'pending'");
        }
    }

    public function down(): void
    {
        // "absent" stays in the status list: taking it out would blank the
        // status of bookings that have it
        if (Schema::hasColumn('counseling_bookings', 'absent_party')) {
            Schema::table('counseling_bookings', function (Blueprint $table) {
                $table->dropColumn(['absent_party', 'absent_reported_at', 'absent_disputed_at']);
            });
        }
    }
};

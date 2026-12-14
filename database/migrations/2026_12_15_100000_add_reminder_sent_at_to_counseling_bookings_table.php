<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * When the "your session is today" email went out, so it goes only once
 * (cleared when the booking is moved to another day).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('counseling_bookings', 'reminder_sent_at')) {
            Schema::table('counseling_bookings', function (Blueprint $table) {
                $table->timestamp('reminder_sent_at')->nullable()->after('notes');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('counseling_bookings', 'reminder_sent_at')) {
            Schema::table('counseling_bookings', function (Blueprint $table) {
                $table->dropColumn('reminder_sent_at');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('jobs', 'push_sent_at')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->timestamp('push_sent_at')->nullable()->after('status');
            });
        }

        // Jobs that were already live before pushes existed count as sent, so
        // an old job that is edited or re-activated never sends an alert.
        // Pending jobs stay unsent and push when they are approved.
        DB::table('jobs')
            ->whereNull('push_sent_at')
            ->whereIn('status', ['active', 'expired'])
            ->update(['push_sent_at' => DB::raw('COALESCE(updated_at, created_at, CURRENT_TIMESTAMP)')]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('jobs', 'push_sent_at')) {
            Schema::table('jobs', function (Blueprint $table) {
                $table->dropColumn('push_sent_at');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * When a candidate filled in the "Complete your profile" page. Until then
 * the candidate dashboard sends them there (every existing candidate too).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('candidates', 'profile_completed_at')) {
            Schema::table('candidates', function (Blueprint $table) {
                $table->timestamp('profile_completed_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('candidates', 'profile_completed_at')) {
            Schema::table('candidates', function (Blueprint $table) {
                $table->dropColumn('profile_completed_at');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where an account was made: app, website or admin (see User::signupSource()).
 * Accounts made before this column stay empty ("not recorded").
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'registered_via')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('registered_via', 20)->nullable()->index()->after('role');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'registered_via')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['registered_via']);
                $table->dropColumn('registered_via');
            });
        }
    }
};

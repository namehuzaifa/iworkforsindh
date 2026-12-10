<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * The employer's NTN (1234567-8), asked for when an employer registers.
 * Employers that registered before have none.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'ntn')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('ntn', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('companies', 'ntn')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->dropColumn('ntn');
            });
        }
    }
};

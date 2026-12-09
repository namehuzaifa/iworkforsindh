<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A candidate can hide their own skilled labour listing from the website
 * (and show it again) without losing the admin's approval, so this is kept
 * apart from status (the admin approval).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('skilled_labours', 'hidden_by_owner')) {
            Schema::table('skilled_labours', function (Blueprint $table) {
                $table->boolean('hidden_by_owner')->default(false)->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('skilled_labours', 'hidden_by_owner')) {
            Schema::table('skilled_labours', function (Blueprint $table) {
                $table->dropColumn('hidden_by_owner');
            });
        }
    }
};

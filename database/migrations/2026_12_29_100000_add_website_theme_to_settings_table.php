<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Which website design is on (config/themes.php). The site stays on the classic one until the admin switches. */
return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('settings', 'website_theme')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('website_theme', 30)->default('classic');
            });
        }

        Cache::forget('setting');
        Cache::forget('setting_data');
    }

    public function down()
    {
        if (Schema::hasColumn('settings', 'website_theme')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn('website_theme');
            });
        }

        Cache::forget('setting');
        Cache::forget('setting_data');
    }
};

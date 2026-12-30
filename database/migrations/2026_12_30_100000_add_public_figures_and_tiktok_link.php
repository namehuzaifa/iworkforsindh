<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Totals the admin can enter for the website (empty = the real count), and the TikTok link.
 * Fills in the figures and social links given on 2026-12-30; the admin can change all of them later.
 */
return new class extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('settings', 'figure_candidates')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->unsignedInteger('figure_candidates')->nullable();
                $table->unsignedInteger('figure_companies')->nullable();
                $table->unsignedInteger('figure_jobs')->nullable();
                $table->unsignedInteger('figure_workers')->nullable();
                $table->unsignedInteger('figure_courses')->nullable();
            });

            DB::table('settings')->update([
                'figure_candidates' => 139000,
                'figure_companies' => 737,
                'figure_jobs' => 13456,
                'figure_workers' => 5000,
                'figure_courses' => 1800,
            ]);
        }

        if (! Schema::hasColumn('cms', 'footer_tiktok_link')) {
            Schema::table('cms', function (Blueprint $table) {
                $table->string('footer_tiktok_link')->nullable();
            });

            DB::table('cms')->update([
                'footer_facebook_link' => 'https://www.facebook.com/share/1AHqPWYKNi/',
                'footer_twitter_link' => 'https://x.com/i_Work_4_Sindh',
                'footer_tiktok_link' => 'https://www.tiktok.com/@iwork4sindh',
            ]);
        }

        $this->forgetCaches();
    }

    public function down()
    {
        if (Schema::hasColumn('settings', 'figure_candidates')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropColumn(['figure_candidates', 'figure_companies', 'figure_jobs', 'figure_workers', 'figure_courses']);
            });
        }

        if (Schema::hasColumn('cms', 'footer_tiktok_link')) {
            Schema::table('cms', function (Blueprint $table) {
                $table->dropColumn('footer_tiktok_link');
            });
        }

        $this->forgetCaches();
    }

    private function forgetCaches(): void
    {
        foreach (['setting', 'setting_data', 'cms', 'cms_setting'] as $key) {
            Cache::forget($key);
        }
    }
};

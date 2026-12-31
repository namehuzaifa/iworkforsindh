<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Contact messages are kept and marked as read in the admin panel, the
 * hand-entered numbers of the dashboard can be saved, and the panel's menu and
 * top bar get the colours of the new design. The colours can still be changed
 * in Settings > Design and colours.
 */
return new class extends Migration
{
    private const NEW = ['sidebar_color' => '#0B1B33', 'sidebar_txt_color' => '#B9C6DB', 'nav_color' => '#FFFFFF', 'nav_txt_color' => '#344258'];

    private const OLD = ['sidebar_color' => '#092433', 'sidebar_txt_color' => '#C1D6F0', 'nav_color' => '#0A243E', 'nav_txt_color' => '#C1D6F0'];

    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('contacts', 'read_at')) {
                $table->timestamp('read_at')->nullable()->index();
            }
            if (! Schema::hasColumn('contacts', 'source')) {
                $table->string('source', 20)->nullable();
            }
        });

        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'dashboard_figures')) {
                $table->text('dashboard_figures')->nullable();
            }
        });

        $this->colours(self::NEW);
    }

    public function down(): void
    {
        $this->colours(self::OLD);

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn(['read_at', 'source']);
        });
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn('dashboard_figures');
        });
    }

    private function colours(array $colours): void
    {
        DB::table('settings')->update($colours);

        // the same settings row is cached under two names
        Cache::forget('setting');
        Cache::forget('setting_data');
    }
};

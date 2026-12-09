<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Skill is no longer asked for on the skilled labour forms, so skill_id may
 * be empty. Deleting a skill now only clears it on labour rows instead of
 * deleting those rows (skilled labour data must never be deleted).
 *
 * Plain SQL: the table has enum columns, which column ->change() cannot read.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('skilled_labours', 'skill_id')) {
            return;
        }

        DB::statement('ALTER TABLE skilled_labours DROP FOREIGN KEY skilled_labours_skill_id_foreign');
        DB::statement('ALTER TABLE skilled_labours MODIFY skill_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE skilled_labours ADD CONSTRAINT skilled_labours_skill_id_foreign FOREIGN KEY (skill_id) REFERENCES skills (id) ON DELETE SET NULL');
    }

    public function down(): void
    {
        // Rows saved without a skill cannot go back to NOT NULL; only the
        // delete rule is restored.
        DB::statement('ALTER TABLE skilled_labours DROP FOREIGN KEY skilled_labours_skill_id_foreign');
        DB::statement('ALTER TABLE skilled_labours ADD CONSTRAINT skilled_labours_skill_id_foreign FOREIGN KEY (skill_id) REFERENCES skills (id) ON DELETE CASCADE');
    }
};

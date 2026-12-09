<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Skill is no longer asked for on the skilled labour forms, so skill_id may
 * be empty. Deleting a skill now only clears it on labour rows instead of
 * deleting those rows (skilled labour data must never be deleted).
 *
 * Only the table definition changes, never a row. The live table has no
 * foreign key on skill_id (it was not created by the migrations), so the
 * keys are looked up instead of assumed:
 *  - any foreign key on skill_id is dropped, whatever its name;
 *  - the column is made nullable, keeping its type;
 *  - the key is added back (ON DELETE SET NULL) only where there was one,
 *    and only if every skill_id still points at a skill.
 *
 * Plain SQL: the table has enum columns, which column ->change() cannot read.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('skilled_labours') || ! Schema::hasColumn('skilled_labours', 'skill_id')) {
            return;
        }

        $database = DB::getDatabaseName();

        $foreignKeys = collect(DB::select(
            'SELECT DISTINCT CONSTRAINT_NAME AS name FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL',
            [$database, 'skilled_labours', 'skill_id']
        ))->pluck('name')->filter()->values();

        $column = DB::selectOne(
            'SELECT COLUMN_TYPE AS type, IS_NULLABLE AS nullable FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$database, 'skilled_labours', 'skill_id']
        );

        $type = strtolower(trim((string) $column->type));
        if (! preg_match('/^(tinyint|smallint|mediumint|int|bigint)(\(\d+\))?( unsigned)?$/', $type)) {
            throw new RuntimeException("skilled_labours.skill_id has an unexpected type [{$type}]; nothing was changed.");
        }

        foreach ($foreignKeys as $name) {
            DB::statement('ALTER TABLE skilled_labours DROP FOREIGN KEY `'.str_replace('`', '', $name).'`');
        }

        if (strtoupper((string) $column->nullable) !== 'YES') {
            DB::statement("ALTER TABLE skilled_labours MODIFY skill_id {$type} NULL");
        }

        if ($foreignKeys->isNotEmpty() && Schema::hasTable('skills')) {
            $orphans = DB::table('skilled_labours')
                ->whereNotNull('skill_id')
                ->whereNotIn('skill_id', DB::table('skills')->select('id'))
                ->count();

            if ($orphans === 0) {
                DB::statement('ALTER TABLE skilled_labours ADD CONSTRAINT skilled_labours_skill_id_foreign FOREIGN KEY (skill_id) REFERENCES skills (id) ON DELETE SET NULL');
            }
        }
    }

    public function down(): void
    {
        // Nothing to undo safely: rows saved without a skill cannot go back
        // to NOT NULL, and a cascading key could delete labour rows.
    }
};

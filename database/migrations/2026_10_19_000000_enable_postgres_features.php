<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * What the app asks of PostgreSQL (SPEC §8, Fase 8), before any table needs it.
 */
return new class extends Migration
{
    public function up(): void
    {
        // unaccent: searching "cancion" finds "Canción". pg_trgm: titles and file names that look alike.
        DB::statement('create extension if not exists unaccent');
        DB::statement('create extension if not exists pg_trgm');

        // For the names of genres, tags and presets: "Neurofunk" is "neurofunk" and "Dubstép" is "Dubstep".
        // Non-deterministic, so a unique index treats them as the same name too (level 1 ignores
        // case and accents, and only looks at the letters).
        DB::statement("create collation if not exists und_ci_ai (provider = icu, locale = 'und-u-ks-level1', deterministic = false)");
    }

    public function down(): void
    {
        DB::statement('drop collation if exists und_ci_ai');
        DB::statement('drop extension if exists pg_trgm');
        DB::statement('drop extension if exists unaccent');
    }
};

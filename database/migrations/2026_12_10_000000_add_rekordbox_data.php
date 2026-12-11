<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** What rekordbox knows about a song (SPEC §8, Fase 12), and where BPM and key come from. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('songs', function (Blueprint $table) {
            $table->string('bpm_source')->nullable();
            $table->string('key_source')->nullable();
            $table->string('label')->nullable();
            $table->string('color')->nullable()->index();
            $table->text('rekordbox_comment')->nullable();
            $table->date('rekordbox_added_on')->nullable();
        });

        // Nothing says whether a BPM or key was corrected by hand before this, so they all count as
        // the file's tags (like the ones of the Python version).
        DB::table('songs')->whereNotNull('bpm')->update(['bpm_source' => 'tags']);
        DB::table('songs')->whereNotNull('musical_key')->update(['key_source' => 'tags']);

        Schema::create('cues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('song_id')->constrained()->cascadeOnDelete();
            // 0–7 are rekordbox's hot cues A–H; null is a memory cue.
            $table->smallInteger('hot_cue')->nullable();
            $table->string('type');
            $table->string('name')->nullable();
            $table->decimal('start', 10, 3);
            $table->decimal('end', 10, 3)->nullable();
            $table->string('color', 7)->nullable();

            $table->index(['song_id', 'start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cues');

        Schema::table('songs', function (Blueprint $table) {
            $table->dropColumn(['bpm_source', 'key_source', 'label', 'color', 'rekordbox_comment', 'rekordbox_added_on']);
        });
    }
};

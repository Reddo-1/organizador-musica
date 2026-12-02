<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Unique ignoring case and accents (SPEC §4): und_ci_ai is made by the first migration.
        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique()->collation('und_ci_ai');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('genres');
    }
};

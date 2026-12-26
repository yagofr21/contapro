<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planning_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('review_day', 10)->default('sunday');
            $table->string('review_time', 5)->default('19:00');
            $table->boolean('review_reminder')->default(true);
            $table->timestamps();
        });

        Schema::create('planning_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->smallInteger('year');
            $table->timestamps();
            $table->unique(['user_id', 'year']);
        });

        Schema::create('planning_tracks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cycle_id')->constrained('planning_cycles')->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('color', 20);
            $table->smallInteger('slot')->nullable()->comment('1 a 3 quando ativa; nulo quando arquivada');
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'cycle_id']);
        });

        // O limite de três trilhas vale no banco, mesmo com requisições simultâneas. O SQLite só é usado nos testes.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE planning_tracks ADD CONSTRAINT planning_tracks_slot_range CHECK (slot BETWEEN 1 AND 3)');
            DB::statement('ALTER TABLE planning_tracks ADD CONSTRAINT planning_tracks_slot_matches_state CHECK ((slot IS NULL) = (archived_at IS NOT NULL))');
            DB::statement('ALTER TABLE planning_tracks ADD CONSTRAINT planning_tracks_cycle_slot_unique UNIQUE (cycle_id, slot) DEFERRABLE INITIALLY IMMEDIATE');
        }

        Schema::create('planning_goal_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('copied_from_id')->nullable()->constrained('planning_goal_types')->nullOnDelete();
            $table->string('name', 60);
            $table->string('description', 255);
            $table->jsonb('fields');
            $table->jsonb('kpi_templates');
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_goal_types');
        Schema::dropIfExists('planning_tracks');
        Schema::dropIfExists('planning_cycles');
        Schema::dropIfExists('planning_preferences');
    }
};

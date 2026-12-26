<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * O MySQL não desfaz a criação de tabelas quando a migração falha no meio.
     * Pular as que já existem permite retomar sem apagar nada.
     */
    public function up(): void
    {
        if (! Schema::hasTable('planning_goals')) {
            Schema::create('planning_goals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('track_id')->constrained('planning_tracks')->cascadeOnDelete();
                $table->foreignId('goal_type_id')->nullable()->constrained('planning_goal_types')->nullOnDelete();
                $table->jsonb('type_snapshot')->comment('Cópia da configuração do tipo no momento do cadastro');
                $table->string('title', 120);
                $table->string('commitment', 255);
                $table->string('status', 20)->default('active');
                $table->date('starts_on');
                $table->date('ends_on');
                $table->uuid('client_key');
                $table->timestamps();
                $table->unique(['user_id', 'client_key']);
                $table->index(['user_id', 'starts_on', 'ends_on']);
                $table->index(['track_id', 'status']);
            });
        }

        if (! Schema::hasTable('planning_goal_versions')) {
            Schema::create('planning_goal_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goal_id')->constrained('planning_goals')->cascadeOnDelete();
                $table->date('effective_from');
                $table->string('schedule', 20)->comment('weekdays, flexible ou none');
                $table->jsonb('weekdays')->comment('Dias ISO: 1 = segunda, 7 = domingo');
                $table->smallInteger('times_per_week')->nullable();
                $table->boolean('is_paused')->default(false);
                $table->timestamps();
                $table->unique(['goal_id', 'effective_from']);
            });
        }

        if (! Schema::hasTable('planning_track_priorities')) {
            Schema::create('planning_track_priorities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('track_id')->constrained('planning_tracks')->cascadeOnDelete();
                $table->foreignId('goal_id')->nullable()->constrained('planning_goals')->cascadeOnDelete();
                $table->date('effective_from');
                $table->timestamps();
                $table->unique(['track_id', 'effective_from']);
            });
        }

        if (! Schema::hasTable('planning_kpis')) {
            Schema::create('planning_kpis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goal_id')->constrained('planning_goals')->cascadeOnDelete();
                $table->string('name', 80);
                $table->string('role', 20);
                $table->boolean('is_primary')->default(false);
                $table->boolean('is_pinned')->default(false);
                $table->string('method', 30);
                $table->string('unit', 20);
                $table->string('unit_label', 30);
                $table->char('currency', 3)->nullable();
                $table->foreignId('financial_goal_id')->nullable()->comment('Fonte do saldo; nulo quando a meta financeira foi excluída')->constrained()->nullOnDelete();
                $table->string('period', 10);
                $table->string('aggregation', 10)->default('average');
                $table->string('day_aggregation', 10)->default('last');
                $table->smallInteger('position')->default(0);
                $table->timestamps();
                $table->index('goal_id');
            });
        }
        // O MySQL não tem índice parcial; nele, o cadastro da meta garante um único indicador principal.
        if (in_array(DB::getDriverName(), ['pgsql', 'sqlite'], true)) {
            DB::statement('CREATE UNIQUE INDEX planning_kpis_one_primary_per_goal ON planning_kpis (goal_id) WHERE is_primary');
        }

        if (! Schema::hasTable('planning_kpi_versions')) {
            Schema::create('planning_kpi_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kpi_id')->constrained('planning_kpis')->cascadeOnDelete();
                $table->date('effective_from');
                $table->decimal('target', 19, 4)->nullable();
                $table->decimal('initial', 19, 4)->nullable();
                $table->decimal('range_min', 19, 4)->nullable();
                $table->decimal('range_max', 19, 4)->nullable();
                $table->string('distribution', 10)->default('none');
                $table->jsonb('monthly_plan')->nullable();
                $table->timestamps();
                $table->unique(['kpi_id', 'effective_from']);
            });
        }

        if (! Schema::hasTable('planning_goal_steps')) {
            Schema::create('planning_goal_steps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goal_id')->constrained('planning_goals')->cascadeOnDelete();
                $table->string('title', 120);
                $table->smallInteger('position')->default(0);
                $table->timestamps();
                $table->index('goal_id');
            });
        }

        if (! Schema::hasTable('planning_step_checks')) {
            Schema::create('planning_step_checks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goal_step_id')->constrained('planning_goal_steps')->cascadeOnDelete();
                $table->date('checked_on');
                $table->timestamps();
                $table->unique(['goal_step_id', 'checked_on']);
            });
        }

        if (! Schema::hasTable('planning_occurrences')) {
            Schema::create('planning_occurrences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goal_id')->constrained('planning_goals')->cascadeOnDelete();
                $table->date('occurs_on');
                $table->timestamp('completed_at')->nullable()->comment('Nulo quando a conclusão foi desfeita');
                $table->timestamps();
                $table->unique(['goal_id', 'occurs_on']);
            });
        }

        if (! Schema::hasTable('planning_measurements')) {
            Schema::create('planning_measurements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kpi_id')->constrained('planning_kpis')->cascadeOnDelete();
                $table->date('measured_on');
                $table->decimal('value', 19, 4);
                $table->string('note', 160)->nullable();
                $table->uuid('client_key');
                $table->timestamp('voided_at')->nullable();
                $table->timestamps();
                $table->unique(['kpi_id', 'client_key']);
                $table->index(['kpi_id', 'measured_on']);
            });
        }

        if (! Schema::hasTable('planning_milestones')) {
            Schema::create('planning_milestones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('goal_id')->constrained('planning_goals')->cascadeOnDelete();
                $table->string('title', 120);
                $table->decimal('weight', 8, 2)->default(1);
                $table->date('due_on')->nullable();
                $table->date('completed_on')->nullable();
                $table->smallInteger('position')->default(0);
                $table->timestamps();
                $table->index('goal_id');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE planning_goals ADD CONSTRAINT planning_goals_period_valid CHECK (ends_on >= starts_on)');
            DB::statement('ALTER TABLE planning_goal_versions ADD CONSTRAINT planning_goal_versions_times_range CHECK (times_per_week BETWEEN 1 AND 7)');
            DB::statement('ALTER TABLE planning_kpi_versions ADD CONSTRAINT planning_kpi_versions_range_valid CHECK (range_max >= range_min)');
            DB::statement('ALTER TABLE planning_kpi_versions ADD CONSTRAINT planning_kpi_versions_baseline_valid CHECK (initial <> target)');
            DB::statement('ALTER TABLE planning_milestones ADD CONSTRAINT planning_milestones_weight_positive CHECK (weight > 0)');
        }
    }

    public function down(): void
    {
        foreach (['milestones', 'measurements', 'occurrences', 'step_checks', 'goal_steps', 'kpi_versions', 'kpis', 'track_priorities', 'goal_versions', 'goals'] as $table) {
            Schema::dropIfExists('planning_'.$table);
        }
    }
};

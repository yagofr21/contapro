<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('planning_inbox_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goal_id')->nullable()->constrained('planning_goals')->nullOnDelete();
            $table->string('body', 500);
            $table->string('status', 20)->default('open');
            $table->date('deferred_until')->nullable();
            $table->string('client_key', 60);
            $table->timestamps();
            $table->unique(['user_id', 'client_key']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('planning_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week_start');
            $table->jsonb('answers');
            $table->jsonb('decisions');
            $table->jsonb('snapshot')->nullable()->comment('Resultado congelado no fechamento');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'week_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('planning_reviews');
        Schema::dropIfExists('planning_inbox_items');
    }
};

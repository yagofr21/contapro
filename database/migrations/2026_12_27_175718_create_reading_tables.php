<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reading_books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 500);
            $table->unsignedInteger('page')->default(0);
            $table->unsignedInteger('total_pages')->nullable();
            $table->string('cover_path')->nullable();
            $table->boolean('finish_dismissed')->default(false)->comment('Conclusão desfeita pela pessoa; a importação não a recria');
            $table->timestamps();
            $table->unique(['user_id', 'title']);
        });

        Schema::create('reading_highlights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('reading_books')->cascadeOnDelete();
            $table->char('fingerprint', 64);
            $table->string('kind', 20);
            $table->text('metadata');
            $table->text('body');
            $table->date('marked_on')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'fingerprint']);
            $table->index(['book_id', 'id']);
            $table->index(['user_id', 'marked_on']);
        });

        Schema::create('reading_highlight_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('highlight_id')->unique()->constrained('reading_highlights')->cascadeOnDelete();
            $table->date('reviewed_on');
            $table->date('due_on');
            $table->unsignedInteger('interval_days');
            $table->text('question')->nullable();
            $table->text('reflection')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'due_on']);
            $table->index(['user_id', 'reviewed_on']);
        });

        Schema::create('reading_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('reading_books')->cascadeOnDelete();
            $table->unsignedInteger('minutes');
            $table->unsignedInteger('page');
            $table->timestamp('read_at');
            $table->string('client_key', 80);
            $table->timestamps();
            $table->unique(['user_id', 'client_key']);
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('reading_kindle_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('reading_books')->cascadeOnDelete();
            $table->string('kindle_id', 40);
            $table->unsignedBigInteger('position');
            $table->unsignedBigInteger('furthest')->nullable();
            $table->unsignedBigInteger('last_ms')->nullable();
            $table->unsignedBigInteger('duration_ms')->nullable();
            $table->unsignedBigInteger('words')->nullable();
            $table->unsignedInteger('screen')->nullable();
            $table->unsignedInteger('screens')->nullable();
            $table->timestamp('captured_at');
            $table->unique(['user_id', 'kindle_id', 'captured_at']);
            $table->index(['book_id', 'captured_at']);
        });

        Schema::create('reading_amazon_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('fingerprint', 64);
            $table->string('content_id', 160);
            $table->bigInteger('start_ms');
            $table->date('day');
            $table->unsignedInteger('duration_ms');
            $table->uuid('batch');
            $table->timestamp('created_at');
            $table->unique(['user_id', 'fingerprint']);
            $table->index(['user_id', 'day']);
            $table->index(['user_id', 'batch']);
        });

        Schema::create('reading_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('minutes');
            $table->unsignedInteger('books');
            $table->timestamps();
            $table->unique(['user_id', 'year']);
        });

        Schema::create('reading_finishes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('reading_books')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->date('finished_on')->nullable();
            $table->boolean('estimated')->default(false);
            $table->timestamps();
            $table->unique(['book_id', 'year']);
            $table->index(['user_id', 'year']);
        });
    }

    public function down(): void
    {
        foreach (['finishes', 'goals', 'amazon_sessions', 'kindle_states', 'sessions', 'highlight_reviews', 'highlights', 'books'] as $name) {
            Schema::dropIfExists('reading_'.$name);
        }
    }
};

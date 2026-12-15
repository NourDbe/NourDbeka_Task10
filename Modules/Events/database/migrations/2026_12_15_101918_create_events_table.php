<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('organizer_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('community_id')
                ->nullable()
                ->constrained('communities')
                ->nullOnDelete();

            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->text('description')->nullable();

            $table->string('city', 100);
            $table->string('location')->nullable();
            $table->string('meeting_url')->nullable();

            $table->string('type', 30);
            $table->string('status', 30)->default('draft');

            $table->boolean('is_private')->default(false);

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->dateTime('registration_deadline')->nullable();

            $table->unsignedInteger('capacity')->nullable();

            $table->string('cover_image')->nullable();
            $table->dateTime('published_at')->nullable();

            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index(['city', 'starts_at']);
            $table->index(['community_id', 'status']);
            $table->index(['type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};

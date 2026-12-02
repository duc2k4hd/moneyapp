<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 60);
            $table->string('title', 180);
            $table->text('body');
            $table->string('action_url', 255)->nullable();
            $table->json('data_json')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at', 'created_at']);
        });

        Schema::create('outbox_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('idempotency_key', 120)->unique();
            $table->string('type', 60);
            $table->json('payload');
            $table->string('status', 20)->default('pending'); // pending | processing | sent | failed | expired
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::create('notification_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outbox_message_id')->constrained('outbox_messages')->cascadeOnDelete();
            $table->string('channel', 20); // in_app | email
            $table->string('status', 20)->default('pending'); // pending | sent | failed | unknown | skipped
            $table->string('provider_message_id', 150)->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['outbox_message_id', 'channel']);
        });

        Schema::create('scheduler_runs', function (Blueprint $table) {
            $table->id();
            $table->string('command_name', 100);
            $table->date('run_date');
            $table->string('status', 20)->default('started');
            $table->text('summary')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->unique(['command_name', 'run_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduler_runs');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('outbox_messages');
        Schema::dropIfExists('notifications');
    }
};

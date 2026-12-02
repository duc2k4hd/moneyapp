<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->restrictOnDelete();
            $table->char('default_currency_code', 3)->default('VND');
            $table->unsignedTinyInteger('week_starts_on')->default(1);
            $table->unsignedTinyInteger('month_start_day')->default(1);
            $table->boolean('allow_negative_balance')->default(false);
            $table->bigInteger('low_balance_threshold_minor')->default(500_000);
            $table->boolean('privacy_mode')->default(false);
            $table->string('ui_density', 20)->default('comfortable');
            $table->boolean('sidebar_collapsed')->default(false);
            $table->string('default_landing_page', 50)->default('dashboard');
            $table->boolean('daily_reminder_enabled')->default(true);
            $table->char('daily_reminder_time', 5)->default('22:00');
            $table->boolean('email_privacy_mode')->default(true);
            $table->json('budget_alert_thresholds')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_settings');
    }
};

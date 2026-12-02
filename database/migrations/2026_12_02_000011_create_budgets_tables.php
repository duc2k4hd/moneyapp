<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('parent_budget_id')->nullable()->constrained('budgets')->nullOnDelete();
            $table->string('name', 120);
            $table->string('period_type', 20)->default('monthly');
            $table->unsignedBigInteger('limit_amount_minor');
            $table->string('rollover_mode', 25)->default('none');
            $table->unsignedBigInteger('rollover_cap_minor')->nullable();
            $table->json('alert_thresholds')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });

        Schema::create('budget_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('budget_id')->constrained('budgets')->cascadeOnDelete();
            $table->string('rule_type', 20); // category|account|tag
            $table->unsignedBigInteger('target_id');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['budget_id', 'rule_type']);
        });

        Schema::create('budget_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('budget_id')->constrained('budgets')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedBigInteger('base_limit_minor');
            $table->bigInteger('rollover_amount_minor')->default(0);
            $table->unsignedBigInteger('effective_limit_minor');
            $table->string('status', 20)->default('open');
            $table->timestamps();

            $table->unique(['budget_id', 'period_start', 'period_end'], 'uq_budget_period_range');
        });

        Schema::create('budget_rollovers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('from_period_id')->constrained('budget_periods')->cascadeOnDelete();
            $table->foreignId('to_period_id')->constrained('budget_periods')->cascadeOnDelete();
            $table->bigInteger('amount_minor');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('budget_alert_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('budget_period_id')->constrained('budget_periods')->cascadeOnDelete();
            $table->unsignedSmallInteger('threshold_percent');
            $table->timestamp('triggered_at')->useCurrent();

            $table->unique(['budget_period_id', 'threshold_percent'], 'uq_budget_alert_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('budget_alert_logs');
        Schema::dropIfExists('budget_rollovers');
        Schema::dropIfExists('budget_periods');
        Schema::dropIfExists('budget_rules');
        Schema::dropIfExists('budgets');
    }
};

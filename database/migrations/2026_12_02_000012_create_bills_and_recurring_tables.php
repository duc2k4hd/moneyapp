<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_rules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->string('transaction_type', 30);
            $table->unsignedBigInteger('amount_minor');
            $table->foreignId('source_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->foreignId('destination_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('payee_id')->nullable()->constrained('payees')->nullOnDelete();
            $table->string('frequency', 20);
            $table->unsignedSmallInteger('interval_value')->default(1);
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->boolean('is_end_of_month')->default(false);
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->date('next_run_date')->nullable();
            $table->boolean('auto_post')->default(false);
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'next_run_date']);
        });

        Schema::create('bills', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 150);
            $table->foreignId('payee_id')->nullable()->constrained('payees')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('expected_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->foreignId('recurring_rule_id')->nullable()->constrained('recurring_rules')->nullOnDelete();
            $table->unsignedBigInteger('expected_amount_minor');
            $table->unsignedBigInteger('actual_amount_minor')->nullable();
            $table->unsignedBigInteger('paid_amount_minor')->default(0);
            $table->date('issue_date')->nullable();
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->string('status', 20)->default('unpaid');
            $table->json('reminder_days')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['user_id', 'status', 'due_date']);
        });

        Schema::create('bill_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bill_id')->constrained('bills')->cascadeOnDelete();
            $table->foreignId('transaction_id')->unique()->constrained('transactions')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->date('paid_date');
            $table->timestamps();
        });

        Schema::create('recurring_occurrences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('recurring_rule_id')->constrained('recurring_rules')->cascadeOnDelete();
            $table->date('scheduled_date');
            $table->unsignedBigInteger('expected_amount_minor');
            $table->string('status', 20)->default('pending');
            $table->foreignId('transaction_id')->nullable()->unique()->constrained('transactions')->nullOnDelete();
            $table->foreignId('bill_id')->nullable()->constrained('bills')->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['recurring_rule_id', 'scheduled_date'], 'uq_recurring_rule_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_occurrences');
        Schema::dropIfExists('bill_payments');
        Schema::dropIfExists('bills');
        Schema::dropIfExists('recurring_rules');
    }
};

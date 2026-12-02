<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('direction', 20); // payable|receivable
            $table->string('name', 150);
            $table->string('counterparty_name', 120);
            $table->foreignId('payee_id')->nullable()->constrained('payees')->nullOnDelete();
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignId('settlement_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->date('origin_date');
            $table->date('due_date')->nullable();
            $table->unsignedBigInteger('principal_minor');
            $table->unsignedBigInteger('principal_paid_minor')->default(0);
            $table->unsignedBigInteger('interest_accrued_minor')->default(0);
            $table->unsignedBigInteger('interest_paid_minor')->default(0);
            $table->unsignedBigInteger('fee_paid_minor')->default(0);
            $table->unsignedInteger('interest_rate_bps')->default(0);
            $table->string('interest_method', 25)->default('none');
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['user_id', 'direction', 'status']);
        });

        Schema::create('debt_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('debt_id')->constrained('debts')->cascadeOnDelete();
            $table->unsignedSmallInteger('installment_no');
            $table->date('due_date');
            $table->unsignedBigInteger('principal_minor');
            $table->unsignedBigInteger('interest_minor')->default(0);
            $table->unsignedBigInteger('fee_minor')->default(0);
            $table->string('status', 20)->default('pending');
            $table->timestamps();
        });

        Schema::create('debt_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('debt_id')->constrained('debts')->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->unsignedBigInteger('principal_minor')->default(0);
            $table->unsignedBigInteger('interest_minor')->default(0);
            $table->unsignedBigInteger('fee_minor')->default(0);
            $table->date('paid_date');
            $table->timestamps();
        });

        Schema::create('credit_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('financial_account_id')->unique()->constrained('financial_accounts')->restrictOnDelete();
            $table->string('bank_name', 100);
            $table->char('last_four', 4);
            $table->unsignedBigInteger('credit_limit_minor');
            $table->unsignedTinyInteger('statement_day');
            $table->unsignedTinyInteger('payment_due_day');
            $table->unsignedTinyInteger('grace_days')->default(15);
            $table->timestamps();
        });

        Schema::create('credit_statements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('credit_card_id')->constrained('credit_cards')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->date('due_date');
            $table->bigInteger('statement_balance_minor')->default(0);
            $table->unsignedBigInteger('minimum_payment_minor')->default(0);
            $table->unsignedBigInteger('paid_amount_minor')->default(0);
            $table->string('status', 20)->default('open');
            $table->timestamp('reconciled_at')->nullable();
            $table->timestamps();

            $table->unique(['credit_card_id', 'period_end'], 'uq_cc_statement_end');
        });

        Schema::create('installments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('debt_id')->nullable()->constrained('debts')->nullOnDelete();
            $table->foreignId('credit_card_id')->nullable()->constrained('credit_cards')->nullOnDelete();
            $table->string('name', 150);
            $table->unsignedBigInteger('total_price_minor');
            $table->unsignedBigInteger('down_payment_minor')->default(0);
            $table->unsignedBigInteger('financed_amount_minor');
            $table->unsignedSmallInteger('term_months');
            $table->unsignedInteger('interest_rate_bps')->default(0);
            $table->string('interest_method', 25)->default('none');
            $table->unsignedBigInteger('conversion_fee_minor')->default(0);
            $table->date('start_date');
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('installment_schedules', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('installment_id')->constrained('installments')->cascadeOnDelete();
            $table->unsignedSmallInteger('period_no');
            $table->date('due_date');
            $table->unsignedBigInteger('principal_minor');
            $table->unsignedBigInteger('interest_minor')->default(0);
            $table->unsignedBigInteger('fee_minor')->default(0);
            $table->string('status', 20)->default('unpaid');
            $table->timestamps();

            $table->unique(['installment_id', 'period_no'], 'uq_installment_period');
        });

        Schema::create('installment_payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('installment_schedule_id')->constrained('installment_schedules')->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->date('paid_date');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installment_payments');
        Schema::dropIfExists('installment_schedules');
        Schema::dropIfExists('installments');
        Schema::dropIfExists('credit_statements');
        Schema::dropIfExists('credit_cards');
        Schema::dropIfExists('debt_payments');
        Schema::dropIfExists('debt_schedules');
        Schema::dropIfExists('debts');
    }
};

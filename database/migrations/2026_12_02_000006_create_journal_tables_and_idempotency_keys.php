<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('entry_number', 32)->unique();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->string('entry_type', 20)->default('normal');
            $table->date('effective_date');
            $table->timestamp('posted_at');
            $table->string('description', 255);
            $table->unsignedBigInteger('total_debit_minor');
            $table->unsignedBigInteger('total_credit_minor');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'effective_date']);
            $table->index('transaction_id');
        });

        Schema::create('journal_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('ledger_account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->restrictOnDelete();
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('direction', 10);
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3)->default('VND');
            $table->decimal('exchange_rate', 20, 8)->default('1.00000000');
            $table->unsignedBigInteger('base_amount_minor');
            $table->string('memo', 255)->nullable();
            $table->unsignedSmallInteger('line_order')->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->index(['ledger_account_id', 'journal_entry_id'], 'idx_jl_ledger_entry');
            $table->index(['financial_account_id', 'journal_entry_id'], 'idx_jl_account_entry');
            $table->index('category_id');
        });

        Schema::create('transaction_reversals', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('original_transaction_id')->nullable();
            $table->foreignId('original_entry_id')->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->foreignId('reversal_entry_id')->unique()->constrained('journal_entries')->restrictOnDelete();
            $table->string('reversal_type', 20)->default('void');
            $table->string('reason', 255);
            $table->foreignId('reversed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('reversed_at')->useCurrent();

            $table->index('original_transaction_id');
        });

        Schema::create('idempotency_keys', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('scope', 50);
            $table->char('key_hash', 64);
            $table->string('status', 20)->default('processing');
            $table->json('response_payload')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->unique(['user_id', 'scope', 'key_hash'], 'uq_idempotency_user_scope_key');
            $table->index('expires_at');
        });

        // Ràng buộc mức CSDL trên MySQL 8+/9.1 đảm bảo tuyệt đối cân bằng Debit = Credit > 0
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE journal_entries ADD CONSTRAINT chk_je_balanced CHECK (total_debit_minor = total_credit_minor AND total_debit_minor > 0)');
            DB::statement('ALTER TABLE journal_lines ADD CONSTRAINT chk_jl_positive CHECK (amount_minor > 0 AND base_amount_minor > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('transaction_reversals');
        Schema::dropIfExists('journal_lines');
        Schema::dropIfExists('journal_entries');
    }
};

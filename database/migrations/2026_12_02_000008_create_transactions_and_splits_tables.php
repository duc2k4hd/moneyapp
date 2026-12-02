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
        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('code', 32)->unique();
            $table->string('type', 30);
            $table->string('title', 200);
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency_code', 3)->default('VND');
            $table->decimal('exchange_rate', 20, 8)->default('1.00000000');
            $table->unsignedBigInteger('base_amount_minor');
            $table->unsignedBigInteger('fee_amount_minor')->default(0);
            $table->foreignId('source_account_id')->nullable()->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignId('destination_account_id')->nullable()->constrained('financial_accounts')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->foreignId('payee_id')->nullable()->constrained('payees')->nullOnDelete();
            $table->string('payment_method', 30)->nullable();
            $table->dateTime('occurred_at');
            $table->date('effective_date');
            $table->date('due_date')->nullable();
            $table->string('status', 20)->default('posted');
            $table->string('reconciliation_status', 20)->default('unreconciled');
            $table->string('cash_flow_group', 30);
            $table->boolean('is_reconciliation_adjustment')->default(false);
            $table->foreignId('related_transaction_id')->nullable()->constrained('transactions')->restrictOnDelete();
            $table->string('bank_reference', 100)->nullable();
            $table->string('external_id', 128)->nullable();
            $table->char('fingerprint', 64)->nullable();
            $table->string('source_origin', 30)->default('manual');
            $table->text('notes')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->index(['user_id', 'effective_date', 'status'], 'idx_tx_user_date_status');
            $table->index(['user_id', 'type', 'effective_date'], 'idx_tx_user_type_date');
            $table->index(['source_account_id', 'effective_date'], 'idx_tx_src_date');
            $table->index(['destination_account_id', 'effective_date'], 'idx_tx_dst_date');
            $table->index(['category_id', 'effective_date'], 'idx_tx_cat_date');
            $table->unique(['user_id', 'source_account_id', 'external_id'], 'uq_tx_external_id');
            $table->index(['user_id', 'fingerprint'], 'idx_tx_fingerprint');
        });

        Schema::create('transaction_splits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->unsignedBigInteger('base_amount_minor');
            $table->string('notes')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('transaction_tags', function (Blueprint $table): void {
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->primary(['transaction_id', 'tag_id']);
        });

        Schema::create('transaction_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->string('linkable_type', 60);
            $table->unsignedBigInteger('linkable_id');
            $table->string('link_role', 30);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['linkable_type', 'linkable_id']);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE transactions ADD CONSTRAINT chk_tx_positive CHECK (amount_minor > 0 AND base_amount_minor > 0)');
            DB::statement('ALTER TABLE transaction_splits ADD CONSTRAINT chk_tx_split_positive CHECK (amount_minor > 0 AND base_amount_minor > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_links');
        Schema::dropIfExists('transaction_tags');
        Schema::dropIfExists('transaction_splits');
        Schema::dropIfExists('transactions');
    }
};

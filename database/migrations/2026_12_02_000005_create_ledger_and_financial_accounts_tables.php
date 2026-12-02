<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ledger_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('code', 64)->nullable();
            $table->string('name', 150);
            $table->string('type', 20);
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'code'], 'uq_ledger_user_code');
            $table->index(['user_id', 'type']);
        });

        Schema::create('financial_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('ledger_account_id')->unique()->constrained('ledger_accounts')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('account_type', 30);
            $table->char('currency_code', 3)->default('VND');
            $table->string('institution_name', 120)->nullable();
            $table->char('last_four', 4)->nullable();
            $table->string('icon', 60)->default('wallet');
            $table->string('color', 20)->default('#2563EB');
            $table->bigInteger('opening_balance_minor')->default(0);
            $table->date('opening_date');
            $table->boolean('allow_negative')->default(false);
            $table->bigInteger('low_balance_threshold_minor')->nullable();
            $table->boolean('include_in_net_worth')->default(true);
            $table->boolean('include_in_available_cash')->default(true);
            $table->string('status', 20)->default('active');
            $table->integer('sort_order')->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->foreign('currency_code')->references('code')->on('currencies')->restrictOnDelete();
            $table->index(['user_id', 'status', 'sort_order'], 'idx_fa_user_status_sort');
        });

        Schema::create('account_balance_projections', function (Blueprint $table): void {
            $table->unsignedBigInteger('financial_account_id')->primary();
            $table->unsignedBigInteger('ledger_account_id')->unique();
            $table->bigInteger('posted_balance_minor')->default(0);
            $table->bigInteger('cleared_balance_minor')->default(0);
            $table->bigInteger('reconciled_balance_minor')->default(0);
            $table->unsignedBigInteger('last_journal_entry_id')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamp('updated_at')->useCurrent();

            $table->foreign('financial_account_id')->references('id')->on('financial_accounts')->restrictOnDelete();
            $table->foreign('ledger_account_id')->references('id')->on('ledger_accounts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_balance_projections');
        Schema::dropIfExists('financial_accounts');
        Schema::dropIfExists('ledger_accounts');
    }
};

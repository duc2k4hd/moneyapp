<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('savings_goals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('fund_type', 30); // linked_account | virtual_allocation
            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->unsignedBigInteger('target_amount');
            $table->unsignedBigInteger('current_amount')->default(0);
            $table->unsignedBigInteger('planned_monthly_amount')->default(0);
            $table->unsignedInteger('interest_rate_bps')->default(0);
            $table->date('target_date')->nullable();
            $table->string('status', 20)->default('active');
            $table->string('icon', 50)->nullable();
            $table->string('color', 20)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('savings_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('savings_goal_id')->constrained('savings_goals')->cascadeOnDelete();
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->cascadeOnDelete();
            $table->string('direction', 20); // allocate | release
            $table->unsignedBigInteger('amount');
            $table->date('occurred_date');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['savings_goal_id', 'occurred_date']);
        });

        Schema::create('savings_contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('savings_goal_id')->constrained('savings_goals')->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('contribution_type', 20); // deposit | withdraw | interest
            $table->unsignedBigInteger('amount');
            $table->date('occurred_date');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['savings_goal_id', 'occurred_date']);
        });

        Schema::create('assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->string('name', 150);
            $table->string('asset_type', 30);
            $table->boolean('is_standalone')->default(true);
            $table->boolean('include_in_net_worth')->default(true);
            $table->date('purchase_date')->nullable();
            $table->unsignedBigInteger('purchase_price')->default(0);
            $table->unsignedBigInteger('current_valuation')->default(0);
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('asset_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('action', 20); // buy | sell | fee | income
            $table->unsignedBigInteger('amount');
            $table->date('occurred_date');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'occurred_date']);
        });

        Schema::create('asset_valuations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('asset_id')->constrained('assets')->cascadeOnDelete();
            $table->unsignedBigInteger('valuation_amount');
            $table->date('valued_at');
            $table->string('source', 50)->default('manual');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'valued_at']);
        });

        Schema::create('investment_holdings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->cascadeOnDelete();
            $table->string('symbol', 30);
            $table->string('name', 150);
            $table->string('asset_type', 30)->default('stock');
            $table->unsignedBigInteger('quantity_scaled')->default(0); // 1.000000 unit = 1_000_000
            $table->unsignedBigInteger('avg_cost_minor')->default(0);
            $table->unsignedBigInteger('total_cost_minor')->default(0);
            $table->unsignedBigInteger('market_price_minor')->default(0);
            $table->bigInteger('realized_gain_minor')->default(0);
            $table->timestamps();

            $table->unique(['financial_account_id', 'symbol']);
        });

        Schema::create('investment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('investment_holding_id')->constrained('investment_holdings')->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('action', 20); // buy | sell | dividend
            $table->unsignedBigInteger('quantity_scaled')->default(0);
            $table->unsignedBigInteger('unit_price_minor')->default(0);
            $table->unsignedBigInteger('fee_minor')->default(0);
            $table->unsignedBigInteger('gross_amount_minor');
            $table->bigInteger('realized_gain_minor')->default(0);
            $table->date('occurred_date');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['investment_holding_id', 'occurred_date'], 'idx_inv_tx_holding_date');
        });

        Schema::create('balance_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('snapshot_date');
            $table->bigInteger('total_assets');
            $table->bigInteger('total_liabilities');
            $table->bigInteger('net_worth');
            $table->bigInteger('available_cash');
            $table->json('breakdown_json')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'snapshot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('balance_snapshots');
        Schema::dropIfExists('investment_transactions');
        Schema::dropIfExists('investment_holdings');
        Schema::dropIfExists('asset_valuations');
        Schema::dropIfExists('asset_transactions');
        Schema::dropIfExists('assets');
        Schema::dropIfExists('savings_contributions');
        Schema::dropIfExists('savings_allocations');
        Schema::dropIfExists('savings_goals');
    }
};

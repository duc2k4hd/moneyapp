<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->string('period_type', 20)->default('monthly');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'start_date', 'end_date']);
        });

        Schema::create('financial_plan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('financial_plan_id')->constrained('financial_plans')->cascadeOnDelete();
            $table->string('item_type', 30);
            $table->string('title', 150);
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('financial_account_id')->nullable()->constrained('financial_accounts')->nullOnDelete();
            $table->unsignedBigInteger('planned_amount_minor');
            $table->date('planned_date');
            $table->string('status', 20)->default('planned');
            $table->foreignId('linked_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->foreignId('carried_from_item_id')->nullable()->constrained('financial_plan_items')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_plan_items');
        Schema::dropIfExists('financial_plans');
    }
};

<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->foreignId('ledger_account_id')->constrained('ledger_accounts')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('type', 20);
            $table->string('expense_nature', 20)->nullable();
            $table->string('icon', 60)->default('tag');
            $table->string('color', 20)->default('#64748B');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_archived')->default(false);
            $table->integer('sort_order')->default(0);
            $table->foreignId('merged_into_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'type', 'is_archived', 'sort_order'], 'idx_cat_user_type_sort');
        });

        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 60);
            $table->string('color', 20)->default('#64748B');
            $table->timestamps();

            $table->unique(['user_id', 'name'], 'uq_tag_user_name');
        });

        Schema::create('payees', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('type', 20)->default('merchant');
            $table->foreignId('default_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payees');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
    }
};

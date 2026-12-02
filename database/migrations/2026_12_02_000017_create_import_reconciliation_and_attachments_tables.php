<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->cascadeOnDelete();
            $table->string('filename', 255);
            $table->string('status', 20)->default('preview'); // preview | imported | failed
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('imported_rows')->default(0);
            $table->unsignedInteger('duplicate_rows')->default(0);
            $table->timestamps();
        });

        Schema::create('import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_batch_id')->constrained('import_batches')->cascadeOnDelete();
            $table->unsignedInteger('row_number');
            $table->json('raw_payload');
            $table->string('fingerprint', 64);
            $table->date('occurred_date');
            $table->string('type', 30);
            $table->unsignedBigInteger('amount_minor');
            $table->string('title', 255);
            $table->string('status', 20)->default('ready'); // ready | duplicate | imported | skipped | error
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('error_message', 255)->nullable();
            $table->timestamps();

            $table->index(['import_batch_id', 'status']);
            $table->index(['fingerprint']);
        });

        Schema::create('reconciliations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->cascadeOnDelete();
            $table->date('reconciled_date');
            $table->bigInteger('statement_balance_minor');
            $table->bigInteger('system_balance_minor');
            $table->bigInteger('difference_minor');
            $table->foreignId('adjustment_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('status', 20)->default('pending'); // matched | adjusted | pending
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['financial_account_id', 'reconciled_date']);
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('attachable_type', 100)->nullable();
            $table->unsignedBigInteger('attachable_id')->nullable();
            $table->string('disk', 40)->default('protected_media');
            $table->string('storage_path', 255);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('sha256', 64);
            $table->timestamps();

            $table->index(['attachable_type', 'attachable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('reconciliations');
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('import_batches');
    }
};

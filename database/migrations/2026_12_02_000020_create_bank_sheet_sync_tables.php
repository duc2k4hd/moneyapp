<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_sheet_syncs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('financial_account_id')->constrained('financial_accounts')->cascadeOnDelete();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('bank_name', 80);
            $table->string('bank_account_number', 60);
            // Chuẩn hóa bỏ số 0 đầu & khoảng trắng để UNIQUE tuyệt đối toàn hệ thống -> chặn hoàn toàn việc thành viên khác gắn trùng STK
            $table->string('normalized_account_number', 60)->unique();
            $table->string('spreadsheet_id', 120);
            $table->string('sheet_gid', 40)->default('0');
            $table->string('daily_sync_time', 5)->default('23:00'); // HH:mm theo Asia/Ho_Chi_Minh
            $table->boolean('month_end_sync_enabled')->default(true); // Cuối tháng bắt đầu đồng bộ từ 22:00
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('last_synced_tx_at')->nullable();
            $table->date('last_auto_sync_date')->nullable();
            $table->string('last_sync_status', 20)->nullable(); // ok | error
            $table->text('last_sync_message')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'daily_sync_time']);
        });

        Schema::create('bank_sheet_sync_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bank_sheet_sync_id')->constrained('bank_sheet_syncs')->cascadeOnDelete();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->string('reference_code', 120)->nullable();
            $table->string('fingerprint', 64);
            $table->timestamp('transaction_at');
            $table->string('direction', 10); // in | out
            $table->unsignedBigInteger('amount_minor');
            $table->bigInteger('accumulated_minor')->nullable();
            $table->string('content', 255)->nullable();
            $table->timestamps();

            $table->unique(['bank_sheet_sync_id', 'reference_code'], 'uniq_sync_ref_code');
            $table->unique(['bank_sheet_sync_id', 'fingerprint'], 'uniq_sync_fingerprint');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_sheet_sync_logs');
        Schema::dropIfExists('bank_sheet_syncs');
    }
};

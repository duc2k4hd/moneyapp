<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('report_type', 40); // cash_flow | income_expense | forecast
            $table->date('period_start');
            $table->date('period_end');
            $table->string('scope_hash', 64);
            $table->json('payload_json');
            $table->timestamp('generated_at');
            $table->timestamps();

            $table->unique(['user_id', 'report_type', 'period_start', 'period_end', 'scope_hash'], 'uniq_report_snapshot_scope');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_snapshots');
    }
};

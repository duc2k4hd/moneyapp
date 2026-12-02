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
        Schema::create('currencies', function (Blueprint $table): void {
            $table->char('code', 3)->primary();
            $table->string('name', 64);
            $table->string('symbol', 10);
            $table->unsignedTinyInteger('decimal_places')->default(0);
            $table->char('thousands_separator', 1)->default('.');
            $table->char('decimal_separator', 1)->default(',');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->id();
            $table->char('from_currency', 3);
            $table->char('to_currency', 3);
            $table->decimal('rate', 20, 8);
            $table->date('effective_date');
            $table->string('source', 50)->default('manual');
            $table->timestamps();

            $table->foreign('from_currency')->references('code')->on('currencies')->restrictOnDelete();
            $table->foreign('to_currency')->references('code')->on('currencies')->restrictOnDelete();
            $table->unique(['from_currency', 'to_currency', 'effective_date'], 'uq_exchange_rate_date');
        });

        // Seed tiền tệ mặc định VND và USD ngay trong migration nền tảng
        DB::table('currencies')->insert([
            [
                'code' => 'VND',
                'name' => 'Đồng Việt Nam',
                'symbol' => '₫',
                'decimal_places' => 0,
                'thousands_separator' => '.',
                'decimal_separator' => ',',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'code' => 'USD',
                'name' => 'Đô la Mỹ',
                'symbol' => '$',
                'decimal_places' => 2,
                'thousands_separator' => ',',
                'decimal_separator' => '.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('currencies');
    }
};

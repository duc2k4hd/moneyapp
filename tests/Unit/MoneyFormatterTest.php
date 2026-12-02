<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\FinancialInvariantException;
use App\Services\MoneyFormatter;
use Tests\TestCase;

class MoneyFormatterTest extends TestCase
{
    public function test_format_vnd_standard_and_signed(): void
    {
        $this->assertSame('1.000.000 ₫', MoneyFormatter::format(1_000_000));
        $this->assertSame('+15.000.000 ₫', MoneyFormatter::format(15_000_000, 'VND', true));
        $this->assertSame('−65.000 ₫', MoneyFormatter::format(-65_000));
        $this->assertSame('0 ₫', MoneyFormatter::format(0, 'VND', true));
    }

    public function test_format_privacy_mode_masks_amount_and_length(): void
    {
        $maskedSmall = MoneyFormatter::format(50_000, 'VND', false, true);
        $maskedLarge = MoneyFormatter::format(999_000_000, 'VND', false, true);

        $this->assertSame('•••••••• ₫', $maskedSmall);
        $this->assertSame($maskedSmall, $maskedLarge);
    }

    public function test_format_compact_labels(): void
    {
        $this->assertSame('12,5 triệu', MoneyFormatter::formatCompact(12_500_000));
        $this->assertSame('1,5 tỷ', MoneyFormatter::formatCompact(1_500_000_000));
        $this->assertSame('−500 nghìn', MoneyFormatter::formatCompact(-500_000));
    }

    public function test_parse_vnd_input_accepts_valid_formats(): void
    {
        $this->assertSame(1_000_000, MoneyFormatter::parseInput('1.000.000 ₫'));
        $this->assertSame(65_000, MoneyFormatter::parseInput('65000'));
        $this->assertSame(-50_000, MoneyFormatter::parseInput('−50.000'));
    }

    public function test_parse_vnd_input_rejects_invalid_decimals_or_malformed_grouping(): void
    {
        $this->expectException(FinancialInvariantException::class);
        MoneyFormatter::parseInput('100.50');
    }
}

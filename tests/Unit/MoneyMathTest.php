<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\FinancialInvariantException;
use App\Services\MoneyMath;
use PHPUnit\Framework\TestCase;

class MoneyMathTest extends TestCase
{
    public function test_multiply_and_round_half_up_precisely(): void
    {
        $this->assertSame(105, MoneyMath::multiplyAndRound(100, '1.05'));
        $this->assertSame(3, MoneyMath::multiplyAndRound(5, '0.5'));
        $this->assertSame(-3, MoneyMath::multiplyAndRound(-5, '0.5'));
        $this->assertSame(15000000, MoneyMath::multiplyAndRound(10000000, '1.5'));
    }

    public function test_divide_and_round_throws_on_zero(): void
    {
        $this->assertSame(3333333, MoneyMath::divideAndRound(10_000_000, '3'));

        $this->expectException(FinancialInvariantException::class);
        MoneyMath::divideAndRound(10_000_000, '0');
    }

    public function test_percentage_returns_null_when_denominator_is_zero_or_negative(): void
    {
        $this->assertNull(MoneyMath::percentage(100_000, 0));
        $this->assertNull(MoneyMath::percentage(100_000, -500));
        $this->assertSame('37.5', MoneyMath::percentage(7_500_000, 20_000_000, 1));
        $this->assertSame('133.3', MoneyMath::percentage(2_000_000, 1_500_000, 1));
    }

    public function test_allocate_equal_conserves_total_to_single_dong(): void
    {
        $parts = MoneyMath::allocateEqual(10_000_000, 3);

        $this->assertSame([3_333_333, 3_333_333, 3_333_334], $parts);
        $this->assertSame(10_000_000, array_sum($parts));
    }

    public function test_allocate_by_weights_conserves_total(): void
    {
        $parts = MoneyMath::allocateByWeights(1_000_000, ['30', '40', '30']);
        $this->assertSame([300_000, 400_000, 300_000], $parts);

        $oddParts = MoneyMath::allocateByWeights(100, ['1', '1', '1', '0']);
        $this->assertSame([33, 33, 34, 0], $oddParts);
        $this->assertSame(100, array_sum($oddParts));
    }

    public function test_convert_currency_between_usd_cents_and_vnd(): void
    {
        // $10.50 (1050 cents) * 25,400 VND/USD = 266,700 VND
        $vnd = MoneyMath::convertCurrency(1050, '25400', 2, 0);
        $this->assertSame(266_700, $vnd);
    }
}

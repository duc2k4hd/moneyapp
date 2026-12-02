<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\InvalidMathExpressionException;
use App\Services\SafeMathParser;
use PHPUnit\Framework\TestCase;

class SafeMathParserTest extends TestCase
{
    public function test_evaluates_vietnamese_quick_add_expressions(): void
    {
        $this->assertSame(55_000, SafeMathParser::evaluateToMinor('35.000 + 20.000'));
        $this->assertSame(300_000, SafeMathParser::evaluateToMinor('150.000 × 2'));
        $this->assertSame(450_000, SafeMathParser::evaluateToMinor('500.000 − 50.000'));
        $this->assertSame(120_000, SafeMathParser::evaluateToMinor('(30.000 + 10.000) * 3'));
        $this->assertSame(33_333, SafeMathParser::evaluateToMinor('100.000 ÷ 3'));
    }

    public function test_blocks_code_injection_attempts(): void
    {
        $this->expectException(InvalidMathExpressionException::class);
        SafeMathParser::evaluateToMinor('phpinfo(); 1+1');
    }

    public function test_blocks_division_by_zero(): void
    {
        $this->expectException(InvalidMathExpressionException::class);
        SafeMathParser::evaluateToMinor('50.000 / 0');
    }

    public function test_blocks_mismatched_parentheses(): void
    {
        $this->expectException(InvalidMathExpressionException::class);
        SafeMathParser::evaluateToMinor('(50.000 + 10.000');
    }
}

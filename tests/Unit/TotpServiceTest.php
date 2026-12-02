<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\TotpService;
use PHPUnit\Framework\TestCase;

class TotpServiceTest extends TestCase
{
    public function test_generates_secret_and_verifies_valid_totp_code(): void
    {
        $secret = TotpService::generateSecret();
        $timestamp = 1_700_000_000;
        $timeSlice = (int) floor($timestamp / 30);

        $code = TotpService::computeTotp($secret, $timeSlice);

        $this->assertSame(6, strlen($code));
        $this->assertTrue(TotpService::verifyCode($secret, $code, 1, $timestamp));
        $this->assertFalse(TotpService::verifyCode($secret, '000000', 0, $timestamp));
    }

    public function test_generates_unique_recovery_codes(): void
    {
        $codes = TotpService::generateRecoveryCodes(8);

        $this->assertCount(8, $codes);
        $this->assertCount(8, array_unique($codes));
    }
}

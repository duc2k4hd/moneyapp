<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DateBoundaryHelper;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class DateBoundaryHelperTest extends TestCase
{
    public function test_effective_date_respects_ho_chi_minh_timezone_boundaries(): void
    {
        // 2026-12-02 17:05:00 UTC === 2026-12-03 00:05:00 Asia/Ho_Chi_Minh
        $utcMidnightCross = CarbonImmutable::parse('2026-12-02 17:05:00', 'UTC');
        $this->assertSame('2026-12-03', DateBoundaryHelper::toEffectiveDate($utcMidnightCross));

        // 2026-12-02 16:59:59 UTC === 2026-12-02 23:59:59 Asia/Ho_Chi_Minh
        $beforeMidnightVn = CarbonImmutable::parse('2026-12-02 16:59:59', 'UTC');
        $this->assertSame('2026-12-02', DateBoundaryHelper::toEffectiveDate($beforeMidnightVn));
    }

    public function test_week_range_starts_on_monday(): void
    {
        // 2026-12-02 là Thứ Tư
        $range = DateBoundaryHelper::weekRange('2026-12-02');

        $this->assertSame('2026-11-30', $range['start']); // Thứ Hai
        $this->assertSame('2026-12-06', $range['end']);   // Chủ Nhật
    }

    public function test_month_cycle_range_handles_standard_and_custom_start_days(): void
    {
        $standard = DateBoundaryHelper::monthCycleRange(2024, 2, 1); // Năm nhuận 2024
        $this->assertSame(['start' => '2024-02-01', 'end' => '2024-02-29'], $standard);

        $custom = DateBoundaryHelper::monthCycleRange(2026, 12, 5);
        $this->assertSame(['start' => '2026-12-05', 'end' => '2027-01-04'], $custom);
    }

    public function test_format_date_and_datetime_follow_vietnamese_standard(): void
    {
        $dt = CarbonImmutable::parse('2026-12-02 09:15:00', 'Asia/Ho_Chi_Minh');
        $this->assertSame('02/12/2026', DateBoundaryHelper::formatDate($dt));
        $this->assertSame('02/12/2026 09:15', DateBoundaryHelper::formatDateTime($dt));
    }
}

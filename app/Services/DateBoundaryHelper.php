<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Chuẩn hóa ranh giới ngày, giờ, tuần, tháng theo múi giờ nghiệp vụ Asia/Ho_Chi_Minh.
 * Tuyệt đối không dùng created_at UTC làm ngày thống kê giao dịch.
 */
final class DateBoundaryHelper
{
    public static function businessTimezone(): string
    {
        return (string) config('moneyapp.timezone', 'Asia/Ho_Chi_Minh');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::businessTimezone());
    }

    public static function todayString(): string
    {
        return self::now()->toDateString();
    }

    /**
     * Tính effective_date (Y-m-d) theo múi giờ nghiệp vụ từ một mốc thời gian bất kỳ.
     */
    public static function toEffectiveDate(CarbonInterface|string $occurredAt): string
    {
        $tz = self::businessTimezone();

        $carbon = $occurredAt instanceof CarbonInterface
            ? CarbonImmutable::instance($occurredAt)->setTimezone($tz)
            : CarbonImmutable::parse($occurredAt, $tz)->setTimezone($tz);

        return $carbon->toDateString();
    }

    /**
     * Chuyển thời gian người dùng nhập (giả định theo Asia/Ho_Chi_Minh nếu chưa có offset) sang UTC để lưu DB.
     */
    public static function toUtcForStorage(CarbonInterface|string $businessDateTime): CarbonImmutable
    {
        $tz = self::businessTimezone();

        $carbon = $businessDateTime instanceof CarbonInterface
            ? CarbonImmutable::instance($businessDateTime)
            : CarbonImmutable::parse($businessDateTime, $tz);

        return $carbon->setTimezone('UTC');
    }

    public static function formatDate(CarbonInterface|string $date): string
    {
        $tz = self::businessTimezone();
        $carbon = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)->setTimezone($tz)
            : CarbonImmutable::parse($date, $tz)->setTimezone($tz);

        return $carbon->format((string) config('moneyapp.formats.date', 'd/m/Y'));
    }

    public static function formatDateTime(CarbonInterface|string $dateTime): string
    {
        $tz = self::businessTimezone();
        $carbon = $dateTime instanceof CarbonInterface
            ? CarbonImmutable::instance($dateTime)->setTimezone($tz)
            : CarbonImmutable::parse($dateTime, $tz)->setTimezone($tz);

        return $carbon->format((string) config('moneyapp.formats.datetime', 'd/m/Y H:i'));
    }

    /**
     * Trả về [start_date, end_date] của tuần chứa $date, bắt đầu từ Thứ Hai.
     *
     * @return array{start: string, end: string}
     */
    public static function weekRange(CarbonInterface|string $date): array
    {
        $tz = self::businessTimezone();
        $carbon = $date instanceof CarbonInterface
            ? CarbonImmutable::instance($date)->setTimezone($tz)
            : CarbonImmutable::parse($date, $tz)->setTimezone($tz);

        $start = $carbon->startOfWeek(CarbonInterface::MONDAY);
        $end = $start->addDays(6);

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
        ];
    }

    /**
     * Trả về [start_date, end_date] của kỳ tháng tùy chỉnh (VD: từ ngày 5 tháng này đến ngày 4 tháng sau).
     * Xử lý an toàn tháng ngắn 28/29/30 ngày.
     *
     * @return array{start: string, end: string}
     */
    public static function monthCycleRange(int $year, int $month, int $monthStartDay = 1): array
    {
        $tz = self::businessTimezone();
        $safeStartDay = max(1, min(28, $monthStartDay));

        $start = CarbonImmutable::create($year, $month, $safeStartDay, 0, 0, 0, $tz);
        $end = $safeStartDay === 1
            ? $start->endOfMonth()
            : $start->addMonthNoOverflow()->subDay();

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
        ];
    }
}

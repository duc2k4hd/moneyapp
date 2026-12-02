<?php

declare(strict_types=1);

namespace App\Domain\Recurrence\Services;

use App\Enums\RecurrenceFrequency;
use App\Models\RecurringRule;
use Carbon\CarbonImmutable;

/**
 * Tính toán ngày kỳ tiếp theo cho giao dịch định kỳ,
 * xử lý chính xác tháng 28/29/30/31 ngày và năm nhuận.
 */
final class RecurrenceDateCalculator
{
    public function nextDate(RecurringRule $rule, string $currentScheduledDate): ?string
    {
        $tz = config('moneyapp.timezone', 'Asia/Ho_Chi_Minh');
        $current = CarbonImmutable::createFromFormat('Y-m-d', $currentScheduledDate, $tz);
        $interval = max(1, (int) $rule->interval_value);

        $next = match ($rule->frequency) {
            RecurrenceFrequency::Daily => $current->addDays($interval),
            RecurrenceFrequency::Weekly => $current->addWeeks($interval),
            RecurrenceFrequency::Monthly => $this->addMonthsAnchored($current, $interval, $rule->day_of_month ?? $rule->start_date->day, $rule->is_end_of_month),
            RecurrenceFrequency::Quarterly => $this->addMonthsAnchored($current, $interval * 3, $rule->day_of_month ?? $rule->start_date->day, $rule->is_end_of_month),
            RecurrenceFrequency::Yearly => $this->addMonthsAnchored($current, $interval * 12, $rule->day_of_month ?? $rule->start_date->day, $rule->is_end_of_month),
        };

        if ($rule->end_date !== null && $next->toDateString() > $rule->end_date->toDateString()) {
            return null;
        }

        return $next->toDateString();
    }

    private function addMonthsAnchored(
        CarbonImmutable $current,
        int $monthsToAdd,
        int $anchorDay,
        bool $isEndOfMonth,
    ): CarbonImmutable {
        $targetMonthStart = $current->startOfMonth()->addMonths($monthsToAdd);

        if ($isEndOfMonth) {
            return $targetMonthStart->endOfMonth();
        }

        $daysInTargetMonth = $targetMonthStart->daysInMonth;
        $safeDay = min(max(1, $anchorDay), $daysInTargetMonth);

        return $targetMonthStart->setDay($safeDay);
    }
}

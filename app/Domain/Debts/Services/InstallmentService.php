<?php

declare(strict_types=1);

namespace App\Domain\Debts\Services;

use App\Enums\InterestMethod;
use App\Exceptions\FinancialInvariantException;
use App\Models\Installment;
use App\Models\InstallmentSchedule;
use App\Services\MoneyMath;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class InstallmentService
{
    /**
     * Tạo kế hoạch trả góp và sinh bảng lịch từng kỳ bảo toàn 100% gốc tài trợ.
     *
     * @param  array<string, mixed>  $data
     */
    public function createInstallment(int $userId, array $data): Installment
    {
        $totalPrice = (int) $data['total_price_minor'];
        $downPayment = (int) ($data['down_payment_minor'] ?? 0);
        $termMonths = (int) $data['term_months'];

        if ($totalPrice <= 0 || $downPayment < 0 || $downPayment >= $totalPrice) {
            throw new FinancialInvariantException('Giá trị trả góp và số tiền trả trước không hợp lệ.');
        }

        if ($termMonths < 1 || $termMonths > 360) {
            throw new FinancialInvariantException('Số kỳ trả góp phải từ 1 đến 360 tháng.');
        }

        $financed = $totalPrice - $downPayment;
        $method = $data['interest_method'] instanceof InterestMethod
            ? $data['interest_method']
            : InterestMethod::from((string) ($data['interest_method'] ?? 'none'));
        $rateBps = (int) ($data['interest_rate_bps'] ?? 0);

        return DB::transaction(function () use ($userId, $data, $totalPrice, $downPayment, $financed, $termMonths, $method, $rateBps): Installment {
            $installment = Installment::create([
                'user_id' => $userId,
                'debt_id' => $data['debt_id'] ?? null,
                'credit_card_id' => $data['credit_card_id'] ?? null,
                'name' => (string) $data['name'],
                'total_price_minor' => $totalPrice,
                'down_payment_minor' => $downPayment,
                'financed_amount_minor' => $financed,
                'term_months' => $termMonths,
                'interest_rate_bps' => $rateBps,
                'interest_method' => $method,
                'conversion_fee_minor' => (int) ($data['conversion_fee_minor'] ?? 0),
                'start_date' => $data['start_date'],
                'status' => 'active',
            ]);

            // Bảo toàn gốc tuyệt đối: phần dư cộng vào kỳ cuối
            $principals = MoneyMath::allocateEqual($financed, $termMonths);
            $startDate = CarbonImmutable::parse((string) $data['start_date']);
            $monthlyRate = bcdiv((string) $rateBps, '120000', 12); // bps / 10000 / 12
            $remainingPrincipal = $financed;

            for ($k = 0; $k < $termMonths; $k++) {
                $principalK = $principals[$k];
                $interestK = match ($method) {
                    InterestMethod::None, InterestMethod::Manual => 0,
                    InterestMethod::Fixed => MoneyMath::multiplyAndRound($financed, $monthlyRate),
                    InterestMethod::ReducingBalance => MoneyMath::multiplyAndRound($remainingPrincipal, $monthlyRate),
                };

                InstallmentSchedule::create([
                    'installment_id' => $installment->id,
                    'period_no' => $k + 1,
                    'due_date' => $startDate->addMonthsNoOverflow($k)->toDateString(),
                    'principal_minor' => $principalK,
                    'interest_minor' => $interestK,
                    'fee_minor' => $k === 0 ? (int) ($data['conversion_fee_minor'] ?? 0) : 0,
                    'status' => 'unpaid',
                ]);

                $remainingPrincipal -= $principalK;
            }

            return $installment->load('schedules');
        });
    }
}

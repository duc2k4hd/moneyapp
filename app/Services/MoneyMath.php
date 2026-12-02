<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\FinancialInvariantException;

/**
 * Bộ tính toán tiền tệ chính xác theo đơn vị nhỏ nhất (minor_unit) dùng bcmath.
 * Tuyệt đối không sử dụng float hoặc double trong tính toán tài chính.
 */
final class MoneyMath
{
    private const int BC_SCALE = 12;

    /**
     * Nhân số tiền nguyên với hệ số thập phân và làm tròn HALF_UP về số nguyên minor_unit.
     */
    public static function multiplyAndRound(int $amountMinor, string $factor): int
    {
        self::assertValidDecimalString($factor);

        $product = bcmul((string) $amountMinor, $factor, self::BC_SCALE);

        return self::roundHalfUp($product);
    }

    /**
     * Chia số tiền nguyên cho số chia thập phân và làm tròn HALF_UP về số nguyên minor_unit.
     */
    public static function divideAndRound(int $amountMinor, string $divisor): int
    {
        self::assertValidDecimalString($divisor);

        if (bccomp($divisor, '0', self::BC_SCALE) === 0) {
            throw new FinancialInvariantException('Không thể chia số tiền cho 0.');
        }

        $quotient = bcdiv((string) $amountMinor, $divisor, self::BC_SCALE);

        return self::roundHalfUp($quotient);
    }

    /**
     * Tính tỷ lệ phần trăm (part / whole * 100) với số chữ số thập phân cố định.
     * Trả về null khi mẫu số <= 0 theo quy tắc REPORT_FORMULAS.md.
     */
    public static function percentage(int $partMinor, int $wholeMinor, int $precision = 1): ?string
    {
        if ($wholeMinor <= 0) {
            return null;
        }

        $ratio = bcdiv((string) $partMinor, (string) $wholeMinor, self::BC_SCALE);
        $percent = bcmul($ratio, '100', self::BC_SCALE);

        return self::roundDecimalHalfUp($percent, $precision);
    }

    /**
     * Chia đều một số tiền thành N phần bằng nhau, phần dư cộng dồn vào phần cuối
     * để bảo toàn tổng 100% bằng $totalMinor.
     *
     * @return list<int>
     */
    public static function allocateEqual(int $totalMinor, int $parts): array
    {
        if ($parts <= 0) {
            throw new FinancialInvariantException('Số phần phân bổ phải lớn hơn 0.');
        }

        $weights = array_fill(0, $parts, '1');

        return self::allocateByWeights($totalMinor, $weights);
    }

    /**
     * Phân bổ tổng tiền theo danh sách trọng số (chuỗi số dương),
     * phần dư làm tròn dồn vào phần tử cuối cùng có trọng số > 0.
     *
     * @param  non-empty-array<int|string>  $weights
     * @return list<int>
     */
    public static function allocateByWeights(int $totalMinor, array $weights): array
    {
        if ($weights === []) {
            throw new FinancialInvariantException('Danh sách trọng số phân bổ không được rỗng.');
        }

        $totalWeight = '0';
        $normalizedWeights = [];
        $lastPositiveIndex = null;

        foreach (array_values($weights) as $index => $weight) {
            $weightStr = (string) $weight;
            self::assertValidDecimalString($weightStr);

            if (bccomp($weightStr, '0', self::BC_SCALE) < 0) {
                throw new FinancialInvariantException('Trọng số phân bổ không được âm.');
            }

            if (bccomp($weightStr, '0', self::BC_SCALE) > 0) {
                $lastPositiveIndex = $index;
            }

            $normalizedWeights[$index] = $weightStr;
            $totalWeight = bcadd($totalWeight, $weightStr, self::BC_SCALE);
        }

        if ($lastPositiveIndex === null || bccomp($totalWeight, '0', self::BC_SCALE) <= 0) {
            throw new FinancialInvariantException('Tổng trọng số phân bổ phải lớn hơn 0.');
        }

        $allocations = array_fill(0, count($normalizedWeights), 0);
        $runningSum = 0;

        foreach ($normalizedWeights as $index => $weightStr) {
            if ($index === $lastPositiveIndex || bccomp($weightStr, '0', self::BC_SCALE) === 0) {
                continue;
            }

            $share = bcdiv(bcmul((string) $totalMinor, $weightStr, self::BC_SCALE), $totalWeight, self::BC_SCALE);
            $rounded = self::roundHalfUp($share);
            $allocations[$index] = $rounded;
            $runningSum += $rounded;
        }

        // Bảo toàn tổng tuyệt đối tại phần tử có trọng số dương cuối cùng
        $allocations[$lastPositiveIndex] = $totalMinor - $runningSum;

        if (array_sum($allocations) !== $totalMinor) {
            throw new FinancialInvariantException('Phân bổ không bảo toàn tổng số tiền gốc.');
        }

        return $allocations;
    }

    /**
     * Quy đổi số tiền từ tiền tệ nguồn sang tiền tệ đích dựa trên tỷ giá và số chữ số thập phân.
     */
    public static function convertCurrency(
        int $amountMinor,
        string $exchangeRate,
        int $fromDecimalPlaces = 0,
        int $toDecimalPlaces = 0,
    ): int {
        self::assertValidDecimalString($exchangeRate);

        if (bccomp($exchangeRate, '0', self::BC_SCALE) <= 0) {
            throw new FinancialInvariantException('Tỷ giá quy đổi phải lớn hơn 0.');
        }

        $scaleDiff = $toDecimalPlaces - $fromDecimalPlaces;
        $factor = $exchangeRate;

        if ($scaleDiff > 0) {
            $factor = bcmul($exchangeRate, bcpow('10', (string) $scaleDiff, 0), self::BC_SCALE);
        } elseif ($scaleDiff < 0) {
            $factor = bcdiv($exchangeRate, bcpow('10', (string) abs($scaleDiff), 0), self::BC_SCALE);
        }

        return self::multiplyAndRound($amountMinor, $factor);
    }

    /**
     * Làm tròn số thập phân dạng chuỗi về số nguyên theo quy tắc HALF_UP (đối xứng 0).
     */
    public static function roundHalfUp(string $decimal): int
    {
        self::assertValidDecimalString($decimal);

        $isNegative = str_starts_with($decimal, '-');
        $absValue = $isNegative ? substr($decimal, 1) : $decimal;

        $adjusted = bcadd($absValue, '0.5', self::BC_SCALE);
        $dotPos = strpos($adjusted, '.');
        $intPart = $dotPos === false ? $adjusted : substr($adjusted, 0, $dotPos);
        $result = (int) $intPart;

        return $isNegative ? -$result : $result;
    }

    /**
     * Làm tròn chuỗi thập phân tới số chữ số sau dấu phẩy theo quy tắc HALF_UP.
     */
    public static function roundDecimalHalfUp(string $decimal, int $precision): string
    {
        self::assertValidDecimalString($decimal);

        if ($precision < 0) {
            throw new FinancialInvariantException('Độ chính xác làm tròn không hợp lệ.');
        }

        $isNegative = str_starts_with($decimal, '-');
        $absValue = $isNegative ? substr($decimal, 1) : $decimal;

        $halfUnit = '0.'.str_repeat('0', $precision).'5';
        $adjusted = bcadd($absValue, $halfUnit, self::BC_SCALE);
        $truncated = bcadd($adjusted, '0', $precision);

        if ($isNegative && bccomp($truncated, '0', $precision) !== 0) {
            return '-'.$truncated;
        }

        return $truncated;
    }

    private static function assertValidDecimalString(string $value): void
    {
        if (! preg_match('/^-?\d+(?:\.\d+)?$/', $value)) {
            throw new FinancialInvariantException("Giá trị số thập phân không hợp lệ: {$value}");
        }
    }
}

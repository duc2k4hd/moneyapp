<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\FinancialInvariantException;

/**
 * Định dạng và phân tích số tiền hiển thị/nhập liệu theo chuẩn cấu hình Money App (mặc định VND: 1.000.000 ₫).
 */
final class MoneyFormatter
{
    /**
     * Định dạng số tiền từ minor_unit sang chuỗi hiển thị chuẩn.
     */
    public static function format(
        int $amountMinor,
        ?string $currencyCode = null,
        bool $showSign = false,
        bool $privacyMode = false,
    ): string {
        $currencyCode ??= (string) config('moneyapp.default_currency', 'VND');
        $meta = self::currencyMeta($currencyCode);

        if ($privacyMode) {
            return $meta['symbol_position'] === 'before'
                ? $meta['symbol'].'••••••••'
                : '•••••••• '.$meta['symbol'];
        }

        $isNegative = $amountMinor < 0;
        $absMinor = abs($amountMinor);
        $decimals = (int) $meta['decimal_places'];
        $thousandsSep = (string) $meta['thousands_separator'];
        $decimalSep = (string) $meta['decimal_separator'];

        if ($decimals === 0) {
            $formattedNumber = self::insertThousandsSeparator((string) $absMinor, $thousandsSep);
        } else {
            $divisor = bcpow('10', (string) $decimals, 0);
            $decimalStr = bcdiv((string) $absMinor, $divisor, $decimals);
            [$intPart, $fracPart] = explode('.', $decimalStr);
            $formattedNumber = self::insertThousandsSeparator($intPart, $thousandsSep).$decimalSep.$fracPart;
        }

        $sign = '';
        if ($isNegative) {
            $sign = '−';
        } elseif ($showSign && $amountMinor > 0) {
            $sign = '+';
        }

        if ($meta['symbol_position'] === 'before') {
            return $sign.$meta['symbol'].$formattedNumber;
        }

        return $sign.$formattedNumber.' '.$meta['symbol'];
    }

    /**
     * Định dạng số tiền rút gọn cho nhãn biểu đồ (VD: 12,5 triệu, 1,2 tỷ).
     */
    public static function formatCompact(int $amountMinor, bool $privacyMode = false): string
    {
        if ($privacyMode) {
            return '••••';
        }

        $sign = $amountMinor < 0 ? '−' : '';
        $abs = abs($amountMinor);

        if ($abs >= 1_000_000_000) {
            $val = MoneyMath::roundDecimalHalfUp(bcdiv((string) $abs, '1000000000', 4), 2);
            $val = self::trimTrailingZeroDecimals(str_replace('.', ',', $val));

            return $sign.$val.' tỷ';
        }

        if ($abs >= 1_000_000) {
            $val = MoneyMath::roundDecimalHalfUp(bcdiv((string) $abs, '1000000', 4), 1);
            $val = self::trimTrailingZeroDecimals(str_replace('.', ',', $val));

            return $sign.$val.' triệu';
        }

        if ($abs >= 1_000) {
            $val = MoneyMath::roundDecimalHalfUp(bcdiv((string) $abs, '1000', 4), 0);

            return $sign.$val.' nghìn';
        }

        return $sign.$abs.' ₫';
    }

    /**
     * Chuyển chuỗi người dùng nhập (VD: "1.000.000", "65000", "1.500.000 ₫") thành số nguyên minor_unit.
     * Không âm thầm làm tròn phần thập phân không hợp lệ đối với VND.
     */
    public static function parseInput(string $rawInput, ?string $currencyCode = null): int
    {
        $currencyCode ??= (string) config('moneyapp.default_currency', 'VND');
        $meta = self::currencyMeta($currencyCode);
        $decimals = (int) $meta['decimal_places'];
        $thousandsSep = (string) $meta['thousands_separator'];
        $decimalSep = (string) $meta['decimal_separator'];

        $cleaned = trim(str_replace([$meta['symbol'], '₫', '$', ' ', "\u{00A0}"], '', $rawInput));
        $cleaned = str_replace('−', '-', $cleaned);

        if ($cleaned === '' || $cleaned === '-') {
            throw new FinancialInvariantException('Số tiền nhập vào không được để trống.');
        }

        $isNegative = str_starts_with($cleaned, '-');
        if ($isNegative) {
            $cleaned = substr($cleaned, 1);
        }

        if ($decimals === 0) {
            // Với VND, dấu chấm là phân cách hàng nghìn nếu đúng nhóm 3 số hoặc chuỗi chỉ có chữ số
            if (str_contains($cleaned, $decimalSep)) {
                throw new FinancialInvariantException('Tiền tệ VND không hỗ trợ phần thập phân khi nhập liệu.');
            }

            if (str_contains($cleaned, $thousandsSep)) {
                if (! preg_match('/^\d{1,3}(\.\d{3})+$/', $cleaned)) {
                    throw new FinancialInvariantException("Định dạng phân cách hàng nghìn không hợp lệ: {$rawInput}");
                }
                $cleaned = str_replace($thousandsSep, '', $cleaned);
            }

            if (! ctype_digit($cleaned)) {
                throw new FinancialInvariantException("Số tiền không hợp lệ: {$rawInput}");
            }

            $value = (int) $cleaned;

            return $isNegative ? -$value : $value;
        }

        // Tiền tệ có phần thập phân (VD: USD)
        $withoutThousands = str_replace($thousandsSep, '', $cleaned);
        $normalized = str_replace($decimalSep, '.', $withoutThousands);

        if (! preg_match('/^\d+(?:\.(\d+))?$/', $normalized, $matches)) {
            throw new FinancialInvariantException("Số tiền không hợp lệ: {$rawInput}");
        }

        $fracLength = isset($matches[1]) ? strlen($matches[1]) : 0;
        if ($fracLength > $decimals) {
            throw new FinancialInvariantException("Số tiền vượt quá {$decimals} chữ số thập phân cho phép.");
        }

        $multiplier = bcpow('10', (string) $decimals, 0);
        $minorStr = bcmul($normalized, $multiplier, 0);
        $value = (int) $minorStr;

        return $isNegative ? -$value : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private static function currencyMeta(string $currencyCode): array
    {
        $currencies = config('moneyapp.currencies', []);

        if (! isset($currencies[$currencyCode])) {
            throw new FinancialInvariantException("Tiền tệ chưa được cấu hình: {$currencyCode}");
        }

        return $currencies[$currencyCode];
    }

    private static function insertThousandsSeparator(string $digits, string $separator): string
    {
        $reversed = strrev($digits);
        $chunks = str_split($reversed, 3);

        return strrev(implode($separator, $chunks));
    }

    private static function trimTrailingZeroDecimals(string $value): string
    {
        if (! str_contains($value, ',')) {
            return $value;
        }

        return rtrim(rtrim($value, '0'), ',');
    }
}

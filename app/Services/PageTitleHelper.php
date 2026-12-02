<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Quản lý tiêu đề trang tập trung theo Section 41:
 * - Viết hoa chữ cái đầu từng từ.
 * - Không lặp tên Money App nhiều lần.
 * - Không chứa số dư hay thông tin giao dịch nhạy cảm.
 */
final class PageTitleHelper
{
    public static function forKey(string $pageKey): string
    {
        $brand = (string) config('moneyapp.brand_name', 'Money App');
        $titles = config('moneyapp.page_titles', []);

        if ($pageKey === 'home' && isset($titles['home'])) {
            return self::format($titles['home'], $brand);
        }

        $pageTitle = $titles[$pageKey] ?? $titles['dashboard'] ?? 'Tổng Quan Tài Chính';

        return self::format((string) $pageTitle, $brand);
    }

    public static function format(string $rawPageTitle, ?string $brand = null): string
    {
        $brand ??= (string) config('moneyapp.brand_name', 'Money App');

        // Loại bỏ hậu tố Money App nếu bị truyền trùng trước khi ghép chuẩn
        $clean = trim(preg_replace('/\s*\|\s*'.preg_quote($brand, '/').'\s*$/iu', '', $rawPageTitle) ?? $rawPageTitle);
        $titled = mb_convert_case($clean, MB_CASE_TITLE, 'UTF-8');

        return $titled.' | '.$brand;
    }
}

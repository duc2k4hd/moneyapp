<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Thông Tin Thương Hiệu & Website (Quản Lý Tập Trung)
    |--------------------------------------------------------------------------
    */
    'brand_name' => env('MONEYAPP_BRAND_NAME', 'Money App'),
    'site_title' => env('MONEYAPP_SITE_TITLE', 'Quản Lý Chi Tiêu & Dòng Tiền Cá Nhân Thông Minh | Money App'),
    'domain' => env('MONEYAPP_DOMAIN', 'https://moneyapp.id.vn'),

    /*
    |--------------------------------------------------------------------------
    | Ngôn Ngữ, Múi Giờ & Định Dạng Nghiệp Vụ
    |--------------------------------------------------------------------------
    */
    'locale' => env('MONEYAPP_LOCALE', 'vi'),
    'timezone' => env('MONEYAPP_TIMEZONE', 'Asia/Ho_Chi_Minh'),
    'week_starts_on' => 1, // Thứ Hai (ISO-8601: 1 = Monday)

    'formats' => [
        'date' => 'd/m/Y',
        'time' => 'H:i',
        'datetime' => 'd/m/Y H:i',
    ],

    /*
    |--------------------------------------------------------------------------
    | Tiền Tệ Mặc Định & Danh Mục Tiền Tệ Hỗ Trợ
    |--------------------------------------------------------------------------
    */
    'default_currency' => env('MONEYAPP_CURRENCY', 'VND'),

    'currencies' => [
        'VND' => [
            'name' => 'Đồng Việt Nam',
            'symbol' => '₫',
            'decimal_places' => 0,
            'thousands_separator' => '.',
            'decimal_separator' => ',',
            'symbol_position' => 'after',
        ],
        'USD' => [
            'name' => 'Đô la Mỹ',
            'symbol' => '$',
            'decimal_places' => 2,
            'thousands_separator' => ',',
            'decimal_separator' => '.',
            'symbol_position' => 'before',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Quy Tắc Bảo Mật & Lưu Trữ Tập Tin
    |--------------------------------------------------------------------------
    */
    'storage' => [
        'public_subfolders' => ['branding', 'avatars', 'wallets', 'categories', 'pwa'],
        'protected_root' => 'protected',
        'protected_subfolders' => ['receipts', 'transactions', 'debts', 'assets', 'thumbnails', 'uploads'],
        'max_image_kb' => 10240,
        'max_pdf_kb' => 15360,
        'allowed_mimes' => ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Ngưỡng Cảnh Báo & Tự Động Hóa Mặc Định
    |--------------------------------------------------------------------------
    */
    'defaults' => [
        'daily_reminder_time' => '22:00',
        'low_balance_threshold_minor' => 500_000,
        'budget_alert_thresholds' => [50, 80, 100],
        'bill_reminder_days' => [7, 3, 1, 0],
        'email_privacy_mode' => true,
        'privacy_mode' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Tiêu Đề Trang Chuẩn Hóa (Section 41)
    |--------------------------------------------------------------------------
    */
    'page_titles' => [
        'home' => 'Quản Lý Chi Tiêu & Dòng Tiền Cá Nhân Thông Minh',
        'dashboard' => 'Tổng Quan Tài Chính',
        'daily' => 'Chi Tiêu Hôm Nay',
        'transactions' => 'Quản Lý Giao Dịch',
        'income' => 'Quản Lý Thu Nhập',
        'expenses' => 'Quản Lý Chi Tiêu',
        'accounts' => 'Quản Lý Ví Tiền',
        'cash_flow' => 'Quản Lý Dòng Tiền',
        'plans' => 'Kế Hoạch Tài Chính',
        'budgets' => 'Quản Lý Ngân Sách',
        'debts' => 'Quản Lý Công Nợ',
        'credit_cards' => 'Quản Lý Thẻ Tín Dụng',
        'savings' => 'Quản Lý Tiết Kiệm',
        'goals' => 'Mục Tiêu Tài Chính',
        'calendar' => 'Lịch Tài Chính',
        'net_worth' => 'Giá Trị Tài Sản Ròng',
        'reports' => 'Báo Cáo Tài Chính',
        'forecast' => 'Dự Báo Dòng Tiền',
        'reconciliations' => 'Đối Soát Số Dư',
        'notifications' => 'Trung Tâm Thông Báo',
        'settings' => 'Cài Đặt Hệ Thống',
        'login' => 'Đăng Nhập',
    ],
];

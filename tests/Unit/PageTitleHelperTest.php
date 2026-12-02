<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\PageTitleHelper;
use Tests\TestCase;

class PageTitleHelperTest extends TestCase
{
    public function test_generates_standardized_titles_without_duplicate_brand(): void
    {
        $this->assertSame(
            'Quản Lý Chi Tiêu & Dòng Tiền Cá Nhân Thông Minh | Money App',
            PageTitleHelper::forKey('home')
        );
        $this->assertSame('Tổng Quan Tài Chính | Money App', PageTitleHelper::forKey('dashboard'));
        $this->assertSame('Quản Lý Giao Dịch | Money App', PageTitleHelper::forKey('transactions'));
    }

    public function test_format_prevents_repeating_money_app_suffix(): void
    {
        $this->assertSame(
            'Chi Tiêu Hôm Nay | Money App',
            PageTitleHelper::format('chi tiêu hôm nay | Money App')
        );
    }
}

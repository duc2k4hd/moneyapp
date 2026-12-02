<?php

declare(strict_types=1);

namespace App\Domain\Ledger\Services;

use App\Enums\LedgerAccountType;
use App\Models\LedgerAccount;

/**
 * Khởi tạo và truy xuất các tài khoản hệ thống chuẩn trong Sổ Cái Kép.
 */
final class SystemLedgerAccountService
{
    public const string EQUITY_OPENING = 'EQUITY_OPENING';

    public const string EQUITY_ADJUSTMENT = 'EQUITY_ADJUSTMENT';

    public const string ASSET_LOANS_RECEIVABLE = 'ASSET_LOANS_RECEIVABLE';

    public const string LIABILITY_LOANS_PAYABLE = 'LIABILITY_LOANS_PAYABLE';

    public const string INCOME_UNCATEGORIZED = 'INCOME_UNCATEGORIZED';

    public const string INCOME_INTEREST = 'INCOME_INTEREST';

    public const string INCOME_INVESTMENT_GAIN = 'INCOME_INVESTMENT_GAIN';

    public const string EXPENSE_UNCATEGORIZED = 'EXPENSE_UNCATEGORIZED';

    public const string EXPENSE_BANK_FEE = 'EXPENSE_BANK_FEE';

    public const string EXPENSE_INTEREST = 'EXPENSE_INTEREST';

    public const string EXPENSE_INVESTMENT_LOSS = 'EXPENSE_INVESTMENT_LOSS';

    /**
     * @return array<string, array{name: string, type: LedgerAccountType}>
     */
    public static function definitions(): array
    {
        return [
            self::EQUITY_OPENING => ['name' => 'Vốn Số Dư Ban Đầu', 'type' => LedgerAccountType::Equity],
            self::EQUITY_ADJUSTMENT => ['name' => 'Điều Chỉnh Cân Đối', 'type' => LedgerAccountType::Equity],
            self::ASSET_LOANS_RECEIVABLE => ['name' => 'Khoản Phải Thu Cho Vay', 'type' => LedgerAccountType::Asset],
            self::LIABILITY_LOANS_PAYABLE => ['name' => 'Nợ Phải Trả Tiền Vay', 'type' => LedgerAccountType::Liability],
            self::INCOME_UNCATEGORIZED => ['name' => 'Thu Nhập Chưa Phân Loại', 'type' => LedgerAccountType::Income],
            self::INCOME_INTEREST => ['name' => 'Thu Nhập Tiền Lãi & Cổ Tức', 'type' => LedgerAccountType::Income],
            self::INCOME_INVESTMENT_GAIN => ['name' => 'Lãi Đầu Tư Đã Thực Hiện', 'type' => LedgerAccountType::Income],
            self::EXPENSE_UNCATEGORIZED => ['name' => 'Chi Phí Chưa Phân Loại', 'type' => LedgerAccountType::Expense],
            self::EXPENSE_BANK_FEE => ['name' => 'Phí Ngân Hàng & Giao Dịch', 'type' => LedgerAccountType::Expense],
            self::EXPENSE_INTEREST => ['name' => 'Chi Phí Lãi Vay', 'type' => LedgerAccountType::Expense],
            self::EXPENSE_INVESTMENT_LOSS => ['name' => 'Lỗ Đầu Tư Đã Thực Hiện', 'type' => LedgerAccountType::Expense],
        ];
    }

    public function ensureSeededForUser(int $userId): void
    {
        foreach (self::definitions() as $code => $meta) {
            LedgerAccount::firstOrCreate(
                ['user_id' => $userId, 'code' => $code],
                [
                    'name' => $meta['name'],
                    'type' => $meta['type'],
                    'is_system' => true,
                    'is_active' => true,
                ]
            );
        }
    }

    public function getSystemAccount(int $userId, string $code): LedgerAccount
    {
        $definitions = self::definitions();
        if (! isset($definitions[$code])) {
            throw new \InvalidArgumentException("Mã tài khoản hệ thống không hợp lệ: {$code}");
        }

        return LedgerAccount::firstOrCreate(
            ['user_id' => $userId, 'code' => $code],
            [
                'name' => $definitions[$code]['name'],
                'type' => $definitions[$code]['type'],
                'is_system' => true,
                'is_active' => true,
            ]
        );
    }
}

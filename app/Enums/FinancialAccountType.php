<?php

declare(strict_types=1);

namespace App\Enums;

enum FinancialAccountType: string
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Ewallet = 'ewallet';
    case Saving = 'saving';
    case Investment = 'investment';
    case CreditCard = 'credit_card';
    case Receivable = 'receivable';
    case Payable = 'payable';
    case OtherAsset = 'other_asset';
    case Custom = 'custom';

    public function ledgerType(): LedgerAccountType
    {
        return match ($this) {
            self::CreditCard, self::Payable => LedgerAccountType::Liability,
            default => LedgerAccountType::Asset,
        };
    }

    public function defaultIncludeInAvailableCash(): bool
    {
        return in_array($this, [self::Cash, self::Bank, self::Ewallet], true);
    }

    public function defaultIncludeInNetWorth(): bool
    {
        return $this !== self::Custom;
    }

    public function isWallet(): bool
    {
        return in_array($this, [self::Cash, self::Bank, self::Ewallet], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Tiền mặt',
            self::Bank => 'Tài khoản ngân hàng',
            self::Ewallet => 'Ví điện tử',
            self::Saving => 'Tiết kiệm',
            self::Investment => 'Đầu tư',
            self::CreditCard => 'Thẻ tín dụng',
            self::Receivable => 'Khoản phải thu',
            self::Payable => 'Khoản phải trả',
            self::OtherAsset => 'Tài sản khác',
            self::Custom => 'Theo dõi tùy chỉnh',
        };
    }
}

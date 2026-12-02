<?php

declare(strict_types=1);

namespace App\Enums;

enum PlanItemType: string
{
    case ExpectedIncome = 'expected_income';
    case ExpectedExpense = 'expected_expense';
    case PlannedSaving = 'planned_saving';
    case BillObligation = 'bill_obligation';
    case DebtPayment = 'debt_payment';
    case PlannedInvestment = 'planned_investment';

    public function label(): string
    {
        return match ($this) {
            self::ExpectedIncome => 'Thu nhập dự kiến',
            self::ExpectedExpense => 'Chi tiêu dự kiến',
            self::PlannedSaving => 'Tiết kiệm dự kiến',
            self::BillObligation => 'Nghĩa vụ thanh toán',
            self::DebtPayment => 'Khoản trả nợ',
            self::PlannedInvestment => 'Đầu tư dự kiến',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Enums;

enum TransactionType: string
{
    case OpeningBalance = 'opening_balance';
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';
    case Refund = 'refund';
    case LoanReceived = 'loan_received';
    case LoanRepayment = 'loan_repayment';
    case Lending = 'lending';
    case DebtCollection = 'debt_collection';
    case CreditPurchase = 'credit_purchase';
    case CreditPayment = 'credit_payment';
    case SavingTransfer = 'saving_transfer';
    case InvestmentPurchase = 'investment_purchase';
    case InvestmentSale = 'investment_sale';
    case BalanceAdjustment = 'balance_adjustment';

    public function cashFlowGroup(): CashFlowGroup
    {
        return match ($this) {
            self::OpeningBalance => CashFlowGroup::Opening,
            self::Income, self::Refund => CashFlowGroup::OperatingInflow,
            self::Expense => CashFlowGroup::OperatingOutflow,
            self::Transfer => CashFlowGroup::InternalTransfer,
            self::LoanReceived, self::DebtCollection => CashFlowGroup::FinancingInflow,
            self::LoanRepayment, self::Lending, self::CreditPayment => CashFlowGroup::FinancingOutflow,
            self::CreditPurchase => CashFlowGroup::CreditSpending,
            self::SavingTransfer => CashFlowGroup::SavingAllocation,
            self::InvestmentPurchase => CashFlowGroup::InvestingOutflow,
            self::InvestmentSale => CashFlowGroup::InvestingInflow,
            self::BalanceAdjustment => CashFlowGroup::Adjustment,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::OpeningBalance => 'Số dư ban đầu',
            self::Income => 'Khoản thu',
            self::Expense => 'Khoản chi',
            self::Transfer => 'Chuyển tiền',
            self::Refund => 'Hoàn tiền',
            self::LoanReceived => 'Nhận tiền vay',
            self::LoanRepayment => 'Trả nợ',
            self::Lending => 'Cho vay',
            self::DebtCollection => 'Thu hồi nợ',
            self::CreditPurchase => 'Mua bằng tín dụng',
            self::CreditPayment => 'Thanh toán tín dụng',
            self::SavingTransfer => 'Chuyển vào tiết kiệm',
            self::InvestmentPurchase => 'Mua tài sản đầu tư',
            self::InvestmentSale => 'Bán tài sản đầu tư',
            self::BalanceAdjustment => 'Điều chỉnh số dư',
        };
    }
}

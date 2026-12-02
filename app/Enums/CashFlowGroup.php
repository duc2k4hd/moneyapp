<?php

declare(strict_types=1);

namespace App\Enums;

enum CashFlowGroup: string
{
    case Opening = 'opening';
    case OperatingInflow = 'operating_inflow';
    case OperatingOutflow = 'operating_outflow';
    case InternalTransfer = 'internal_transfer';
    case FinancingInflow = 'financing_inflow';
    case FinancingOutflow = 'financing_outflow';
    case CreditSpending = 'credit_spending';
    case SavingAllocation = 'saving_allocation';
    case InvestingOutflow = 'investing_outflow';
    case InvestingInflow = 'investing_inflow';
    case Adjustment = 'adjustment';
}

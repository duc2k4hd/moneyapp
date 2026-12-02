<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Actions;

use App\Enums\FinancialAccountStatus;
use App\Models\FinancialAccount;
use App\Services\AuditLogger;

final class RestoreFinancialAccountAction
{
    public function execute(FinancialAccount $account): FinancialAccount
    {
        $oldStatus = $account->status->value;

        $account->update([
            'status' => FinancialAccountStatus::Active,
            'closed_at' => null,
            'version' => $account->version + 1,
        ]);

        AuditLogger::recordForModel($account->user_id, $account, 'account.restored', ['status' => $oldStatus], [
            'status' => FinancialAccountStatus::Active->value,
        ]);

        return $account;
    }
}

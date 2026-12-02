<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Actions;

use App\Enums\FinancialAccountStatus;
use App\Exceptions\FinancialInvariantException;
use App\Models\FinancialAccount;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

final class ArchiveFinancialAccountAction
{
    public function execute(FinancialAccount $account, bool $closePermanently = false, bool $confirmNonZero = false): FinancialAccount
    {
        $balance = $account->currentBalanceMinor();

        if ($balance !== 0 && ! $confirmNonZero) {
            throw new FinancialInvariantException(
                'Tài khoản vẫn còn số dư. Vui lòng chuyển hết số dư hoặc xác nhận giữ nguyên số dư lịch sử trước khi đóng/lưu trữ.'
            );
        }

        return DB::transaction(function () use ($account, $closePermanently, $balance): FinancialAccount {
            $oldStatus = $account->status->value;
            $newStatus = $closePermanently ? FinancialAccountStatus::Closed : FinancialAccountStatus::Archived;

            $account->update([
                'status' => $newStatus,
                'closed_at' => $closePermanently ? now('UTC') : null,
                'version' => $account->version + 1,
            ]);

            AuditLogger::recordForModel($account->user_id, $account, 'account.archived', ['status' => $oldStatus], [
                'status' => $newStatus->value,
                'balance_at_archive_minor' => $balance,
            ]);

            return $account;
        });
    }
}

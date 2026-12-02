<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Actions;

use App\Exceptions\StaleObjectException;
use App\Models\FinancialAccount;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

final class UpdateFinancialAccountAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(FinancialAccount $account, array $data, int $expectedVersion): FinancialAccount
    {
        return DB::transaction(function () use ($account, $data, $expectedVersion): FinancialAccount {
            $oldValues = $account->only([
                'name', 'institution_name', 'last_four', 'allow_negative',
                'low_balance_threshold_minor', 'include_in_net_worth', 'include_in_available_cash', 'notes',
            ]);

            $affected = FinancialAccount::query()
                ->where('id', $account->id)
                ->where('version', $expectedVersion)
                ->update([
                    'name' => (string) $data['name'],
                    'institution_name' => $data['institution_name'] ?? null,
                    'last_four' => $data['last_four'] ?? null,
                    'icon' => (string) ($data['icon'] ?? $account->icon),
                    'color' => (string) ($data['color'] ?? $account->color),
                    'allow_negative' => (bool) ($data['allow_negative'] ?? false),
                    'low_balance_threshold_minor' => $data['low_balance_threshold_minor'] ?? null,
                    'include_in_net_worth' => (bool) ($data['include_in_net_worth'] ?? $account->include_in_net_worth),
                    'include_in_available_cash' => (bool) ($data['include_in_available_cash'] ?? $account->include_in_available_cash),
                    'notes' => $data['notes'] ?? null,
                    'version' => $expectedVersion + 1,
                    'updated_at' => now('UTC'),
                ]);

            if ($affected === 0) {
                throw new StaleObjectException('Tài khoản đã được chỉnh sửa ở nơi khác. Vui lòng tải lại trang.');
            }

            $account->refresh();
            $account->ledgerAccount->update(['name' => $account->name]);

            AuditLogger::recordForModel($account->user_id, $account, 'account.updated', $oldValues, $account->only(array_keys($oldValues)));

            return $account;
        });
    }
}

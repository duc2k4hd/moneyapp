<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Actions;

use App\Domain\Ledger\DTOs\PostingLineDTO;
use App\Domain\Ledger\DTOs\PostingRequestDTO;
use App\Domain\Ledger\Services\LedgerPostingService;
use App\Domain\Ledger\Services\SystemLedgerAccountService;
use App\Enums\FinancialAccountStatus;
use App\Enums\FinancialAccountType;
use App\Enums\JournalDirection;
use App\Enums\JournalEntryType;
use App\Models\AccountBalanceProjection;
use App\Models\FinancialAccount;
use App\Models\LedgerAccount;
use App\Services\AuditLogger;
use App\Services\DateBoundaryHelper;
use Illuminate\Support\Facades\DB;

final class CreateFinancialAccountAction
{
    public function __construct(
        private readonly SystemLedgerAccountService $systemLedger,
        private readonly LedgerPostingService $ledgerPosting,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $userId, array $data): FinancialAccount
    {
        return DB::transaction(function () use ($userId, $data): FinancialAccount {
            $this->systemLedger->ensureSeededForUser($userId);

            $accountType = $data['account_type'] instanceof FinancialAccountType
                ? $data['account_type']
                : FinancialAccountType::from((string) $data['account_type']);

            $ledgerType = $accountType->ledgerType();

            $ledgerAccount = LedgerAccount::create([
                'user_id' => $userId,
                'code' => null,
                'name' => (string) $data['name'],
                'type' => $ledgerType,
                'is_system' => false,
                'is_active' => true,
            ]);

            $openingBalanceMinor = (int) ($data['opening_balance_minor'] ?? 0);
            $openingDate = (string) ($data['opening_date'] ?? DateBoundaryHelper::todayString());
            $currencyCode = (string) ($data['currency_code'] ?? config('moneyapp.default_currency', 'VND'));

            $account = FinancialAccount::create([
                'user_id' => $userId,
                'ledger_account_id' => $ledgerAccount->id,
                'name' => (string) $data['name'],
                'account_type' => $accountType,
                'currency_code' => $currencyCode,
                'institution_name' => $data['institution_name'] ?? null,
                'last_four' => $data['last_four'] ?? null,
                'icon' => (string) ($data['icon'] ?? 'wallet'),
                'color' => (string) ($data['color'] ?? '#2563EB'),
                'opening_balance_minor' => $openingBalanceMinor,
                'opening_date' => $openingDate,
                'allow_negative' => (bool) ($data['allow_negative'] ?? false),
                'low_balance_threshold_minor' => $data['low_balance_threshold_minor'] ?? null,
                'include_in_net_worth' => (bool) ($data['include_in_net_worth'] ?? $accountType->defaultIncludeInNetWorth()),
                'include_in_available_cash' => (bool) ($data['include_in_available_cash'] ?? $accountType->defaultIncludeInAvailableCash()),
                'status' => FinancialAccountStatus::Active,
                'sort_order' => (int) ($data['sort_order'] ?? 0),
                'notes' => $data['notes'] ?? null,
                'version' => 1,
            ]);

            AccountBalanceProjection::create([
                'financial_account_id' => $account->id,
                'ledger_account_id' => $ledgerAccount->id,
                'posted_balance_minor' => 0,
                'cleared_balance_minor' => 0,
                'reconciled_balance_minor' => 0,
                'version' => 1,
            ]);

            if ($openingBalanceMinor !== 0) {
                $this->postOpeningBalance($userId, $account, $ledgerAccount, $openingBalanceMinor, $openingDate, $currencyCode);
            }

            AuditLogger::recordForModel($userId, $account, 'account.created', null, [
                'name' => $account->name,
                'account_type' => $accountType->value,
                'opening_balance_minor' => $openingBalanceMinor,
            ]);

            return $account->load(['ledgerAccount', 'balanceProjection']);
        });
    }

    private function postOpeningBalance(
        int $userId,
        FinancialAccount $account,
        LedgerAccount $ledgerAccount,
        int $openingBalanceMinor,
        string $openingDate,
        string $currencyCode,
    ): void {
        $equityOpening = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::EQUITY_OPENING);
        $absAmount = abs($openingBalanceMinor);
        $isDebitNormal = $ledgerAccount->type->isDebitNormal();

        // Nếu số dư ban đầu dương theo chiều tự nhiên của tài khoản -> ghi theo chiều tự nhiên
        $accountDirection = ($isDebitNormal && $openingBalanceMinor > 0) || (! $isDebitNormal && $openingBalanceMinor < 0)
            ? JournalDirection::Debit
            : JournalDirection::Credit;

        $equityDirection = $accountDirection->opposite();

        $dto = new PostingRequestDTO(
            userId: $userId,
            entryType: JournalEntryType::Opening,
            effectiveDate: $openingDate,
            description: "Số dư ban đầu: {$account->name}",
            lines: [
                new PostingLineDTO(
                    ledgerAccountId: $ledgerAccount->id,
                    direction: $accountDirection,
                    amountMinor: $absAmount,
                    financialAccountId: $account->id,
                    currencyCode: $currencyCode,
                    memo: 'Số dư ban đầu',
                ),
                new PostingLineDTO(
                    ledgerAccountId: $equityOpening->id,
                    direction: $equityDirection,
                    amountMinor: $absAmount,
                    currencyCode: $currencyCode,
                    memo: "Đối ứng số dư ban đầu: {$account->name}",
                ),
            ],
        );

        $this->ledgerPosting->post($dto);
    }
}

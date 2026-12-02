<?php

declare(strict_types=1);

namespace App\Domain\Savings\Services;

use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\GoalStatus;
use App\Enums\SavingFundType;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\FinancialAccount;
use App\Models\SavingsAllocation;
use App\Models\SavingsContribution;
use App\Models\SavingsGoal;
use Illuminate\Support\Facades\DB;

final class SavingsService
{
    public function __construct(
        private readonly CreateTransactionAction $createTransaction,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createGoal(int $userId, array $data): SavingsGoal
    {
        $fundType = $data['fund_type'] instanceof SavingFundType
            ? $data['fund_type']
            : SavingFundType::from((string) $data['fund_type']);

        $accountId = isset($data['financial_account_id']) ? (int) $data['financial_account_id'] : null;
        if ($accountId === null || $accountId <= 0) {
            throw new FinancialInvariantException('Mục tiêu tiết kiệm phải gắn với một tài khoản tài chính.');
        }

        FinancialAccount::where('user_id', $userId)->findOrFail($accountId);

        $targetAmount = (int) $data['target_amount'];
        if ($targetAmount <= 0) {
            throw new FinancialInvariantException('Số tiền mục tiêu phải lớn hơn 0.');
        }

        return SavingsGoal::create([
            'user_id' => $userId,
            'name' => trim((string) $data['name']),
            'fund_type' => $fundType,
            'financial_account_id' => $accountId,
            'target_amount' => $targetAmount,
            'current_amount' => (int) ($data['current_amount'] ?? 0),
            'planned_monthly_amount' => max(0, (int) ($data['planned_monthly_amount'] ?? 0)),
            'interest_rate_bps' => max(0, (int) ($data['interest_rate_bps'] ?? 0)),
            'target_date' => $data['target_date'] ?? null,
            'status' => GoalStatus::Active,
            'icon' => $data['icon'] ?? null,
            'color' => $data['color'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }

    public function availableUnallocatedBalance(int $userId, int $financialAccountId): int
    {
        $account = FinancialAccount::with('balanceProjection')
            ->where('user_id', $userId)
            ->findOrFail($financialAccountId);

        $currentBalance = (int) ($account->balanceProjection?->posted_balance_minor ?? 0);

        $allocated = (int) SavingsGoal::where('user_id', $userId)
            ->where('fund_type', SavingFundType::VirtualAllocation)
            ->where('financial_account_id', $financialAccountId)
            ->whereIn('status', [GoalStatus::Active->value, GoalStatus::Completed->value])
            ->sum('current_amount');

        return $currentBalance - $allocated;
    }

    public function depositLinked(
        int $userId,
        SavingsGoal $goal,
        int $sourceAccountId,
        int $amount,
        string $occurredDate,
        ?string $note = null
    ): SavingsContribution {
        if ($goal->fund_type !== SavingFundType::LinkedAccount) {
            throw new FinancialInvariantException('Chỉ quỹ tiết kiệm gắn tài khoản thực mới thực hiện chuyển tiền nạp sổ.');
        }

        if ($amount <= 0) {
            throw new FinancialInvariantException('Số tiền nạp tiết kiệm phải lớn hơn 0.');
        }

        if ($sourceAccountId === (int) $goal->financial_account_id) {
            throw new FinancialInvariantException('Tài khoản nguồn và tài khoản tiết kiệm đích không được trùng nhau.');
        }

        return DB::transaction(function () use ($userId, $goal, $sourceAccountId, $amount, $occurredDate, $note): SavingsContribution {
            $tx = $this->createTransaction->execute($userId, [
                'type' => TransactionType::SavingTransfer,
                'title' => 'Nạp tiết kiệm: '.$goal->name,
                'amount_minor' => $amount,
                'source_account_id' => $sourceAccountId,
                'destination_account_id' => $goal->financial_account_id,
                'effective_date' => $occurredDate,
                'note' => $note,
            ]);

            $contribution = SavingsContribution::create([
                'user_id' => $userId,
                'savings_goal_id' => $goal->id,
                'transaction_id' => $tx->id,
                'contribution_type' => 'deposit',
                'amount' => $amount,
                'occurred_date' => $occurredDate,
                'note' => $note,
            ]);

            $goal->refresh();
            $goal->load('financialAccount.balanceProjection');
            $effective = $goal->effectiveBalance();
            $goal->update([
                'current_amount' => max(0, $effective),
                'status' => $effective >= $goal->target_amount ? GoalStatus::Completed : $goal->status,
            ]);

            return $contribution;
        });
    }

    public function recordInterest(
        int $userId,
        SavingsGoal $goal,
        int $amount,
        string $occurredDate,
        ?string $note = null
    ): SavingsContribution {
        if ($goal->fund_type !== SavingFundType::LinkedAccount) {
            throw new FinancialInvariantException('Chỉ tài khoản tiết kiệm thực mới ghi nhận lãi suất vào Ledger.');
        }

        if ($amount <= 0) {
            throw new FinancialInvariantException('Tiền lãi tiết kiệm phải lớn hơn 0.');
        }

        return DB::transaction(function () use ($userId, $goal, $amount, $occurredDate, $note): SavingsContribution {
            $tx = $this->createTransaction->execute($userId, [
                'type' => TransactionType::Income,
                'title' => 'Lãi tiết kiệm: '.$goal->name,
                'amount_minor' => $amount,
                'destination_account_id' => $goal->financial_account_id,
                'effective_date' => $occurredDate,
                'note' => $note,
            ]);

            $contribution = SavingsContribution::create([
                'user_id' => $userId,
                'savings_goal_id' => $goal->id,
                'transaction_id' => $tx->id,
                'contribution_type' => 'interest',
                'amount' => $amount,
                'occurred_date' => $occurredDate,
                'note' => $note,
            ]);

            $goal->refresh();
            $goal->load('financialAccount.balanceProjection');
            $effective = $goal->effectiveBalance();
            $goal->update([
                'current_amount' => max(0, $effective),
                'status' => $effective >= $goal->target_amount ? GoalStatus::Completed : $goal->status,
            ]);

            return $contribution;
        });
    }

    public function allocateVirtual(
        int $userId,
        SavingsGoal $goal,
        int $amount,
        string $occurredDate,
        ?string $note = null
    ): SavingsAllocation {
        if ($goal->fund_type !== SavingFundType::VirtualAllocation) {
            throw new FinancialInvariantException('Chỉ quỹ ảo mới dùng thao tác trích phân bổ từ ví.');
        }

        if ($amount <= 0) {
            throw new FinancialInvariantException('Số tiền phân bổ quỹ ảo phải lớn hơn 0.');
        }

        return DB::transaction(function () use ($userId, $goal, $amount, $occurredDate, $note): SavingsAllocation {
            $lockedGoal = SavingsGoal::where('user_id', $userId)->lockForUpdate()->findOrFail($goal->id);
            $available = $this->availableUnallocatedBalance($userId, (int) $lockedGoal->financial_account_id);

            if ($amount > $available) {
                throw new FinancialInvariantException('Số dư khả dụng chưa phân bổ trong ví nguồn không đủ để trích thêm vào quỹ ảo.');
            }

            $allocation = SavingsAllocation::create([
                'user_id' => $userId,
                'savings_goal_id' => $lockedGoal->id,
                'financial_account_id' => $lockedGoal->financial_account_id,
                'direction' => 'allocate',
                'amount' => $amount,
                'occurred_date' => $occurredDate,
                'note' => $note,
            ]);

            $newAmount = (int) $lockedGoal->current_amount + $amount;
            $lockedGoal->update([
                'current_amount' => $newAmount,
                'status' => $newAmount >= $lockedGoal->target_amount ? GoalStatus::Completed : GoalStatus::Active,
            ]);

            return $allocation;
        });
    }

    public function releaseVirtual(
        int $userId,
        SavingsGoal $goal,
        int $amount,
        string $occurredDate,
        ?string $note = null
    ): SavingsAllocation {
        if ($goal->fund_type !== SavingFundType::VirtualAllocation) {
            throw new FinancialInvariantException('Chỉ quỹ ảo mới dùng thao tác giải phóng phân bổ.');
        }

        if ($amount <= 0) {
            throw new FinancialInvariantException('Số tiền rút từ quỹ ảo phải lớn hơn 0.');
        }

        return DB::transaction(function () use ($userId, $goal, $amount, $occurredDate, $note): SavingsAllocation {
            $lockedGoal = SavingsGoal::where('user_id', $userId)->lockForUpdate()->findOrFail($goal->id);

            if ($amount > (int) $lockedGoal->current_amount) {
                throw new FinancialInvariantException('Số tiền rút vượt quá số dư hiện có trong quỹ ảo.');
            }

            $allocation = SavingsAllocation::create([
                'user_id' => $userId,
                'savings_goal_id' => $lockedGoal->id,
                'financial_account_id' => $lockedGoal->financial_account_id,
                'direction' => 'release',
                'amount' => $amount,
                'occurred_date' => $occurredDate,
                'note' => $note,
            ]);

            $newAmount = (int) $lockedGoal->current_amount - $amount;
            $lockedGoal->update([
                'current_amount' => $newAmount,
                'status' => $newAmount >= $lockedGoal->target_amount ? GoalStatus::Completed : GoalStatus::Active,
            ]);

            return $allocation;
        });
    }
}

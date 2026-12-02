<?php

declare(strict_types=1);

namespace App\Domain\Debts\Services;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\FinancialAccountType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\CreditCard;
use App\Models\Transaction;
use App\Services\DateBoundaryHelper;
use Illuminate\Support\Facades\DB;

final class CreditCardService
{
    public function __construct(
        private readonly CreateFinancialAccountAction $createAccount,
        private readonly CreateTransactionAction $createTransaction,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCard(int $userId, array $data): CreditCard
    {
        return DB::transaction(function () use ($userId, $data): CreditCard {
            $account = $this->createAccount->execute($userId, [
                'name' => (string) $data['name'],
                'account_type' => FinancialAccountType::CreditCard,
                'institution_name' => $data['bank_name'],
                'last_four' => $data['last_four'],
                'opening_balance_minor' => (int) ($data['opening_debt_minor'] ?? 0),
                'opening_date' => $data['opening_date'] ?? DateBoundaryHelper::todayString(),
                'include_in_available_cash' => false, // Hạn mức thẻ KHÔNG tính vào tiền khả dụng
                'include_in_net_worth' => true,
            ]);

            return CreditCard::create([
                'user_id' => $userId,
                'financial_account_id' => $account->id,
                'bank_name' => (string) $data['bank_name'],
                'last_four' => (string) $data['last_four'],
                'credit_limit_minor' => (int) $data['credit_limit_minor'],
                'statement_day' => (int) $data['statement_day'],
                'payment_due_day' => (int) $data['payment_due_day'],
                'grace_days' => (int) ($data['grace_days'] ?? 15),
            ]);
        });
    }

    /**
     * Thanh toán dư nợ thẻ từ tài khoản ngân hàng (chỉ giảm nợ thẻ & giảm tiền ngân hàng, KHÔNG tính chi phí lần 2).
     */
    public function payCard(CreditCard $card, int $userId, int $sourceAccountId, int $amountMinor, ?string $paidDate = null): Transaction
    {
        if ($card->user_id !== $userId) {
            throw new FinancialInvariantException('Không có quyền thanh toán thẻ này.');
        }

        return $this->createTransaction->execute($userId, [
            'type' => TransactionType::CreditPayment,
            'title' => "Thanh toán thẻ {$card->bank_name} (••{$card->last_four})",
            'amount_minor' => $amountMinor,
            'source_account_id' => $sourceAccountId,
            'destination_account_id' => $card->financial_account_id,
            'effective_date' => $paidDate ?? DateBoundaryHelper::todayString(),
            'status' => TransactionStatus::Posted,
        ]);
    }
}

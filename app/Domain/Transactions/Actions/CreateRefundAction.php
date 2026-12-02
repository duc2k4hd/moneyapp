<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Actions;

use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Transaction;

final class CreateRefundAction
{
    public function __construct(
        private readonly CreateTransactionAction $createTransaction,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Transaction $original, int $userId, array $data): Transaction
    {
        if ($original->user_id !== $userId || $original->status !== TransactionStatus::Posted) {
            throw new FinancialInvariantException('Chỉ có thể hoàn tiền cho giao dịch đã ghi sổ hợp lệ.');
        }

        if (! in_array($original->type, [TransactionType::Expense, TransactionType::CreditPurchase], true)) {
            throw new FinancialInvariantException('Chỉ hỗ trợ hoàn tiền cho khoản chi hoặc giao dịch thẻ tín dụng.');
        }

        $refundAmount = (int) $data['amount_minor'];
        $remaining = $original->refundableRemainingMinor();

        if ($refundAmount <= 0 || $refundAmount > $remaining) {
            throw new FinancialInvariantException("Số tiền hoàn vượt quá số tiền còn có thể hoàn ({$remaining} ₫).");
        }

        return $this->createTransaction->execute($userId, [
            'type' => TransactionType::Refund,
            'title' => (string) ($data['title'] ?? "Hoàn tiền: {$original->title}"),
            'amount_minor' => $refundAmount,
            'destination_account_id' => $data['destination_account_id'] ?? $original->source_account_id,
            'category_id' => $data['category_id'] ?? $original->category_id,
            'related_transaction_id' => $original->id,
            'occurred_at' => $data['occurred_at'] ?? now('Asia/Ho_Chi_Minh'),
            'effective_date' => $data['effective_date'] ?? null,
            'notes' => $data['notes'] ?? null,
            'status' => TransactionStatus::Posted,
        ]);
    }
}

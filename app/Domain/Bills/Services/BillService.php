<?php

declare(strict_types=1);

namespace App\Domain\Bills\Services;

use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\BillStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Transaction;
use App\Services\DateBoundaryHelper;
use Illuminate\Support\Facades\DB;

final class BillService
{
    public function __construct(
        private readonly CreateTransactionAction $createTransaction,
    ) {}

    public function payBill(
        Bill $bill,
        int $userId,
        int $amountMinor,
        int $sourceAccountId,
        ?string $paidDate = null,
        ?int $actualAmountMinor = null,
    ): BillPayment {
        if ($bill->user_id !== $userId) {
            throw new FinancialInvariantException('Không có quyền thanh toán hóa đơn này.');
        }

        if (in_array($bill->status, [BillStatus::Paid, BillStatus::Cancelled], true)) {
            throw new FinancialInvariantException('Hóa đơn đã thanh toán xong hoặc đã bị hủy.');
        }

        if ($amountMinor <= 0) {
            throw new FinancialInvariantException('Số tiền thanh toán phải lớn hơn 0.');
        }

        return DB::transaction(function () use ($bill, $userId, $amountMinor, $sourceAccountId, $paidDate, $actualAmountMinor): BillPayment {
            if ($actualAmountMinor !== null) {
                $bill->actual_amount_minor = $actualAmountMinor;
            }

            $remaining = $bill->remainingAmountMinor();
            if ($amountMinor > $remaining) {
                throw new FinancialInvariantException("Số tiền thanh toán vượt quá số còn lại ({$remaining} ₫).");
            }

            $date = $paidDate ?? DateBoundaryHelper::todayString();

            $tx = $this->createTransaction->execute($userId, [
                'type' => TransactionType::Expense,
                'title' => "Thanh toán: {$bill->name}",
                'amount_minor' => $amountMinor,
                'source_account_id' => $sourceAccountId,
                'category_id' => $bill->category_id,
                'payee_id' => $bill->payee_id,
                'effective_date' => $date,
                'occurred_at' => $date.' '.DateBoundaryHelper::now()->format('H:i:s'),
                'status' => TransactionStatus::Posted,
                'source_origin' => 'bill',
            ]);

            $payment = BillPayment::create([
                'bill_id' => $bill->id,
                'transaction_id' => $tx->id,
                'amount_minor' => $amountMinor,
                'paid_date' => $date,
            ]);

            $newPaid = $bill->paid_amount_minor + $amountMinor;
            $target = $bill->targetAmountMinor();
            $newStatus = $newPaid >= $target ? BillStatus::Paid : BillStatus::Partial;

            $bill->update([
                'actual_amount_minor' => $bill->actual_amount_minor,
                'paid_amount_minor' => $newPaid,
                'status' => $newStatus,
                'paid_at' => $newStatus === BillStatus::Paid ? now('UTC') : null,
                'version' => $bill->version + 1,
            ]);

            return $payment;
        });
    }

    /**
     * Gắn một giao dịch đã nhập thủ công vào hóa đơn để không tạo giao dịch trùng.
     */
    public function linkExistingTransaction(Bill $bill, Transaction $transaction): BillPayment
    {
        if ($bill->user_id !== $transaction->user_id) {
            throw new FinancialInvariantException('Giao dịch không thuộc về chủ sở hữu hóa đơn.');
        }

        if ($transaction->status !== TransactionStatus::Posted) {
            throw new FinancialInvariantException('Chỉ có thể liên kết giao dịch đã ghi sổ.');
        }

        if (BillPayment::where('transaction_id', $transaction->id)->exists()) {
            throw new FinancialInvariantException('Giao dịch này đã được liên kết với một hóa đơn khác.');
        }

        return DB::transaction(function () use ($bill, $transaction): BillPayment {
            $amount = min($transaction->amount_minor, $bill->remainingAmountMinor());
            if ($amount <= 0) {
                throw new FinancialInvariantException('Hóa đơn không còn số tiền cần thanh toán.');
            }

            $payment = BillPayment::create([
                'bill_id' => $bill->id,
                'transaction_id' => $transaction->id,
                'amount_minor' => $amount,
                'paid_date' => $transaction->effective_date->toDateString(),
            ]);

            $newPaid = $bill->paid_amount_minor + $amount;
            $newStatus = $newPaid >= $bill->targetAmountMinor() ? BillStatus::Paid : BillStatus::Partial;

            $bill->update([
                'paid_amount_minor' => $newPaid,
                'status' => $newStatus,
                'paid_at' => $newStatus === BillStatus::Paid ? now('UTC') : null,
                'version' => $bill->version + 1,
            ]);

            return $payment;
        });
    }
}

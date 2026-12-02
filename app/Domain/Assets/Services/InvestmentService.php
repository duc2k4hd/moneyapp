<?php

declare(strict_types=1);

namespace App\Domain\Assets\Services;

use App\Domain\Ledger\DTOs\PostingLineDTO;
use App\Domain\Ledger\DTOs\PostingRequestDTO;
use App\Domain\Ledger\Services\LedgerPostingService;
use App\Domain\Ledger\Services\SystemLedgerAccountService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\AssetType;
use App\Enums\JournalDirection;
use App\Enums\JournalEntryType;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\FinancialAccount;
use App\Models\InvestmentHolding;
use App\Models\InvestmentTransaction;
use Illuminate\Support\Facades\DB;

final class InvestmentService
{
    public function __construct(
        private readonly LedgerPostingService $ledgerPosting,
        private readonly SystemLedgerAccountService $systemLedger,
        private readonly CreateTransactionAction $createTransaction,
    ) {}

    public function buy(
        int $userId,
        int $investmentAccountId,
        int $sourcePaymentAccountId,
        string $symbol,
        string $name,
        AssetType $assetType,
        int $quantityScaled,
        int $unitPriceMinor,
        int $feeMinor,
        string $occurredDate,
        ?string $note = null
    ): InvestmentTransaction {
        if ($quantityScaled <= 0 || $unitPriceMinor <= 0) {
            throw new FinancialInvariantException('Số lượng và đơn giá mua đầu tư phải lớn hơn 0.');
        }

        if ($feeMinor < 0) {
            throw new FinancialInvariantException('Phí giao dịch không được âm.');
        }

        $grossAmount = (int) bcdiv(
            bcmul((string) $quantityScaled, (string) $unitPriceMinor, 0),
            (string) InvestmentHolding::QUANTITY_SCALE,
            0
        );

        if ($grossAmount <= 0) {
            throw new FinancialInvariantException('Giá trị mua đầu tư quy đổi phải lớn hơn 0.');
        }

        $normalizedSymbol = strtoupper(trim($symbol));
        if ($normalizedSymbol === '') {
            throw new FinancialInvariantException('Mã tài sản đầu tư không được để trống.');
        }

        return DB::transaction(function () use (
            $userId,
            $investmentAccountId,
            $sourcePaymentAccountId,
            $normalizedSymbol,
            $name,
            $assetType,
            $quantityScaled,
            $unitPriceMinor,
            $feeMinor,
            $grossAmount,
            $occurredDate,
            $note
        ): InvestmentTransaction {
            $investmentAccount = FinancialAccount::where('user_id', $userId)->findOrFail($investmentAccountId);
            $sourceAccount = FinancialAccount::where('user_id', $userId)->findOrFail($sourcePaymentAccountId);

            $lines = [];
            if ($sourceAccount->id !== $investmentAccount->id) {
                $lines[] = new PostingLineDTO(
                    ledgerAccountId: (int) $investmentAccount->ledger_account_id,
                    direction: JournalDirection::Debit,
                    amountMinor: $grossAmount,
                    financialAccountId: (int) $investmentAccount->id,
                    memo: 'Mua '.$normalizedSymbol,
                );

                if ($feeMinor > 0) {
                    $feeLedger = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::EXPENSE_BANK_FEE);
                    $lines[] = new PostingLineDTO(
                        ledgerAccountId: (int) $feeLedger->id,
                        direction: JournalDirection::Debit,
                        amountMinor: $feeMinor,
                        memo: 'Phí mua '.$normalizedSymbol,
                    );
                }

                $lines[] = new PostingLineDTO(
                    ledgerAccountId: (int) $sourceAccount->ledger_account_id,
                    direction: JournalDirection::Credit,
                    amountMinor: $grossAmount + $feeMinor,
                    financialAccountId: (int) $sourceAccount->id,
                    memo: 'Thanh toán mua '.$normalizedSymbol,
                );
            } elseif ($feeMinor > 0) {
                $feeLedger = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::EXPENSE_BANK_FEE);
                $lines[] = new PostingLineDTO(
                    ledgerAccountId: (int) $feeLedger->id,
                    direction: JournalDirection::Debit,
                    amountMinor: $feeMinor,
                    memo: 'Phí mua '.$normalizedSymbol,
                );
                $lines[] = new PostingLineDTO(
                    ledgerAccountId: (int) $investmentAccount->ledger_account_id,
                    direction: JournalDirection::Credit,
                    amountMinor: $feeMinor,
                    financialAccountId: (int) $investmentAccount->id,
                    memo: 'Trừ phí mua '.$normalizedSymbol,
                );
            }

            if (count($lines) >= 2) {
                $this->ledgerPosting->post(new PostingRequestDTO(
                    userId: $userId,
                    entryType: JournalEntryType::Normal,
                    effectiveDate: $occurredDate,
                    description: 'Mua đầu tư '.$normalizedSymbol,
                    lines: $lines,
                    createdBy: $userId,
                ));
            }

            $holding = InvestmentHolding::where('user_id', $userId)
                ->where('financial_account_id', $investmentAccount->id)
                ->where('symbol', $normalizedSymbol)
                ->lockForUpdate()
                ->first();

            if ($holding === null) {
                $holding = InvestmentHolding::create([
                    'user_id' => $userId,
                    'financial_account_id' => $investmentAccount->id,
                    'symbol' => $normalizedSymbol,
                    'name' => trim($name) !== '' ? trim($name) : $normalizedSymbol,
                    'asset_type' => $assetType,
                    'quantity_scaled' => 0,
                    'avg_cost_minor' => 0,
                    'total_cost_minor' => 0,
                    'market_price_minor' => $unitPriceMinor,
                    'realized_gain_minor' => 0,
                ]);
            }

            $newTotalCost = (int) $holding->total_cost_minor + $grossAmount;
            $newQtyScaled = (int) $holding->quantity_scaled + $quantityScaled;
            $newAvgCost = (int) bcdiv(
                bcmul((string) $newTotalCost, (string) InvestmentHolding::QUANTITY_SCALE, 0),
                (string) $newQtyScaled,
                0
            );

            $holding->update([
                'quantity_scaled' => $newQtyScaled,
                'total_cost_minor' => $newTotalCost,
                'avg_cost_minor' => $newAvgCost,
                'market_price_minor' => $unitPriceMinor,
            ]);

            return InvestmentTransaction::create([
                'user_id' => $userId,
                'investment_holding_id' => $holding->id,
                'action' => 'buy',
                'quantity_scaled' => $quantityScaled,
                'unit_price_minor' => $unitPriceMinor,
                'fee_minor' => $feeMinor,
                'gross_amount_minor' => $grossAmount,
                'realized_gain_minor' => 0,
                'occurred_date' => $occurredDate,
                'note' => $note,
            ]);
        });
    }

    public function sell(
        int $userId,
        InvestmentHolding $holding,
        int $destinationAccountId,
        int $quantityScaled,
        int $unitPriceMinor,
        int $feeMinor,
        string $occurredDate,
        ?string $note = null
    ): InvestmentTransaction {
        if ($quantityScaled <= 0 || $unitPriceMinor <= 0) {
            throw new FinancialInvariantException('Số lượng và đơn giá bán phải lớn hơn 0.');
        }

        if ($feeMinor < 0) {
            throw new FinancialInvariantException('Phí giao dịch không được âm.');
        }

        return DB::transaction(function () use (
            $userId,
            $holding,
            $destinationAccountId,
            $quantityScaled,
            $unitPriceMinor,
            $feeMinor,
            $occurredDate,
            $note
        ): InvestmentTransaction {
            $lockedHolding = InvestmentHolding::where('user_id', $userId)->lockForUpdate()->findOrFail($holding->id);

            if ($quantityScaled > (int) $lockedHolding->quantity_scaled) {
                throw new FinancialInvariantException('Số lượng bán vượt quá số lượng đang nắm giữ.');
            }

            $grossAmount = (int) bcdiv(
                bcmul((string) $quantityScaled, (string) $unitPriceMinor, 0),
                (string) InvestmentHolding::QUANTITY_SCALE,
                0
            );
            $proceedsNet = $grossAmount - $feeMinor;

            if ($proceedsNet <= 0) {
                throw new FinancialInvariantException('Số tiền thực nhận sau phí khi bán phải lớn hơn 0.');
            }

            if ($quantityScaled === (int) $lockedHolding->quantity_scaled) {
                $costOfSold = (int) $lockedHolding->total_cost_minor;
            } else {
                $costOfSold = (int) bcdiv(
                    bcmul((string) $lockedHolding->total_cost_minor, (string) $quantityScaled, 0),
                    (string) $lockedHolding->quantity_scaled,
                    0
                );
            }

            $realizedGain = $proceedsNet - $costOfSold;

            $investmentAccount = FinancialAccount::where('user_id', $userId)->findOrFail($lockedHolding->financial_account_id);
            $destAccount = FinancialAccount::where('user_id', $userId)->findOrFail($destinationAccountId);

            $lines = [
                new PostingLineDTO(
                    ledgerAccountId: (int) $destAccount->ledger_account_id,
                    direction: JournalDirection::Debit,
                    amountMinor: $proceedsNet,
                    financialAccountId: (int) $destAccount->id,
                    memo: 'Tiền bán '.$lockedHolding->symbol,
                ),
            ];

            if ($costOfSold > 0) {
                $lines[] = new PostingLineDTO(
                    ledgerAccountId: (int) $investmentAccount->ledger_account_id,
                    direction: JournalDirection::Credit,
                    amountMinor: $costOfSold,
                    financialAccountId: (int) $investmentAccount->id,
                    memo: 'Giá vốn bán '.$lockedHolding->symbol,
                );
            }

            if ($realizedGain > 0) {
                $gainLedger = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::INCOME_INVESTMENT_GAIN);
                $lines[] = new PostingLineDTO(
                    ledgerAccountId: (int) $gainLedger->id,
                    direction: JournalDirection::Credit,
                    amountMinor: $realizedGain,
                    memo: 'Lãi thực hiện '.$lockedHolding->symbol,
                );
            } elseif ($realizedGain < 0) {
                $lossLedger = $this->systemLedger->getSystemAccount($userId, SystemLedgerAccountService::EXPENSE_INVESTMENT_LOSS);
                $lines[] = new PostingLineDTO(
                    ledgerAccountId: (int) $lossLedger->id,
                    direction: JournalDirection::Debit,
                    amountMinor: abs($realizedGain),
                    memo: 'Lỗ thực hiện '.$lockedHolding->symbol,
                );
            }

            $this->ledgerPosting->post(new PostingRequestDTO(
                userId: $userId,
                entryType: JournalEntryType::Normal,
                effectiveDate: $occurredDate,
                description: 'Bán đầu tư '.$lockedHolding->symbol,
                lines: $lines,
                createdBy: $userId,
            ));

            $remainingQty = (int) $lockedHolding->quantity_scaled - $quantityScaled;
            $remainingCost = max(0, (int) $lockedHolding->total_cost_minor - $costOfSold);

            $lockedHolding->update([
                'quantity_scaled' => $remainingQty,
                'total_cost_minor' => $remainingCost,
                'avg_cost_minor' => $remainingQty === 0 ? 0 : (int) $lockedHolding->avg_cost_minor,
                'market_price_minor' => $unitPriceMinor,
                'realized_gain_minor' => (int) $lockedHolding->realized_gain_minor + $realizedGain,
            ]);

            return InvestmentTransaction::create([
                'user_id' => $userId,
                'investment_holding_id' => $lockedHolding->id,
                'action' => 'sell',
                'quantity_scaled' => $quantityScaled,
                'unit_price_minor' => $unitPriceMinor,
                'fee_minor' => $feeMinor,
                'gross_amount_minor' => $grossAmount,
                'realized_gain_minor' => $realizedGain,
                'occurred_date' => $occurredDate,
                'note' => $note,
            ]);
        });
    }

    public function recordDividend(
        int $userId,
        InvestmentHolding $holding,
        int $destinationAccountId,
        int $amountMinor,
        string $occurredDate,
        ?string $note = null
    ): InvestmentTransaction {
        if ($amountMinor <= 0) {
            throw new FinancialInvariantException('Số tiền cổ tức phải lớn hơn 0.');
        }

        return DB::transaction(function () use ($userId, $holding, $destinationAccountId, $amountMinor, $occurredDate, $note): InvestmentTransaction {
            $tx = $this->createTransaction->execute($userId, [
                'type' => TransactionType::Income,
                'title' => 'Cổ tức: '.$holding->symbol,
                'amount_minor' => $amountMinor,
                'destination_account_id' => $destinationAccountId,
                'effective_date' => $occurredDate,
                'note' => $note,
            ]);

            return InvestmentTransaction::create([
                'user_id' => $userId,
                'investment_holding_id' => $holding->id,
                'transaction_id' => $tx->id,
                'action' => 'dividend',
                'quantity_scaled' => 0,
                'unit_price_minor' => 0,
                'fee_minor' => 0,
                'gross_amount_minor' => $amountMinor,
                'realized_gain_minor' => $amountMinor,
                'occurred_date' => $occurredDate,
                'note' => $note,
            ]);
        });
    }
}

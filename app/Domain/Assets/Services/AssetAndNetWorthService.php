<?php

declare(strict_types=1);

namespace App\Domain\Assets\Services;

use App\Enums\AssetType;
use App\Enums\JournalDirection;
use App\Enums\LedgerAccountType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Asset;
use App\Models\AssetValuation;
use App\Models\BalanceSnapshot;
use App\Models\FinancialAccount;
use App\Services\DateBoundaryHelper;
use Illuminate\Support\Facades\DB;

final class AssetAndNetWorthService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createAsset(int $userId, array $data): Asset
    {
        $assetType = $data['asset_type'] instanceof AssetType
            ? $data['asset_type']
            : AssetType::from((string) $data['asset_type']);

        $financialAccountId = isset($data['financial_account_id']) && $data['financial_account_id'] !== ''
            ? (int) $data['financial_account_id']
            : null;

        if ($financialAccountId !== null) {
            FinancialAccount::where('user_id', $userId)->findOrFail($financialAccountId);
        }

        // Chống đếm trùng: tài sản gắn với financial_account không đứng độc lập trên Net Worth.
        $isStandalone = $financialAccountId === null
            ? (bool) ($data['is_standalone'] ?? true)
            : false;

        $purchasePrice = max(0, (int) ($data['purchase_price'] ?? 0));
        $currentValuation = max(0, (int) ($data['current_valuation'] ?? $purchasePrice));
        $valuedAt = (string) ($data['purchase_date'] ?? DateBoundaryHelper::now()->toDateString());

        return DB::transaction(function () use (
            $userId,
            $financialAccountId,
            $data,
            $assetType,
            $isStandalone,
            $purchasePrice,
            $currentValuation,
            $valuedAt
        ): Asset {
            $asset = Asset::create([
                'user_id' => $userId,
                'financial_account_id' => $financialAccountId,
                'name' => trim((string) $data['name']),
                'asset_type' => $assetType,
                'is_standalone' => $isStandalone,
                'include_in_net_worth' => (bool) ($data['include_in_net_worth'] ?? true),
                'purchase_date' => $data['purchase_date'] ?? null,
                'purchase_price' => $purchasePrice,
                'current_valuation' => $currentValuation,
                'status' => 'active',
                'notes' => $data['notes'] ?? null,
            ]);

            AssetValuation::create([
                'user_id' => $userId,
                'asset_id' => $asset->id,
                'valuation_amount' => $currentValuation,
                'valued_at' => $valuedAt,
                'source' => 'initial',
                'note' => 'Giá trị ghi nhận ban đầu',
            ]);

            return $asset;
        });
    }

    public function recordValuation(
        int $userId,
        Asset $asset,
        int $valuationAmount,
        string $valuedAt,
        string $source = 'manual',
        ?string $note = null
    ): AssetValuation {
        if ($valuationAmount < 0) {
            throw new FinancialInvariantException('Giá trị định giá tài sản không được âm.');
        }

        return DB::transaction(function () use ($userId, $asset, $valuationAmount, $valuedAt, $source, $note): AssetValuation {
            $locked = Asset::where('user_id', $userId)->lockForUpdate()->findOrFail($asset->id);

            $valuation = AssetValuation::create([
                'user_id' => $userId,
                'asset_id' => $locked->id,
                'valuation_amount' => $valuationAmount,
                'valued_at' => $valuedAt,
                'source' => $source,
                'note' => $note,
            ]);

            $latest = AssetValuation::where('asset_id', $locked->id)
                ->orderByDesc('valued_at')
                ->orderByDesc('id')
                ->first();

            if ($latest !== null) {
                $locked->update(['current_valuation' => (int) $latest->valuation_amount]);
            }

            return $valuation;
        });
    }

    /**
     * Tính Net Worth lịch sử tại thời điểm cuối ngày $date (effective_date <= $date, valued_at <= $date).
     *
     * @return array<string, int|string>
     */
    public function netWorthAt(int $userId, string $date): array
    {
        $accounts = FinancialAccount::with('ledgerAccount')
            ->where('user_id', $userId)
            ->get();

        $lineSums = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_entries.user_id', $userId)
            ->whereDate('journal_entries.effective_date', '<=', $date)
            ->whereNotNull('journal_lines.financial_account_id')
            ->selectRaw(
                'journal_lines.financial_account_id,
                 SUM(CASE WHEN journal_lines.direction = ? THEN journal_lines.base_amount_minor ELSE 0 END) as total_debit,
                 SUM(CASE WHEN journal_lines.direction = ? THEN journal_lines.base_amount_minor ELSE 0 END) as total_credit',
                [JournalDirection::Debit->value, JournalDirection::Credit->value]
            )
            ->groupBy('journal_lines.financial_account_id')
            ->get()
            ->keyBy('financial_account_id');

        $accountsTotal = 0;
        $totalLiabilities = 0;
        $availableCash = 0;

        foreach ($accounts as $account) {
            $row = $lineSums->get($account->id);
            $debit = (int) ($row->total_debit ?? 0);
            $credit = (int) ($row->total_credit ?? 0);

            $ledgerType = $account->ledgerAccount?->type;
            if ($ledgerType === LedgerAccountType::Liability) {
                $balance = $credit - $debit;
                $totalLiabilities += $balance;
            } else {
                $balance = $debit - $credit;
                if ($account->include_in_net_worth) {
                    $accountsTotal += $balance;
                }
                if ($account->include_in_available_cash) {
                    $availableCash += $balance;
                }
            }
        }

        // Chỉ tính tài sản độc lập (is_standalone = true) để chống đếm trùng với financial_accounts.
        $standaloneAssets = Asset::where('user_id', $userId)
            ->where('is_standalone', true)
            ->where('include_in_net_worth', true)
            ->where('status', 'active')
            ->get();

        $standaloneAssetsTotal = 0;
        foreach ($standaloneAssets as $asset) {
            if ($asset->purchase_date !== null && $asset->purchase_date->toDateString() > $date) {
                continue;
            }

            $val = AssetValuation::where('asset_id', $asset->id)
                ->whereDate('valued_at', '<=', $date)
                ->orderByDesc('valued_at')
                ->orderByDesc('id')
                ->first();

            if ($val !== null) {
                $standaloneAssetsTotal += (int) $val->valuation_amount;
            } else {
                $standaloneAssetsTotal += (int) $asset->purchase_price;
            }
        }

        $totalAssets = $accountsTotal + $standaloneAssetsTotal;
        $netWorth = $totalAssets - $totalLiabilities;

        return [
            'date' => $date,
            'accounts_total' => $accountsTotal,
            'standalone_assets_total' => $standaloneAssetsTotal,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'net_worth' => $netWorth,
            'available_cash' => $availableCash,
        ];
    }

    public function captureSnapshot(int $userId, string $date): BalanceSnapshot
    {
        $summary = $this->netWorthAt($userId, $date);

        $existing = BalanceSnapshot::where('user_id', $userId)
            ->whereDate('snapshot_date', $date)
            ->first();

        $payload = [
            'user_id' => $userId,
            'snapshot_date' => $date,
            'total_assets' => (int) $summary['total_assets'],
            'total_liabilities' => (int) $summary['total_liabilities'],
            'net_worth' => (int) $summary['net_worth'],
            'available_cash' => (int) $summary['available_cash'],
            'breakdown_json' => [
                'accounts_total' => (int) $summary['accounts_total'],
                'standalone_assets_total' => (int) $summary['standalone_assets_total'],
            ],
        ];

        if ($existing !== null) {
            $existing->update($payload);

            return $existing->refresh();
        }

        return BalanceSnapshot::create($payload);
    }
}

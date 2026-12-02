<?php

declare(strict_types=1);

namespace App\Http\Controllers\Assets;

use App\Domain\Assets\Services\AssetAndNetWorthService;
use App\Domain\Assets\Services\InvestmentService;
use App\Enums\AssetType;
use App\Enums\FinancialAccountStatus;
use App\Exceptions\FinancialInvariantException;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\FinancialAccount;
use App\Models\InvestmentHolding;
use App\Services\DateBoundaryHelper;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

final class AssetController extends Controller
{
    public function __construct(
        private readonly AssetAndNetWorthService $assetService,
        private readonly InvestmentService $investmentService,
    ) {}

    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;

        $assets = Asset::with(['financialAccount', 'valuations'])
            ->where('user_id', $userId)
            ->orderByDesc('id')
            ->get();

        $holdings = InvestmentHolding::with('financialAccount')
            ->where('user_id', $userId)
            ->orderBy('symbol')
            ->get();

        $accounts = FinancialAccount::with('balanceProjection')
            ->where('user_id', $userId)
            ->where('status', FinancialAccountStatus::Active)
            ->orderBy('sort_order')
            ->get();

        return view('assets.index', [
            'pageTitle' => PageTitleHelper::format('Tài Sản & Đầu Tư'),
            'assets' => $assets,
            'holdings' => $holdings,
            'accounts' => $accounts,
            'assetTypes' => AssetType::cases(),
            'today' => DateBoundaryHelper::now()->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'asset_type' => ['required', new Enum(AssetType::class)],
            'financial_account_id' => ['nullable', 'integer'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'integer', 'min:0'],
            'current_valuation' => ['required', 'integer', 'min:0'],
            'include_in_net_worth' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->assetService->createAsset((int) $request->user()->id, [
                ...$validated,
                'include_in_net_worth' => $request->boolean('include_in_net_worth', true),
            ]);
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('assets.index')->with('status', 'Đã ghi nhận tài sản mới.');
    }

    public function recordValuation(Request $request, Asset $asset): RedirectResponse
    {
        abort_if((int) $asset->user_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'valuation_amount' => ['required', 'integer', 'min:0'],
            'valued_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->assetService->recordValuation(
                (int) $request->user()->id,
                $asset,
                (int) $validated['valuation_amount'],
                (string) $validated['valued_at'],
                'manual',
                $validated['note'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('assets.index')->with('status', 'Đã cập nhật lịch sử định giá tài sản.');
    }

    public function buyInvestment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'financial_account_id' => ['required', 'integer'],
            'source_payment_account_id' => ['required', 'integer'],
            'symbol' => ['required', 'string', 'max:30'],
            'name' => ['required', 'string', 'max:150'],
            'asset_type' => ['required', new Enum(AssetType::class)],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_price_minor' => ['required', 'integer', 'min:1'],
            'fee_minor' => ['nullable', 'integer', 'min:0'],
            'occurred_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $quantityScaled = (int) bcmul((string) $validated['quantity'], (string) InvestmentHolding::QUANTITY_SCALE, 0);

        try {
            $this->investmentService->buy(
                (int) $request->user()->id,
                (int) $validated['financial_account_id'],
                (int) $validated['source_payment_account_id'],
                (string) $validated['symbol'],
                (string) $validated['name'],
                AssetType::from((string) $validated['asset_type']),
                $quantityScaled,
                (int) $validated['unit_price_minor'],
                (int) ($validated['fee_minor'] ?? 0),
                (string) $validated['occurred_date'],
                $validated['note'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('assets.index')->with('status', 'Đã ghi nhận giao dịch mua đầu tư.');
    }

    public function sellInvestment(Request $request, InvestmentHolding $holding): RedirectResponse
    {
        abort_if((int) $holding->user_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'destination_account_id' => ['required', 'integer'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_price_minor' => ['required', 'integer', 'min:1'],
            'fee_minor' => ['nullable', 'integer', 'min:0'],
            'occurred_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $quantityScaled = (int) bcmul((string) $validated['quantity'], (string) InvestmentHolding::QUANTITY_SCALE, 0);

        try {
            $this->investmentService->sell(
                (int) $request->user()->id,
                $holding,
                (int) $validated['destination_account_id'],
                $quantityScaled,
                (int) $validated['unit_price_minor'],
                (int) ($validated['fee_minor'] ?? 0),
                (string) $validated['occurred_date'],
                $validated['note'] ?? null,
            );
        } catch (FinancialInvariantException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('assets.index')->with('status', 'Đã ghi nhận giao dịch bán đầu tư.');
    }
}

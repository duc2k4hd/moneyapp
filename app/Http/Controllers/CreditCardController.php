<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Debts\Services\CreditCardService;
use App\Enums\FinancialAccountStatus;
use App\Exceptions\FinancialInvariantException;
use App\Models\CreditCard;
use App\Models\FinancialAccount;
use App\Models\User;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CreditCardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $cards = CreditCard::query()
            ->with('financialAccount.balanceProjection')
            ->where('user_id', $user->id)
            ->get();

        $paymentAccounts = FinancialAccount::where('user_id', $user->id)
            ->where('status', FinancialAccountStatus::Active)
            ->whereIn('account_type', ['cash', 'bank', 'ewallet'])
            ->orderBy('sort_order')
            ->get();

        return view('credit_cards.index', [
            'pageTitle' => PageTitleHelper::forKey('credit_cards'),
            'cards' => $cards,
            'paymentAccounts' => $paymentAccounts,
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function store(Request $request, CreditCardService $service): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'bank_name' => ['required', 'string', 'max:100'],
            'last_four' => ['required', 'digits:4'],
            'credit_limit_input' => ['required', 'string', 'max:30'],
            'statement_day' => ['required', 'integer', 'min:1', 'max:28'],
            'payment_due_day' => ['required', 'integer', 'min:1', 'max:28'],
        ]);

        try {
            $limitMinor = MoneyFormatter::parseInput((string) $validated['credit_limit_input']);
            $service->createCard((int) $request->user()?->id, [
                ...$validated,
                'credit_limit_minor' => $limitMinor,
            ]);
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->withErrors(['credit_limit_input' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã thêm thẻ tín dụng.');
    }

    public function pay(Request $request, CreditCard $card, CreditCardService $service): RedirectResponse
    {
        $validated = $request->validate([
            'source_account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'amount_input' => ['required', 'string', 'max:30'],
        ]);

        try {
            $amountMinor = MoneyFormatter::parseInput((string) $validated['amount_input']);
            $service->payCard($card, (int) $request->user()?->id, (int) $validated['source_account_id'], $amountMinor);
        } catch (FinancialInvariantException $e) {
            return back()->withErrors(['pay' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã thanh toán thẻ tín dụng.');
    }
}

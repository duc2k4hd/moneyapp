<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Debts\Services\InstallmentService;
use App\Enums\InterestMethod;
use App\Exceptions\FinancialInvariantException;
use App\Models\Installment;
use App\Models\User;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyFormatter;
use App\Services\PageTitleHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InstallmentController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $settings = $user->getOrCreateSettings();

        $installments = Installment::query()
            ->with('schedules')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return view('installments.index', [
            'pageTitle' => PageTitleHelper::format('Quản Lý Trả Góp'),
            'installments' => $installments,
            'methods' => [InterestMethod::None, InterestMethod::Fixed, InterestMethod::ReducingBalance],
            'defaultDate' => DateBoundaryHelper::todayString(),
            'privacyMode' => (bool) $settings->privacy_mode,
        ]);
    }

    public function store(Request $request, InstallmentService $service): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'total_price_input' => ['required', 'string', 'max:30'],
            'down_payment_input' => ['nullable', 'string', 'max:30'],
            'term_months' => ['required', 'integer', 'min:1', 'max:360'],
            'interest_method' => ['required', Rule::enum(InterestMethod::class)],
            'interest_rate_bps' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'start_date' => ['required', 'date'],
        ]);

        try {
            $totalPrice = MoneyFormatter::parseInput((string) $validated['total_price_input']);
            $downPayment = ! empty($validated['down_payment_input'])
                ? MoneyFormatter::parseInput((string) $validated['down_payment_input'])
                : 0;

            $service->createInstallment((int) $request->user()?->id, [
                ...$validated,
                'total_price_minor' => $totalPrice,
                'down_payment_minor' => $downPayment,
            ]);
        } catch (FinancialInvariantException $e) {
            return back()->withInput()->withErrors(['total_price_input' => $e->getMessage()]);
        }

        return back()->with('status', 'Đã tạo kế hoạch trả góp và bảng lịch từng kỳ.');
    }
}

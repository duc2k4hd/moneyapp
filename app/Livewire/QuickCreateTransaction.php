<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\CategoryType;
use App\Enums\FinancialAccountStatus;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\DuplicateIdempotencyException;
use App\Exceptions\FinancialInvariantException;
use App\Exceptions\InvalidMathExpressionException;
use App\Models\Category;
use App\Models\FinancialAccount;
use App\Services\DateBoundaryHelper;
use App\Services\MoneyFormatter;
use App\Services\SafeMathParser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Component;

class QuickCreateTransaction extends Component
{
    public string $mode = 'expense'; // expense|income|transfer

    public string $amountDisplay = '';

    public string $effectiveDate = '';

    public ?int $sourceAccountId = null;

    public ?int $destinationAccountId = null;

    public ?int $categoryId = null;

    public string $title = '';

    public string $notes = '';

    public string $feeInput = '';

    public bool $showAdvanced = false;

    public string $idempotencyKey = '';

    public ?string $errorMessage = null;

    public ?string $successMessage = null;

    public function mount(DefaultCategoriesService $seeder): void
    {
        $userId = (int) Auth::id();
        $seeder->ensureSeededForUser($userId);

        $this->effectiveDate = DateBoundaryHelper::todayString();
        $this->idempotencyKey = (string) Str::uuid();

        $firstAccount = FinancialAccount::where('user_id', $userId)
            ->where('status', FinancialAccountStatus::Active)
            ->orderBy('sort_order')
            ->first();

        $this->sourceAccountId = $firstAccount?->id;
        $this->destinationAccountId = $firstAccount?->id;
        $this->selectDefaultCategory();
    }

    public function setMode(string $mode): void
    {
        if (! in_array($mode, ['expense', 'income', 'transfer'], true)) {
            return;
        }

        $this->mode = $mode;
        $this->errorMessage = null;
        $this->selectDefaultCategory();
    }

    public function appendKey(string $key): void
    {
        $this->errorMessage = null;

        if ($key === 'backspace') {
            $this->amountDisplay = mb_substr($this->amountDisplay, 0, -1);

            return;
        }

        if ($key === 'clear') {
            $this->amountDisplay = '';

            return;
        }

        if (strlen($this->amountDisplay) < 20) {
            $this->amountDisplay .= $key;
        }
    }

    public function save(CreateTransactionAction $action, bool $addAnother = false): void
    {
        $this->errorMessage = null;
        $this->successMessage = null;

        $userId = (int) Auth::id();

        try {
            $raw = trim($this->amountDisplay);
            if ($raw === '') {
                throw new FinancialInvariantException('Vui lòng nhập số tiền.');
            }

            $amountMinor = preg_match('/[+\-*\/×÷−]/', $raw)
                ? SafeMathParser::evaluateToMinor($raw)
                : MoneyFormatter::parseInput($raw);

            $feeMinor = trim($this->feeInput) !== ''
                ? MoneyFormatter::parseInput($this->feeInput)
                : 0;

            $txType = match ($this->mode) {
                'income' => TransactionType::Income,
                'transfer' => TransactionType::Transfer,
                default => TransactionType::Expense,
            };

            $payload = [
                'type' => $txType,
                'title' => trim($this->title) !== '' ? trim($this->title) : null,
                'amount_minor' => $amountMinor,
                'fee_amount_minor' => $feeMinor,
                'source_account_id' => $this->mode === 'income' ? null : $this->sourceAccountId,
                'destination_account_id' => $this->mode === 'expense' ? null : $this->destinationAccountId,
                'category_id' => $this->mode === 'transfer' ? null : $this->categoryId,
                'effective_date' => $this->effectiveDate,
                'occurred_at' => $this->effectiveDate.' '.DateBoundaryHelper::now()->format('H:i:s'),
                'notes' => trim($this->notes) !== '' ? trim($this->notes) : null,
                'status' => TransactionStatus::Posted,
                'source_origin' => 'quick_add',
            ];

            if ($payload['title'] === null && $this->categoryId !== null) {
                $catName = Category::where('user_id', $userId)->where('id', $this->categoryId)->value('name');
                $payload['title'] = $catName ?: $txType->label();
            }

            $action->execute($userId, $payload, $this->idempotencyKey);

            // Cấp idempotency key mới cho lần nhập kế tiếp
            $this->idempotencyKey = (string) Str::uuid();
            $this->amountDisplay = '';
            $this->title = '';
            $this->notes = '';
            $this->feeInput = '';

            if (! $addAnother) {
                $this->redirectRoute('transactions.index');

                return;
            }

            $this->successMessage = 'Đã lưu giao dịch '.MoneyFormatter::format($amountMinor).'. Nhập giao dịch tiếp theo!';
        } catch (FinancialInvariantException|InvalidMathExpressionException|DuplicateIdempotencyException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    private function selectDefaultCategory(): void
    {
        if ($this->mode === 'transfer') {
            $this->categoryId = null;

            return;
        }

        $catType = $this->mode === 'income' ? CategoryType::Income : CategoryType::Expense;

        $this->categoryId = Category::where('user_id', Auth::id())
            ->where('type', $catType)
            ->whereNull('parent_id')
            ->where('is_archived', false)
            ->orderByDesc('is_pinned')
            ->orderBy('sort_order')
            ->value('id');
    }

    public function render()
    {
        $userId = (int) Auth::id();
        $accounts = FinancialAccount::with('balanceProjection')
            ->where('user_id', $userId)
            ->where('status', FinancialAccountStatus::Active)
            ->orderBy('sort_order')
            ->get();

        $catType = $this->mode === 'income' ? CategoryType::Income : CategoryType::Expense;
        $categories = $this->mode === 'transfer'
            ? collect()
            : Category::where('user_id', $userId)
                ->where('type', $catType)
                ->whereNull('parent_id')
                ->where('is_archived', false)
                ->orderByDesc('is_pinned')
                ->orderBy('sort_order')
                ->limit(9)
                ->get();

        return view('livewire.quick-create-transaction', [
            'accounts' => $accounts,
            'categories' => $categories,
        ]);
    }
}

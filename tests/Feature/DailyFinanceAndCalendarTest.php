<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\DailyFinance\Services\DailyFinanceService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\CategoryType;
use App\Enums\DailyReviewStatus;
use App\Enums\FinancialAccountType;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\DailyFinanceReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DailyFinanceAndCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_blocks_no_activity_confirmation_when_posted_transaction_exists(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);
        $wallet = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Ví mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 1_000_000,
            'opening_date' => '2026-12-01',
        ]);
        $cat = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->firstOrFail();

        app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Ăn sáng',
            'amount_minor' => 45_000,
            'source_account_id' => $wallet->id,
            'category_id' => $cat->id,
            'effective_date' => '2026-12-02',
        ]);

        $this->actingAs($user)
            ->post('/daily/2026-12-02/confirm', ['status' => DailyReviewStatus::NoActivity->value])
            ->assertSessionHasErrors('status');

        $this->actingAs($user)
            ->post('/daily/2026-12-02/confirm', ['status' => DailyReviewStatus::Confirmed->value])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            DailyReviewStatus::Confirmed,
            DailyFinanceReview::where('user_id', $user->id)->whereDate('review_date', '2026-12-02')->firstOrFail()->status
        );
    }

    public function test_adding_transaction_on_confirmed_no_activity_day_marks_needs_review(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);
        $wallet = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Ví mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 1_000_000,
            'opening_date' => '2026-12-01',
        ]);
        $cat = Category::where('user_id', $user->id)->where('type', CategoryType::Expense)->firstOrFail();

        // Xác nhận ngày không phát sinh giao dịch
        $this->actingAs($user)
            ->post('/daily/2026-12-02/confirm', ['status' => DailyReviewStatus::NoActivity->value])
            ->assertSessionHasNoErrors();

        // Phát sinh giao dịch mới trong ngày đã xác nhận -> tự chuyển sang needs_review
        app(CreateTransactionAction::class)->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Mua nước',
            'amount_minor' => 20_000,
            'source_account_id' => $wallet->id,
            'category_id' => $cat->id,
            'effective_date' => '2026-12-02',
        ]);

        $review = DailyFinanceReview::where('user_id', $user->id)->whereDate('review_date', '2026-12-02')->firstOrFail();
        $this->assertSame(DailyReviewStatus::NeedsReview, $review->status);

        // Kiểm tra số dư đầu ngày & cuối ngày chính xác
        $summary = app(DailyFinanceService::class)->getSummaryForDate($user->id, '2026-12-02');
        $this->assertSame(1_000_000, $summary['opening_cash_minor']);
        $this->assertSame(980_000, $summary['closing_cash_minor']);
        $this->assertSame(20_000, $summary['expense_minor']);
    }

    public function test_calendar_renders_monthly_and_daily_screens(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/daily/2026-12-02')->assertOk();
        $this->actingAs($user)->get('/calendar?year=2026&month=12')->assertOk()->assertSee('Tháng 12/2026');
    }
}

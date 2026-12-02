<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\FinancialAccountType;
use App\Enums\TransactionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_global_search_finds_user_records_and_isolates_other_users(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $bank = app(CreateFinancialAccountAction::class)->execute($owner->id, [
            'name' => 'Ngân hàng Vietcombank',
            'account_type' => FinancialAccountType::Bank,
            'opening_balance_minor' => 10_000_000,
        ]);

        app(CreateTransactionAction::class)->execute($owner->id, [
            'type' => TransactionType::Expense,
            'title' => 'Mua máy pha cà phê đặc biệt',
            'amount_minor' => 2_500_000,
            'source_account_id' => $bank->id,
            'effective_date' => '2026-12-02',
        ]);

        $this->actingAs($owner)
            ->get(route('search.index', ['q' => 'cà phê']))
            ->assertOk()
            ->assertSee('Mua máy pha cà phê đặc biệt');

        $this->actingAs($other)
            ->get(route('search.index', ['q' => 'cà phê']))
            ->assertOk()
            ->assertDontSee('Mua máy pha cà phê đặc biệt');
    }
}

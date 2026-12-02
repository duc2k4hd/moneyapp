<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Domain\Categories\Actions\ManageCategoryAction;
use App\Domain\Categories\Services\DefaultCategoriesService;
use App\Domain\Transactions\Actions\CreateTransactionAction;
use App\Enums\CategoryType;
use App\Enums\FinancialAccountType;
use App\Enums\TransactionType;
use App\Exceptions\FinancialInvariantException;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_vietnamese_categories_are_seeded_with_ledger_accounts(): void
    {
        $user = User::factory()->create();
        app(DefaultCategoriesService::class)->ensureSeededForUser($user->id);

        $this->assertTrue(Category::where('user_id', $user->id)->where('name', 'Ăn Uống')->exists());
        $this->assertTrue(Category::where('user_id', $user->id)->where('name', 'Tiền Lương')->exists());
    }

    public function test_prevents_category_hierarchy_loop(): void
    {
        $user = User::factory()->create();
        $manager = app(ManageCategoryAction::class);

        $parent = $manager->create($user->id, ['name' => 'Cha', 'type' => CategoryType::Expense]);
        $child = $manager->create($user->id, ['name' => 'Con', 'type' => CategoryType::Expense, 'parent_id' => $parent->id]);

        $this->expectException(FinancialInvariantException::class);
        $manager->update($parent, ['name' => 'Cha', 'parent_id' => $child->id]);
    }

    public function test_merging_category_reassigns_transactions_and_archives_source(): void
    {
        $user = User::factory()->create();
        $manager = app(ManageCategoryAction::class);
        $txAction = app(CreateTransactionAction::class);
        $accAction = app(CreateFinancialAccountAction::class);

        $wallet = $accAction->execute($user->id, [
            'name' => 'Ví mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 1_000_000,
            'opening_date' => '2026-12-01',
        ]);

        $catA = $manager->create($user->id, ['name' => 'Cà phê A', 'type' => CategoryType::Expense]);
        $catB = $manager->create($user->id, ['name' => 'Cà phê B', 'type' => CategoryType::Expense]);

        $tx = $txAction->execute($user->id, [
            'type' => TransactionType::Expense,
            'title' => 'Uống cà phê',
            'amount_minor' => 50_000,
            'source_account_id' => $wallet->id,
            'category_id' => $catA->id,
            'effective_date' => '2026-12-02',
        ]);

        $manager->merge($catA, $catB);

        $this->assertTrue($catA->fresh()->is_archived);
        $this->assertSame($catB->id, $catA->fresh()->merged_into_id);
        $this->assertSame($catB->id, $tx->fresh()->category_id);
    }
}

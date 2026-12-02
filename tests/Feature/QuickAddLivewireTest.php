<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Accounts\Actions\CreateFinancialAccountAction;
use App\Enums\FinancialAccountType;
use App\Livewire\QuickCreateTransaction;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class QuickAddLivewireTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_add_evaluates_math_expression_and_prevents_double_submit(): void
    {
        $user = User::factory()->create();
        $wallet = app(CreateFinancialAccountAction::class)->execute($user->id, [
            'name' => 'Ví mặt',
            'account_type' => FinancialAccountType::Cash,
            'opening_balance_minor' => 1_000_000,
            'opening_date' => '2026-12-01',
        ]);

        $this->actingAs($user);

        $component = Livewire::test(QuickCreateTransaction::class)
            ->set('amountDisplay', '35.000 + 20.000')
            ->set('sourceAccountId', $wallet->id);

        $fixedKey = $component->get('idempotencyKey');

        // Lần 1: lưu và thêm tiếp
        $component->call('save', true)
            ->assertSet('errorMessage', null);

        $this->assertSame(945_000, $wallet->fresh()->currentBalanceMinor());
        $this->assertSame(1, Transaction::count());

        // Giả lập gửi lại cùng idempotencyKey -> không tạo giao dịch thứ 2
        $component->set('idempotencyKey', $fixedKey)
            ->set('amountDisplay', '55.000')
            ->call('save', true);

        $this->assertSame(945_000, $wallet->fresh()->currentBalanceMinor());
        $this->assertSame(1, Transaction::count());
    }
}

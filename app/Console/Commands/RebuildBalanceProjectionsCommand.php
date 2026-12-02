<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Models\User;
use Illuminate\Console\Command;

class RebuildBalanceProjectionsCommand extends Command
{
    protected $signature = 'moneyapp:rebuild-balance-projections {--user= : ID người dùng cần dựng lại}';

    protected $description = 'Dựng lại toàn bộ số dư account_balance_projections từ journal_lines';

    public function handle(LedgerIntegrityService $integrity): int
    {
        $query = User::query();
        if ($this->option('user')) {
            $query->where('id', (int) $this->option('user'));
        }

        foreach ($query->get() as $user) {
            $count = $integrity->rebuildProjections($user->id);
            $this->info("[User #{$user->id}] Đã dựng lại số dư cho {$count} tài khoản từ Sổ cái kép.");
        }

        return self::SUCCESS;
    }
}

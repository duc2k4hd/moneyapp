<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Ledger\Services\LedgerIntegrityService;
use App\Models\User;
use Illuminate\Console\Command;

class ReconcileLedgerCommand extends Command
{
    protected $signature = 'moneyapp:reconcile-ledger {--user= : ID người dùng cần kiểm tra}';

    protected $description = 'Kiểm tra cân bằng toàn bộ Sổ cái kép và đối chiếu với bảng chiếu số dư';

    public function handle(LedgerIntegrityService $integrity): int
    {
        $query = User::query();
        if ($this->option('user')) {
            $query->where('id', (int) $this->option('user'));
        }

        $hasError = false;
        foreach ($query->get() as $user) {
            $report = $integrity->verify($user->id);

            if ($report['is_balanced']) {
                $this->info("[User #{$user->id}] Sổ cái cân bằng tuyệt đối (0 đồng sai lệch).");
            } else {
                $hasError = true;
                $this->error("[User #{$user->id}] PHÁT HIỆN SAI LỆCH SỔ CÁI!");
                if ($report['unbalanced_entries'] !== []) {
                    $this->table(['ID', 'Entry', 'Debit', 'Credit'], $report['unbalanced_entries']);
                }
                if ($report['projection_mismatches'] !== []) {
                    $this->table(['Account ID', 'Tên', 'Projection', 'Ledger', 'Diff'], $report['projection_mismatches']);
                }
            }
        }

        return $hasError ? self::FAILURE : self::SUCCESS;
    }
}

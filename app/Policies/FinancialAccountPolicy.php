<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FinancialAccount;
use App\Models\User;

class FinancialAccountPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FinancialAccount $account): bool
    {
        return $user->id === $account->user_id;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, FinancialAccount $account): bool
    {
        return $user->id === $account->user_id;
    }

    public function delete(User $user, FinancialAccount $account): bool
    {
        return $user->id === $account->user_id
            && ! $account->journalLines()->exists();
    }
}

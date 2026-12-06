<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Data milik pengguna lain = 404 (INV-8, dokumen 11.7). */
class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): Response
    {
        return $this->owner($user, $transaction);
    }

    public function update(User $user, Transaction $transaction): Response
    {
        return $this->owner($user, $transaction);
    }

    public function delete(User $user, Transaction $transaction): Response
    {
        return $this->owner($user, $transaction);
    }

    private function owner(User $user, Transaction $transaction): Response
    {
        return (int) $user->id === (int) $transaction->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}

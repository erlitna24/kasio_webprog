<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** Tagihan milik pengguna lain = 404 (INV-8, dokumen 11.7). */
class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): Response
    {
        return $this->owner($user, $invoice);
    }

    /** Catat atau hapus pembayaran pada tagihan ini. */
    public function update(User $user, Invoice $invoice): Response
    {
        return $this->owner($user, $invoice);
    }

    public function delete(User $user, Invoice $invoice): Response
    {
        return $this->owner($user, $invoice);
    }

    private function owner(User $user, Invoice $invoice): Response
    {
        return (int) $user->id === (int) $invoice->user_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
